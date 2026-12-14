
<?php
session_start();
require_once "config/database.php";

// ========================================
// 1. LOGIN DAN HAK AKSES
// ========================================

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$role = strtolower(trim($_SESSION["role"] ?? ""));

// Hanya pembeli yang boleh checkout
if (in_array($role, ["penjual", "admin"], true)) {
    header("Location: dashboard.php?akses=ditolak");
    exit;
}

$userId = (int) $_SESSION["id_user"];

// ========================================
// 2. TOKEN KEAMANAN
// ========================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// ========================================
// 3. AMBIL KERANJANG
// ========================================

$stmt = $conn->prepare(
    "SELECT id_cart FROM carts WHERE id_user = ? LIMIT 1"
);
$stmt->bind_param("i", $userId);
$stmt->execute();

$cart = $stmt->get_result()->fetch_assoc();
$cartId = $cart ? (int)$cart["id_cart"] : 0;

// ========================================
// 4. FUNGSI AMBIL PRODUK KERANJANG
// ========================================

function ambilKeranjang($conn, $cartId) {
    $items = [];

    if ($cartId < 1) {
        return $items;
    }

    $stmt = $conn->prepare(
        "SELECT
            ci.id_cart_item,
            ci.id_product,
            ci.jumlah,
            p.id_user AS id_penjual,
            p.nama_produk,
            p.harga,
            p.stok,
            p.status,
            s.transfer_enabled,
            s.cod_enabled,
            s.bank_name,
            s.account_name,
            s.account_number
         FROM cart_items ci
         JOIN products p ON ci.id_product = p.id_product
         LEFT JOIN seller_payment_settings s
            ON s.id_user = p.id_user
         WHERE ci.id_cart = ?
         ORDER BY p.id_user, ci.id_cart_item"
    );

    $stmt->bind_param("i", $cartId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }

    return $items;
}

// ========================================
// 5. KELOMPOKKAN PRODUK PER PENJUAL
// ========================================

function kelompokkanProduk($items) {
    $groups = [];

    foreach ($items as $item) {
        $sellerId = (int)$item["id_penjual"];

        if (!isset($groups[$sellerId])) {
            $groups[$sellerId] = [
                "items" => [],
                "total" => 0,
                "transfer_enabled" => (int)($item["transfer_enabled"] ?? 0),
                "cod_enabled" => (int)($item["cod_enabled"] ?? 0),
                "bank_name" => $item["bank_name"] ?? "",
                "account_name" => $item["account_name"] ?? "",
                "account_number" => $item["account_number"] ?? ""
            ];
        }

        $groups[$sellerId]["items"][] = $item;

        $groups[$sellerId]["total"] +=
            (float)$item["harga"] * (int)$item["jumlah"];
    }

    return $groups;
}

$items = ambilKeranjang($conn, $cartId);
$groups = kelompokkanProduk($items);

$error = "";
$successOrders = $_SESSION["checkout_success"] ?? [];
unset($_SESSION["checkout_success"]);

// ========================================
// 6. PROSES CHECKOUT
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Periksa role sekali lagi sebelum transaksi
    $role = strtolower(trim($_SESSION["role"] ?? ""));

    if (in_array($role, ["penjual", "admin"], true)) {
        header("Location: dashboard.php?akses=ditolak");
        exit;
    }

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Permintaan tidak valid. Muat ulang halaman.";
    } else {

        $alamat = trim($_POST["alamat_penyerahan"] ?? "");
        $catatan = trim($_POST["catatan"] ?? "");
        $metodePilihan = $_POST["metode_pembayaran"] ?? [];

        if (!is_array($metodePilihan)) {
            $metodePilihan = [];
        }

        if ($alamat === "") {
            $error = "Alamat penyerahan wajib diisi.";
        } elseif (empty($items)) {
            $error = "Keranjang belanja kamu masih kosong.";
        } else {

            $conn->begin_transaction();

            try {

                $itemsTerbaru = ambilKeranjang($conn, $cartId);

                if (empty($itemsTerbaru)) {
                    throw new Exception("Keranjang kamu kosong.");
                }

                $groupsTerbaru = kelompokkanProduk($itemsTerbaru);
                $kodePesananBerhasil = [];

                foreach ($groupsTerbaru as $sellerId => $group) {

                    $metode = $metodePilihan[$sellerId] ?? "";

                    $stmt = $conn->prepare(
                        "SELECT transfer_enabled, cod_enabled
                         FROM seller_payment_settings
                         WHERE id_user = ?
                         LIMIT 1"
                    );

                    $stmt->bind_param("i", $sellerId);
                    $stmt->execute();

                    $setting = $stmt->get_result()->fetch_assoc();

                    $transferAktif = (int)($setting["transfer_enabled"] ?? 0);
                    $codAktif = (int)($setting["cod_enabled"] ?? 0);

                    if (
                        ($metode === "transfer" && !$transferAktif) ||
                        ($metode === "cod" && !$codAktif) ||
                        !in_array($metode, ["transfer", "cod"], true)
                    ) {
                        throw new Exception(
                            "Metode pembayaran salah atau tidak aktif untuk salah satu penjual."
                        );
                    }

                    $totalPesanan = 0;

                    // Periksa stok, harga, dan kepemilikan produk
                    foreach ($group["items"] as $item) {

                        $productId = (int)$item["id_product"];
                        $jumlah = (int)$item["jumlah"];

                        $stmt = $conn->prepare(
                            "SELECT nama_produk, harga, stok, status, id_user
                             FROM products
                             WHERE id_product = ?
                             FOR UPDATE"
                        );

                        $stmt->bind_param("i", $productId);
                        $stmt->execute();

                        $produk = $stmt->get_result()->fetch_assoc();

                        if (
                            !$produk ||
                            (int)$produk["id_user"] !== (int)$sellerId ||
                            $produk["status"] !== "tersedia" ||
                            (int)$produk["stok"] < $jumlah ||
                            $jumlah < 1
                        ) {
                            throw new Exception(
                                "Stok atau ketersediaan produk berubah. Periksa kembali keranjang."
                            );
                        }

                        $totalPesanan +=
                            (float)$produk["harga"] * $jumlah;
                    }

                    // Buat kode pesanan
                    $kodePesanan = "IAKN-" .
                        date("YmdHis") . "-" .
                        strtoupper(bin2hex(random_bytes(3)));

                    // Simpan pesanan utama
                    $stmt = $conn->prepare(
                        "INSERT INTO orders
                         (
                            kode_pesanan,
                            id_pembeli,
                            id_penjual,
                            total_harga,
                            metode_pembayaran,
                            alamat_penyerahan,
                            catatan
                         )
                         VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "siidsss",
                        $kodePesanan,
                        $userId,
                        $sellerId,
                        $totalPesanan,
                        $metode,
                        $alamat,
                        $catatan
                    );

                    $stmt->execute();

                    $orderId = $conn->insert_id;

                    // Simpan rincian produk dan kurangi stok
                    foreach ($group["items"] as $item) {

                        $productId = (int)$item["id_product"];
                        $jumlah = (int)$item["jumlah"];

                        $stmt = $conn->prepare(
                            "SELECT nama_produk, harga, stok
                             FROM products
                             WHERE id_product = ?
                             FOR UPDATE"
                        );

                        $stmt->bind_param("i", $productId);
                        $stmt->execute();

                        $produk = $stmt->get_result()->fetch_assoc();

                        if (!$produk || (int)$produk["stok"] < $jumlah) {
                            throw new Exception(
                                "Stok produk tidak mencukupi."
                            );
                        }

                        $namaProduk = $produk["nama_produk"];
                        $harga = (float)$produk["harga"];
                        $stokBaru = (int)$produk["stok"] - $jumlah;
                        $subtotal = $harga * $jumlah;

                        $stmt = $conn->prepare(
                            "INSERT INTO order_items
                             (id_order, id_product, nama_produk, harga, jumlah, subtotal)
                             VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "iisdid",
                            $orderId,
                            $productId,
                            $namaProduk,
                            $harga,
                            $jumlah,
                            $subtotal
                        );

                        $stmt->execute();

                        $statusBaru = $stokBaru <= 0 ? "habis" : "tersedia";

                        $stmt = $conn->prepare(
                            "UPDATE products
                             SET stok = ?, status = ?
                             WHERE id_product = ?"
                        );

                        $stmt->bind_param(
                            "isi",
                            $stokBaru,
                            $statusBaru,
                            $productId
                        );

                        $stmt->execute();
                    }

                    $kodePesananBerhasil[] = $kodePesanan;
                }

                // Kosongkan keranjang
                $stmt = $conn->prepare(
                    "DELETE FROM cart_items WHERE id_cart = ?"
                );

                $stmt->bind_param("i", $cartId);
                $stmt->execute();

                $conn->commit();

                $_SESSION["checkout_success"] = $kodePesananBerhasil;

                header("Location: checkout.php");
                exit;

            } catch (Throwable $ex) {

                $conn->rollback();
                $error = $ex->getMessage();
            }
        }
    }
}

// ========================================
// 7. AMBIL KEMBALI DATA KERANJANG
// ========================================

$items = ambilKeranjang($conn, $cartId);
$groups = kelompokkanProduk($items);

$totalSemua = 0;

foreach ($groups as $group) {
    $totalSemua += $group["total"];
}

$totalJenisProduk = count($items);
$totalPenjual = count($groups);
$semuaPenjualPunyaMetode = true;

foreach ($groups as $group) {
    if (
        !$group["transfer_enabled"] &&
        !$group["cod_enabled"]
    ) {
        $semuaPenjualPunyaMetode = false;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout - IAKN Market</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --navy: #101c3b;
    --blue: #2563eb;
    --blue2: #4389ff;
    --orange: #ff8a32;
    --green: #16a34a;
    --red: #dc2626;
    --background: #f3f6fc;
    --white: #fff;
    --text: #18233d;
    --muted: #8992a6;
    --border: #e8edf5;
    --shadow: 0 12px 30px rgba(25,55,105,.09);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Inter, sans-serif;
    background: var(--background);
    color: var(--text);
    min-height: 100vh;
}

a {
    text-decoration: none;
    color: inherit;
}

.container {
    width: min(1180px, 92%);
    margin: auto;
}

.navbar {
    background: rgba(255,255,255,.97);
    border-bottom: 1px solid var(--border);
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 4px 18px rgba(20,40,80,.04);
}

.nav-inner {
    min-height: 74px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.logo {
    display: flex;
    align-items: center;
    gap: 10px;
    color: var(--navy);
    font-size: 19px;
    font-weight: 800;
}

.logo-icon {
    width: 41px;
    height: 41px;
    display: grid;
    place-items: center;
    color: white;
    background: linear-gradient(135deg,var(--navy),var(--blue));
    border-radius: 13px;
    box-shadow: 0 6px 15px rgba(37,99,235,.25);
}

.logo span {
    color: var(--blue);
}

.back-link {
    color: var(--blue);
    font-size: 12px;
    font-weight: 700;
}

main {
    padding: 35px 0 65px;
}

.heading {
    margin-bottom: 25px;
}

.heading-label {
    color: var(--orange);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.heading h1 {
    color: var(--navy);
    margin: 10px 0;
    font-size: 30px;
    letter-spacing: -.7px;
}

.heading p {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
}

.layout {
    display: grid;
    grid-template-columns: minmax(0,1fr) 340px;
    gap: 22px;
    align-items: start;
}

.panel {
    background: white;
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 24px;
    margin-bottom: 18px;
    box-shadow: 0 8px 22px rgba(20,40,80,.045);
}

.panel h2 {
    color: var(--navy);
    font-size: 16px;
    margin-bottom: 20px;
}

.step {
    display: inline-grid;
    place-items: center;
    width: 28px;
    height: 28px;
    border-radius: 9px;
    color: white;
    background: linear-gradient(135deg,var(--blue),var(--blue2));
    margin-right: 8px;
    font-size: 11px;
}

label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #34415c;
    margin-bottom: 8px;
}

textarea {
    width: 100%;
    min-height: 100px;
    padding: 14px;
    border: 1px solid #dfe6f1;
    border-radius: 11px;
    font: inherit;
    font-size: 12px;
    resize: vertical;
    outline: none;
    background: #fbfcff;
    transition: .2s;
}

textarea:focus {
    border-color: var(--blue);
    background: white;
    box-shadow: 0 0 0 3px rgba(37,99,235,.08);
}

.field {
    margin-bottom: 19px;
}

.field:last-child {
    margin-bottom: 0;
}

.seller {
    padding: 20px 0;
    border-top: 1px solid var(--border);
}

.seller:first-of-type {
    border-top: none;
    padding-top: 0;
}

.seller-name {
    color: var(--navy);
    font-size: 14px;
    font-weight: 800;
    margin-bottom: 13px;
}

.seller-tag {
    display: inline-block;
    background: #eaf1ff;
    color: var(--blue);
    font-size: 9px;
    font-weight: 800;
    padding: 6px 9px;
    border-radius: 7px;
    margin-bottom: 12px;
}

.product-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: 12px;
    padding: 9px 0;
    color: #64718a;
}

.product-row strong {
    color: var(--navy);
    white-space: nowrap;
}

.seller-total {
    border-top: 1px dashed #dfe6f1;
    margin-top: 10px;
    padding-top: 14px;
    display: flex;
    justify-content: space-between;
    font-weight: 800;
    color: var(--navy);
    font-size: 13px;
}

.payment-heading {
    margin: 19px 0 10px;
}

.payment-option {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    border: 1px solid #e2e9f4;
    border-radius: 13px;
    padding: 15px;
    margin: 10px 0;
    cursor: pointer;
    transition: .2s;
}

.payment-option:hover {
    border-color: #9dbdff;
    background: #f8faff;
}

.payment-option:has(input:checked) {
    border-color: var(--blue);
    background: #f1f6ff;
    box-shadow: 0 5px 14px rgba(37,99,235,.07);
}

.payment-option input {
    margin-top: 3px;
    accent-color: var(--blue);
    flex-shrink: 0;
}

.payment-option strong {
    display: block;
    font-size: 12px;
    color: var(--navy);
}

.payment-option small {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-top: 5px;
    line-height: 1.6;
}

.payment-icon {
    display: inline-grid;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: #eaf1ff;
    margin-right: 7px;
    vertical-align: middle;
}

.payment-icon.cod {
    background: #fff1e6;
}

.bank-info {
    background: #f4f7fc;
    border: 1px solid #e8edf5;
    padding: 12px;
    border-radius: 10px;
    margin-top: 11px;
    font-size: 11px;
    line-height: 1.9;
    color: #53627d;
    overflow-wrap: anywhere;
}

.bank-info strong {
    display: inline;
    font-size: 11px;
}

.no-payment {
    background: #fff5e8;
    border: 1px solid #ffdfaa;
    color: #a45b0a;
    padding: 13px;
    border-radius: 11px;
    font-size: 11px;
    line-height: 1.7;
}

.summary {
    background: linear-gradient(145deg,#101c3b,#1c3e78);
    color: white;
    border-radius: 20px;
    padding: 24px;
    position: sticky;
    top: 95px;
    box-shadow: 0 15px 30px rgba(16,28,59,.17);
}

.summary h2 {
    font-size: 17px;
    margin-bottom: 22px;
}

.summary-line {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    font-size: 11px;
    color: #c2cde0;
    margin-bottom: 16px;
}

.summary-line strong {
    color: white;
}

.summary-total {
    border-top: 1px solid #344563;
    padding-top: 19px;
    margin-top: 19px;
    align-items: center;
}

.summary-total span {
    color: white;
    font-weight: 700;
}

.summary-total strong {
    color: #83baff;
    font-size: 19px;
}

.summary-note {
    font-size: 10px;
    color: #bdc9dc;
    line-height: 1.8;
    margin-top: 13px;
}

.submit-button {
    width: 100%;
    border: 0;
    background: linear-gradient(135deg,#3478f6,#5597ff);
    color: white;
    border-radius: 11px;
    padding: 16px;
    font-weight: 800;
    font-family: inherit;
    font-size: 12px;
    cursor: pointer;
    margin-top: 21px;
    box-shadow: 0 8px 17px rgba(0,0,0,.15);
    transition: .2s;
}

.submit-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 22px rgba(0,0,0,.2);
}

.submit-button:disabled {
    background: #64748b;
    cursor: not-allowed;
    transform: none;
}

.error {
    background: #fff0f0;
    color: #c83f3f;
    border: 1px solid #ffd5d5;
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 19px;
    font-size: 12px;
    line-height: 1.7;
}

.success {
    background: white;
    border: 1px solid #b9efd1;
    color: #167849;
    padding: 27px;
    border-radius: 18px;
    margin-bottom: 20px;
    line-height: 1.9;
    font-size: 13px;
    box-shadow: var(--shadow);
}

.success h2 {
    margin-bottom: 8px;
    color: #167849;
    font-size: 20px;
}

.success-icon {
    font-size: 35px;
    margin-bottom: 10px;
}

.order-code {
    display: block;
    background: #ecfff4;
    border: 1px dashed #9adbb8;
    padding: 11px;
    border-radius: 9px;
    margin-top: 8px;
    font-weight: 800;
    color: #167849;
    overflow-wrap: anywhere;
}

.success-link {
    display: inline-block;
    margin-top: 18px;
    color: var(--blue);
    font-weight: 800;
    font-size: 12px;
}

.empty {
    background: white;
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 55px 20px;
    text-align: center;
    box-shadow: var(--shadow);
}

.empty-icon {
    font-size: 48px;
    margin-bottom: 15px;
}

.empty h2 {
    color: var(--navy);
    margin-bottom: 10px;
}

.empty p {
    color: var(--muted);
    font-size: 12px;
}

.empty a {
    display: inline-block;
    margin-top: 20px;
    background: var(--blue);
    color: white;
    padding: 13px 20px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 800;
}

footer {
    background: white;
    border-top: 1px solid var(--border);
    text-align: center;
    padding: 24px;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.8;
}

.mobile-bottom-nav {
    display: none;
}

@media(max-width:850px) {
    .layout {
        grid-template-columns: 1fr;
    }

    .summary {
        position: static;
    }
}

@media(max-width:620px) {
    body {
        padding-bottom: 78px;
    }

    main {
        padding: 25px 0 35px;
    }

    .heading h1 {
        font-size: 25px;
    }

    .panel {
        padding: 18px;
        border-radius: 17px;
    }

    .summary {
        padding: 20px;
        border-radius: 17px;
    }

    .product-row {
        font-size: 11px;
    }

    .payment-option {
        padding: 12px;
    }

    .mobile-bottom-nav {
        display: flex;
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        height: 67px;
        z-index: 999;
        align-items: center;
        justify-content: space-around;
        background: rgba(255,255,255,.97);
        border-top: 1px solid var(--border);
        box-shadow: 0 -7px 25px rgba(20,40,80,.10);
        padding-bottom: env(safe-area-inset-bottom);
        backdrop-filter: blur(15px);
    }

    .mobile-bottom-nav a {
        width: 25%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #8992a6;
    }

    .mobile-bottom-nav a svg {
        width: 24px;
        height: 24px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .mobile-bottom-nav a.active {
        color: var(--blue);
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <div class="container nav-inner">
        <a href="dashboard.php" class="logo">
            <div class="logo-icon">✦</div>
            <div>IAKN <span>MARKET</span></div>
        </a>

        <a href="keranjang.php" class="back-link">
            ← Kembali ke Keranjang
        </a>
    </div>
</nav>

<main class="container">

    <section class="heading">
        <span class="heading-label">PEMESANAN PRODUK</span>
        <h1>Checkout</h1>
        <p>Lengkapi alamat dan metode pembayaran untuk pesananmu.</p>
    </section>

    <?php if (!empty($successOrders)): ?>

        <section class="success">
            <div class="success-icon">✅</div>
            <h2>Pesanan Berhasil Dibuat!</h2>
            Pesanan kamu sudah tersimpan di IAKN Market.

            <p style="margin-top:15px;font-weight:700;">
                Kode pesanan:
            </p>

            <?php foreach ($successOrders as $kode): ?>
                <span class="order-code"><?= e($kode) ?></span>
            <?php endforeach; ?>

            <p style="margin-top:15px;">
                Silakan periksa halaman pesanan untuk melihat status
                dan informasi lebih lanjut.
            </p>

            <a href="pesanan.php" class="success-link">
                Lihat Pesanan Saya →
            </a>
        </section>

    <?php elseif (empty($items)): ?>

        <section class="empty">
            <div class="empty-icon">🛒</div>
            <h2>Keranjang Masih Kosong</h2>
            <p>Tambahkan produk sebelum melakukan checkout.</p>
            <a href="produk/daftar.php">Cari Produk</a>
        </section>

    <?php else: ?>

        <?php if ($error !== ""): ?>
            <div class="error">
                <strong>Checkout belum berhasil.</strong><br>
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_token"]) ?>"
            >

            <div class="layout">

                <div>

                    <section class="panel">
                        <h2>
                            <span class="step">01</span>
                            Alamat Penyerahan
                        </h2>

                        <div class="field">
                            <label>Alamat lengkap</label>
                            <textarea
                                name="alamat_penyerahan"
                                placeholder="Masukkan alamat penyerahan barang..."
                                required
                            ><?= e($_POST["alamat_penyerahan"] ?? "") ?></textarea>
                        </div>

                        <div class="field">
                            <label>Catatan untuk penjual (opsional)</label>
                            <textarea
                                name="catatan"
                                placeholder="Contoh: Silakan hubungi saya sebelum menyerahkan barang."
                            ><?= e($_POST["catatan"] ?? "") ?></textarea>
                        </div>
                    </section>

                    <section class="panel">
                        <h2>
                            <span class="step">02</span>
                            Produk dan Pembayaran
                        </h2>

                        <?php foreach ($groups as $sellerId => $group): ?>

                            <div class="seller">

                                <div class="seller-tag">
                                    PENJUAL #<?= (int)$sellerId ?>
                                </div>

                                <div class="seller-name">
                                    Pesanan Penjual #<?= (int)$sellerId ?>
                                </div>

                                <?php foreach ($group["items"] as $item): ?>
                                    <div class="product-row">
                                        <span>
                                            <?= e($item["nama_produk"]) ?>
                                            × <?= (int)$item["jumlah"] ?>
                                        </span>

                                        <strong>
                                            <?= rupiah(
                                                (float)$item["harga"] *
                                                (int)$item["jumlah"]
                                            ) ?>
                                        </strong>
                                    </div>
                                <?php endforeach; ?>

                                <div class="seller-total">
                                    <span>Total penjual</span>
                                    <span><?= rupiah($group["total"]) ?></span>
                                </div>

                                <div class="payment-heading">
                                    <label>Metode pembayaran untuk penjual ini</label>
                                </div>

                                <?php if ($group["transfer_enabled"]): ?>
                                    <label class="payment-option">
                                        <input
                                            type="radio"
                                            name="metode_pembayaran[<?= (int)$sellerId ?>]"
                                            value="transfer"
                                            <?= (
                                                ($_POST["metode_pembayaran"][$sellerId] ?? "") === "transfer"
                                            ) ? "checked" : "" ?>
                                            required
                                        >

                                        <span>
                                            <strong>
                                                <span class="payment-icon">🏦</span>
                                                Transfer Bank
                                            </strong>

                                            <small>
                                                Bayar melalui rekening yang disediakan penjual.
                                            </small>

                                            <div class="bank-info">
                                                Bank:
                                                <strong><?= e($group["bank_name"] ?: "Belum diisi") ?></strong>
                                                <br>
                                                Nama rekening:
                                                <strong><?= e($group["account_name"] ?: "Belum diisi") ?></strong>
                                                <br>
                                                Nomor rekening:
                                                <strong><?= e($group["account_number"] ?: "Belum diisi") ?></strong>
                                            </div>
                                        </span>
                                    </label>
                                <?php endif; ?>

                                <?php if ($group["cod_enabled"]): ?>
                                    <label class="payment-option">
                                        <input
                                            type="radio"
                                            name="metode_pembayaran[<?= (int)$sellerId ?>]"
                                            value="cod"
                                            <?= (
                                                ($_POST["metode_pembayaran"][$sellerId] ?? "") === "cod"
                                            ) ? "checked" : "" ?>
                                            required
                                        >

                                        <span>
                                            <strong>
                                                <span class="payment-icon cod">📦</span>
                                                COD (Bayar di Tempat)
                                            </strong>

                                            <small>
                                                Pembayaran dilakukan saat barang diserahkan.
                                            </small>
                                        </span>
                                    </label>
                                <?php endif; ?>

                                <?php if (
                                    !$group["transfer_enabled"] &&
                                    !$group["cod_enabled"]
                                ): ?>
                                    <div class="no-payment">
                                        Penjual ini belum mengaktifkan metode pembayaran.
                                        Silakan hubungi penjual sebelum melanjutkan.
                                    </div>
                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>
                    </section>

                </div>

                <aside class="summary">
                    <h2>Ringkasan Pesanan</h2>

                    <div class="summary-line">
                        <span>Jenis produk</span>
                        <strong><?= $totalJenisProduk ?></strong>
                    </div>

                    <div class="summary-line">
                        <span>Jumlah penjual</span>
                        <strong><?= $totalPenjual ?></strong>
                    </div>

                    <div class="summary-line summary-total">
                        <span>Total pembayaran</span>
                        <strong><?= rupiah($totalSemua) ?></strong>
                    </div>

                    <p class="summary-note">
                        Setiap penjual menerima pesanan secara terpisah.
                        Biaya tambahan belum termasuk.
                    </p>

                    <button
                        type="submit"
                        class="submit-button"
                        <?= !$semuaPenjualPunyaMetode ? "disabled" : "" ?>
                    >
                        BUAT PESANAN SEKARANG →
                    </button>
                </aside>

            </div>
        </form>

    <?php endif; ?>

</main>

<footer>
    © <?= date("Y") ?> IAKN MARKET
    <br>
    Marketplace Komunitas Kampus IAKN Tarutung
</footer>

<nav class="mobile-bottom-nav">

    <a href="dashboard.php" aria-label="Beranda">
        <svg viewBox="0 0 24 24">
            <path d="m3 10 9-7 9 7"></path>
            <path d="M5 9v12h14V9"></path>
            <path d="M9 21v-7h6v7"></path>
        </svg>
    </a>

    <a href="produk/daftar.php" aria-label="Produk">
        <svg viewBox="0 0 24 24">
            <rect x="3" y="3" width="18" height="18" rx="3"></rect>
            <path d="M3 9h18M9 3v18"></path>
        </svg>
    </a>

    <a href="keranjang.php" aria-label="Keranjang">
        <svg viewBox="0 0 24 24">
            <path d="M3 3h2l2.5 12h11L21 7H6"></path>
            <circle cx="10" cy="20" r="1"></circle>
            <circle cx="18" cy="20" r="1"></circle>
        </svg>
    </a>

    <a href="profil.php" aria-label="Akun">
        <svg viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4 21a8 8 0 0 1 16 0"></path>
        </svg>
    </a>

</nav>

<?php include __DIR__ . "/bottom-nav.php"; ?>

</body>
</html>
