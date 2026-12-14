
<?php
session_start();
require_once __DIR__ . "/config/database.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    die("Koneksi database tidak ditemukan.");
}

$idUser = (int) $_SESSION["id_user"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value): string {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function rupiah($angka): string {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

/* AMBIL NOTIFIKASI */
$notifikasi = null;
$jumlahNotif = 0;

$notifQuery = $conn->prepare("
    SELECT id_notification, judul, pesan, is_read, created_at
    FROM notifications
    WHERE id_user = ?
    ORDER BY created_at DESC
    LIMIT 10
");

if ($notifQuery) {
    $notifQuery->bind_param("i", $idUser);
    $notifQuery->execute();
    $notifikasi = $notifQuery->get_result();
}

$countQuery = $conn->prepare("
    SELECT COUNT(*) AS jumlah
    FROM notifications
    WHERE id_user = ? AND is_read = 0
");

if ($countQuery) {
    $countQuery->bind_param("i", $idUser);
    $countQuery->execute();
    $jumlahNotif = (int)($countQuery->get_result()->fetch_assoc()["jumlah"] ?? 0);
    $countQuery->close();
}

/* AMBIL ATAU BUAT KERANJANG */
$stmt = $conn->prepare("
    SELECT id_cart FROM carts
    WHERE id_user = ?
    LIMIT 1
");
$stmt->bind_param("i", $idUser);
$stmt->execute();
$cart = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cart) {
    $stmt = $conn->prepare("
        INSERT INTO carts (id_user) VALUES (?)
    ");
    $stmt->bind_param("i", $idUser);

    if (!$stmt->execute()) {
        die("Gagal membuat keranjang: " . e($stmt->error));
    }

    $idCart = (int)$conn->insert_id;
    $stmt->close();
} else {
    $idCart = (int)$cart["id_cart"];
}

/* NOTIFIKASI KERANJANG */
$pesan = $_SESSION["pesan_keranjang"] ?? "";
$jenisPesan = $_SESSION["jenis_pesan_keranjang"] ?? "success";

unset(
    $_SESSION["pesan_keranjang"],
    $_SESSION["jenis_pesan_keranjang"]
);

/* PROSES AKSI KERANJANG */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_token"], $token)
    ) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenisPesan = "error";
    } else {
        $action = $_POST["action"] ?? "";

        if ($action === "add") {
            $idProduct = (int)($_POST["id_product"] ?? 0);
            $jumlah = (int)($_POST["jumlah"] ?? 1);

            if ($idProduct < 1 || $jumlah < 1) {
                $pesan = "Produk atau jumlah tidak valid.";
                $jenisPesan = "error";
            } else {
                $stmt = $conn->prepare("
                    SELECT id_product, stok, status
                    FROM products
                    WHERE id_product = ?
                    LIMIT 1
                ");
                $stmt->bind_param("i", $idProduct);
                $stmt->execute();
                $produk = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$produk) {
                    $pesan = "Produk tidak ditemukan.";
                    $jenisPesan = "error";
                } elseif (
                    $produk["status"] !== "tersedia" ||
                    (int)$produk["stok"] < 1
                ) {
                    $pesan = "Produk sedang tidak tersedia.";
                    $jenisPesan = "error";
                } elseif ($jumlah > (int)$produk["stok"]) {
                    $pesan = "Jumlah melebihi stok produk.";
                    $jenisPesan = "error";
                } else {
                    $stmt = $conn->prepare("
                        SELECT id_cart_item, jumlah
                        FROM cart_items
                        WHERE id_cart = ? AND id_product = ?
                        LIMIT 1
                    ");
                    $stmt->bind_param("ii", $idCart, $idProduct);
                    $stmt->execute();
                    $itemLama = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($itemLama) {
                        $jumlahBaru = (int)$itemLama["jumlah"] + $jumlah;

                        if ($jumlahBaru > (int)$produk["stok"]) {
                            $pesan = "Jumlah produk di keranjang melebihi stok.";
                            $jenisPesan = "error";
                        } else {
                            $stmt = $conn->prepare("
                                UPDATE cart_items
                                SET jumlah = ?
                                WHERE id_cart_item = ? AND id_cart = ?
                            ");
                            $idItemLama = (int)$itemLama["id_cart_item"];
                            $stmt->bind_param("iii", $jumlahBaru, $idItemLama, $idCart);

                            if ($stmt->execute()) {
                                $pesan = "Produk berhasil ditambahkan ke keranjang.";
                            } else {
                                $pesan = "Gagal memperbarui keranjang.";
                                $jenisPesan = "error";
                            }
                            $stmt->close();
                        }
                    } else {
                        $stmt = $conn->prepare("
                            INSERT INTO cart_items (id_cart, id_product, jumlah)
                            VALUES (?, ?, ?)
                        ");
                        $stmt->bind_param("iii", $idCart, $idProduct, $jumlah);

                        if ($stmt->execute()) {
                            $pesan = "Produk berhasil ditambahkan ke keranjang.";
                        } else {
                            $pesan = "Gagal menambahkan produk.";
                            $jenisPesan = "error";
                        }
                        $stmt->close();
                    }
                }
            }

        } elseif ($action === "update") {
            $idCartItem = (int)($_POST["id_cart_item"] ?? 0);
            $jumlah = (int)($_POST["jumlah"] ?? 0);

            $stmt = $conn->prepare("
                SELECT ci.id_cart_item, p.stok, p.status
                FROM cart_items ci
                JOIN products p ON p.id_product = ci.id_product
                WHERE ci.id_cart_item = ?
                AND ci.id_cart = ?
                LIMIT 1
            ");
            $stmt->bind_param("ii", $idCartItem, $idCart);
            $stmt->execute();
            $produk = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$produk) {
                $pesan = "Produk tidak ditemukan.";
                $jenisPesan = "error";
            } elseif ($jumlah < 1) {
                $pesan = "Jumlah produk minimal 1.";
                $jenisPesan = "error";
            } elseif (
                $produk["status"] !== "tersedia" ||
                $jumlah > (int)$produk["stok"]
            ) {
                $pesan = "Jumlah melebihi stok atau produk tidak tersedia.";
                $jenisPesan = "error";
            } else {
                $stmt = $conn->prepare("
                    UPDATE cart_items
                    SET jumlah = ?
                    WHERE id_cart_item = ? AND id_cart = ?
                ");
                $stmt->bind_param("iii", $jumlah, $idCartItem, $idCart);

                if ($stmt->execute()) {
                    $pesan = "Jumlah produk berhasil diperbarui.";
                } else {
                    $pesan = "Gagal memperbarui jumlah produk.";
                    $jenisPesan = "error";
                }
                $stmt->close();
            }

        } elseif ($action === "remove") {
            $idCartItem = (int)($_POST["id_cart_item"] ?? 0);

            $stmt = $conn->prepare("
                DELETE FROM cart_items
                WHERE id_cart_item = ? AND id_cart = ?
            ");
            $stmt->bind_param("ii", $idCartItem, $idCart);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $pesan = "Produk berhasil dihapus dari keranjang.";
            } else {
                $pesan = "Produk tidak ditemukan atau gagal dihapus.";
                $jenisPesan = "error";
            }
            $stmt->close();
        }

        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    $_SESSION["pesan_keranjang"] = $pesan;
    $_SESSION["jenis_pesan_keranjang"] = $jenisPesan;

    header("Location: keranjang.php");
    exit;
}

/* AMBIL DATA KERANJANG */
$sql = "
    SELECT
        ci.id_cart_item,
        ci.jumlah,
        p.id_product,
        p.nama_produk,
        p.harga,
        p.stok,
        p.foto,
        p.status,
        c.nama_kategori
    FROM cart_items ci
    JOIN products p ON p.id_product = ci.id_product
    LEFT JOIN categories c ON c.id_category = p.id_category
    WHERE ci.id_cart = ?
    ORDER BY ci.id_cart_item DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Gagal mengambil keranjang: " . e($conn->error));
}

$stmt->bind_param("i", $idCart);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
$total = 0;
$totalBarang = 0;
$adaMasalahStok = false;

while ($row = $result->fetch_assoc()) {
    $row["jumlah"] = (int)$row["jumlah"];
    $row["harga"] = (float)$row["harga"];
    $row["stok"] = (int)$row["stok"];
    $row["subtotal"] = $row["harga"] * $row["jumlah"];

    $row["stok_bermasalah"] = (
        $row["status"] !== "tersedia" ||
        $row["stok"] < 1 ||
        $row["jumlah"] > $row["stok"]
    );

    if ($row["stok_bermasalah"]) {
        $adaMasalahStok = true;
    }

    $total += $row["subtotal"];
    $totalBarang += $row["jumlah"];
    $items[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Keranjang Belanja | IAKN Market</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<script>
(function () {
    try {
        const savedTheme = localStorage.getItem("iakn-theme") || "light";
        document.documentElement.setAttribute("data-theme", savedTheme);
    } catch (error) {
        document.documentElement.setAttribute("data-theme", "light");
    }
})();
</script>

<style>
:root {
    color-scheme: light;
    --primary: #2459A9;
    --primary-dark: #173D78;
    --primary-soft: #E8F0FC;
    --background: #F2F5FA;
    --surface: #FFFFFF;
    --text: #172B4D;
    --muted: #718096;
    --border: #DFE6F0;
    --success: #16834A;
    --danger: #C03939;
    --shadow: 0 8px 25px rgba(23, 61, 120, .07);
}

html[data-theme="dark"] {
    color-scheme: dark;
    --primary: #76A7F5;
    --primary-dark: #A9C9FF;
    --primary-soft: #243958;
    --background: #101827;
    --surface: #1B2739;
    --text: #E7EDF7;
    --muted: #A1AEC1;
    --border: #34445B;
    --success: #75D69A;
    --danger: #FF9292;
    --shadow: 0 8px 25px rgba(0, 0, 0, .18);
}

* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 0 0 95px;
    background: var(--background);
    color: var(--text);
    font-family: Arial, Helvetica, sans-serif;
    transition: background .2s, color .2s;
}

a { text-decoration: none; }

/* =========================
   HEADER KERANJANG
========================= */
.topbar {
    background: linear-gradient(120deg, #173D78, #2864C7);
    padding: 13px 5% 16px;
    color: white;
}

.topbar-inner {
    max-width: 1180px;
    margin: auto;
}

.topbar-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 13px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 10px;
    color: white;
    font-size: 20px;
    font-weight: 800;
}

.brand img {
    display: block;
    width: 43px;
    height: 43px;
    object-fit: contain;
    background: transparent;
    border-radius: 0;
    padding: 0;
    flex-shrink: 0;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 9px;
}

.header-icon-btn {
    position: relative;
    width: 36px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(255,255,255,.23);
    border-radius: 50%;
    color: white;
    background: rgba(255,255,255,.12);
    font-size: 16px;
    cursor: pointer;
    transition: .2s;
}

.header-icon-btn:hover {
    background: rgba(255,255,255,.24);
}

.notification-wrapper {
    position: relative;
}

.notification-count {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 17px;
    height: 17px;
    padding: 0 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 20px;
    background: #F04444;
    color: white;
    font-size: 9px;
    font-weight: 800;
    border: 2px solid #2864C7;
}

.notification-panel {
    display: none;
    position: absolute;
    top: 45px;
    right: 0;
    width: 320px;
    max-width: calc(100vw - 25px);
    background: var(--surface);
    color: var(--text);
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: 0 12px 35px rgba(0,0,0,.18);
    z-index: 9999;
    overflow: hidden;
}

.notification-panel.show {
    display: block;
}

.notification-heading {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border);
    font-size: 14px;
    font-weight: 800;
    display: flex;
    align-items: center;
    gap: 9px;
}

.notification-heading i {
    color: var(--primary);
}

.notification-item {
    display: block;
    padding: 13px 15px;
    border-bottom: 1px solid var(--border);
    color: var(--text);
    transition: background .2s;
}

.notification-item:last-child {
    border-bottom: 0;
}

.notification-item:hover {
    background: var(--background);
}

.notification-item.unread {
    background: var(--primary-soft);
}

.notification-item strong {
    display: block;
    font-size: 13px;
    margin-bottom: 5px;
}

.notification-item p {
    margin: 0 0 7px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.5;
}

.notification-item small {
    color: var(--muted);
    font-size: 10px;
}

.notification-empty {
    padding: 22px 15px;
    text-align: center;
    color: var(--muted);
    font-size: 12px;
}

.search-form {
    display: flex;
    gap: 9px;
    width: 100%;
}

.search-form input {
    flex: 1;
    min-width: 0;
    padding: 11px 15px;
    border: none;
    outline: none;
    border-radius: 9px;
    font-size: 13px;
    background: white;
    color: #172B4D;
}

.search-form button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    background: white;
    color: #2459A9;
    border: none;
    border-radius: 9px;
    padding: 0 18px;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
}

/* =========================
   KONTEN KERANJANG
========================= */
main {
    max-width: 1180px;
    margin: 30px auto;
    padding: 0 20px;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 22px;
}

.page-heading h1 {
    margin: 0 0 7px;
    color: var(--text);
    font-size: 27px;
}

.page-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 14px;
}

.cart-count {
    background: var(--primary-soft);
    color: var(--primary);
    padding: 9px 14px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 800;
    white-space: nowrap;
}

.notice {
    padding: 14px 16px;
    margin-bottom: 18px;
    border-radius: 11px;
    background: #E7F5EC;
    color: #16834A;
    border: 1px solid #CBE8D5;
    font-size: 14px;
}

.notice.error {
    background: #FCECEC;
    color: #C03939;
    border-color: #F2CCCC;
}

html[data-theme="dark"] .notice {
    background: #193C2B;
    color: #9CE3B5;
    border-color: #285B40;
}

html[data-theme="dark"] .notice.error {
    background: #49252B;
    color: #FFB2B2;
    border-color: #74353D;
}

.cart-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    gap: 22px;
    align-items: start;
}

.cart-list, .summary {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 15px;
    box-shadow: var(--shadow);
}

.cart-list { padding: 8px 20px; }

.cart-item {
    display: grid;
    grid-template-columns: 116px minmax(0, 1fr);
    gap: 18px;
    padding: 20px 0;
    border-bottom: 1px solid var(--border);
}

.cart-item:last-child { border-bottom: 0; }

.product-image {
    width: 116px;
    height: 116px;
    border-radius: 12px;
    background: var(--background);
    border: 1px solid var(--border);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--muted);
    font-size: 12px;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-info h3 {
    margin: 0 0 7px;
    color: var(--text);
    font-size: 16px;
    line-height: 1.4;
}

.category {
    margin: 0 0 9px;
    color: var(--muted);
    font-size: 12px;
}

.price {
    color: var(--primary);
    font-size: 17px;
    font-weight: 800;
    margin: 0 0 13px;
}

.item-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 9px;
}

.item-actions form {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
}

input[type=number] {
    width: 68px;
    padding: 9px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--surface);
    color: var(--text);
    outline: none;
}

.action-button {
    border: 0;
    border-radius: 8px;
    background: var(--primary);
    color: white;
    padding: 10px 14px;
    font-weight: 700;
    cursor: pointer;
    font-size: 12px;
}

.remove-button {
    background: rgba(192,57,57,.11);
    color: var(--danger);
}

.subtotal {
    margin: 13px 0 0;
    font-size: 13px;
    color: var(--muted);
}

.subtotal strong { color: var(--text); }

.stock-warning {
    margin-top: 10px;
    color: var(--danger);
    font-size: 12px;
    line-height: 1.5;
}

.summary {
    padding: 22px;
    position: sticky;
    top: 18px;
}

.summary h2 {
    margin: 0 0 20px;
    color: var(--text);
    font-size: 19px;
}

.summary-line {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin: 15px 0;
    font-size: 14px;
}

.summary-line span { color: var(--muted); }
.summary-line strong { color: var(--text); }

.summary-total {
    border-top: 1px solid var(--border);
    padding-top: 17px;
    margin-top: 20px;
    font-size: 15px;
}

.summary-total strong {
    color: var(--primary);
    font-size: 18px;
}

.summary-note {
    color: var(--muted);
    font-size: 12px;
    line-height: 1.7;
    margin: 17px 0;
}

.checkout-button {
    display: block;
    text-align: center;
    padding: 14px;
    background: var(--primary);
    color: white;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 800;
}

.checkout-disabled {
    background: var(--background);
    color: var(--muted);
    padding: 14px;
    border-radius: 10px;
    text-align: center;
    font-size: 13px;
}

.continue {
    display: block;
    text-align: center;
    color: var(--primary);
    font-size: 13px;
    font-weight: 700;
    margin-top: 17px;
}

.empty {
    text-align: center;
    padding: 60px 20px;
}

.empty-icon {
    width: 85px;
    height: 85px;
    display: grid;
    place-items: center;
    margin: 0 auto 18px;
    border-radius: 50%;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 39px;
}

.empty h2 {
    color: var(--text);
    margin: 0 0 9px;
    font-size: 21px;
}

.empty p {
    max-width: 440px;
    margin: 0 auto 23px;
    color: var(--muted);
    line-height: 1.7;
    font-size: 14px;
}

.empty a {
    display: inline-block;
    background: var(--primary);
    color: white;
    padding: 12px 20px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 800;
}

footer {
    text-align: center;
    padding: 25px 12px;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.8;
}

@media (max-width: 800px) {
    .cart-layout { grid-template-columns: 1fr; }
    .summary { position: static; }
}

@media (max-width: 560px) {
    body { padding-bottom: 85px; }

    .topbar {
        padding: 12px 15px 14px;
    }

    .topbar-row {
        margin-bottom: 12px;
    }

    .brand {
        font-size: 17px;
        gap: 8px;
    }

    .brand img {
        width: 39px;
        height: 39px;
    }

    .header-actions {
        gap: 7px;
    }

    .header-icon-btn {
        width: 34px;
        height: 34px;
        font-size: 15px;
    }

    .search-form input {
        padding: 11px;
    }

    .search-form button {
        padding: 0 13px;
    }

    main {
        margin: 23px auto;
        padding: 0 12px;
    }

    .page-heading h1 { font-size: 23px; }
    .page-heading p { font-size: 12px; line-height: 1.6; }
    .cart-count { padding: 8px 10px; font-size: 11px; }

    .cart-list { padding: 5px 12px; }

    .cart-item {
        grid-template-columns: 88px minmax(0, 1fr);
        gap: 12px;
        padding: 16px 0;
    }

    .product-image { width: 88px; height: 88px; }
    .product-info h3 { font-size: 14px; }
    .price { font-size: 15px; }
    .item-actions { gap: 6px; }
    .item-actions form { gap: 5px; }
    input[type=number] { width: 55px; padding: 8px 5px; }
    .action-button { padding: 9px 10px; font-size: 11px; }
    .summary { padding: 18px; }
    .empty { padding: 45px 16px; }

    .notification-panel {
        right: -43px;
    }
}
</style>
</head>

<body>

<header class="topbar">
    <div class="topbar-inner">

        <div class="topbar-row">
            <a href="dashboard.php" class="brand">
                <img
                    src="/iakn-market/assets/images/logo-iakn.png"
                    alt="Logo IAKN Market"
                >
                <span>IAKN Market</span>
            </a>

            <div class="header-actions">

                <!-- TOMBOL NOTIFIKASI -->
                <div class="notification-wrapper">
                    <button
                        type="button"
                        class="header-icon-btn"
                        id="notificationButton"
                        title="Notifikasi"
                        aria-label="Notifikasi"
                    >
                        <i class="bi bi-bell"></i>

                        <?php if ($jumlahNotif > 0): ?>
                            <span class="notification-count">
                                <?= $jumlahNotif > 99 ? "99+" : $jumlahNotif ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <div class="notification-panel" id="notificationPanel">
                        <div class="notification-heading">
                            <i class="bi bi-bell"></i>
                            Notifikasi
                        </div>

                        <?php if ($notifikasi && $notifikasi->num_rows > 0): ?>
                            <?php while ($notif = $notifikasi->fetch_assoc()): ?>
                                <a
                                    class="notification-item <?= (int)$notif["is_read"] === 0 ? "unread" : "" ?>"
                                    href="notifikasi_baca.php?id=<?= (int)$notif["id_notification"] ?>"
                                >
                                    <strong><?= e($notif["judul"]) ?></strong>

                                    <p><?= e($notif["pesan"]) ?></p>

                                    <small>
                                        <?= !empty($notif["created_at"])
                                            ? date("d/m/Y H:i", strtotime($notif["created_at"]))
                                            : "" ?>
                                    </small>
                                </a>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="notification-empty">
                                Belum ada notifikasi.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TOMBOL MODE GELAP / TERANG -->
                <button
                    type="button"
                    class="header-icon-btn"
                    id="themeToggle"
                    title="Ganti tema"
                    aria-label="Ganti tema"
                >
                    <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
                </button>

            </div>
        </div>

        <!-- PENCARIAN -->
        <form action="produk/daftar.php" method="GET" class="search-form">
            <input
                type="text"
                name="q"
                placeholder="Cari produk di kampus..."
            >
            <button type="submit">
                <i class="bi bi-search"></i>
                Cari
            </button>
        </form>

    </div>
</header>

<main>
    <div class="page-heading">
        <div>
            <h1>Keranjang Belanja</h1>
            <p>Periksa produk dan jumlah pesanan sebelum melanjutkan checkout.</p>
        </div>

        <?php if (count($items) > 0): ?>
            <div class="cart-count"><?= (int)$totalBarang ?> barang</div>
        <?php endif; ?>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="notice <?= $jenisPesan === "error" ? "error" : "" ?>">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if (count($items) > 0): ?>
        <div class="cart-layout">
            <section class="cart-list">
                <?php foreach ($items as $item): ?>
                    <?php
                    $foto = trim((string)($item["foto"] ?? ""));
                    $namaFoto = basename($foto);

                    $pathProduk = __DIR__ . "/uploads/produk/" . $namaFoto;
                    $pathUmum = __DIR__ . "/uploads/" . $namaFoto;

                    if ($foto !== "" && is_file($pathProduk)) {
                        $urlFoto = "uploads/produk/" . rawurlencode($namaFoto);
                    } elseif ($foto !== "" && is_file($pathUmum)) {
                        $urlFoto = "uploads/" . rawurlencode($namaFoto);
                    } else {
                        $urlFoto = "";
                    }
                    ?>

                    <article class="cart-item">
                        <div class="product-image">
                            <?php if ($urlFoto !== ""): ?>
                                <img src="<?= e($urlFoto) ?>" alt="<?= e($item["nama_produk"]) ?>">
                            <?php else: ?>
                                Foto produk
                            <?php endif; ?>
                        </div>

                        <div class="product-info">
                            <h3><?= e($item["nama_produk"]) ?></h3>

                            <p class="category">
                                <?= e($item["nama_kategori"] ?: "Tanpa kategori") ?>
                            </p>

                            <p class="price">
                                <?= rupiah($item["harga"]) ?>
                            </p>

                            <div class="item-actions">
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id_cart_item" value="<?= (int)$item["id_cart_item"] ?>">

                                    <input
                                        type="number"
                                        name="jumlah"
                                        value="<?= (int)$item["jumlah"] ?>"
                                        min="1"
                                        max="<?= max(1, (int)$item["stok"]) ?>"
                                        required
                                        aria-label="Jumlah produk"
                                    >

                                    <button type="submit" class="action-button">
                                        Ubah
                                    </button>
                                </form>

                                <form method="POST" onsubmit="return confirm('Hapus produk ini dari keranjang?')">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="id_cart_item" value="<?= (int)$item["id_cart_item"] ?>">

                                    <button type="submit" class="action-button remove-button">
                                        Hapus
                                    </button>
                                </form>
                            </div>

                            <?php if ($item["stok_bermasalah"]): ?>
                                <div class="stock-warning">
                                    Stok atau status produk bermasalah.
                                    Perbarui jumlah atau hapus produk ini sebelum checkout.
                                </div>
                            <?php endif; ?>

                            <p class="subtotal">
                                Subtotal:
                                <strong><?= rupiah($item["subtotal"]) ?></strong>
                            </p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <aside class="summary">
                <h2>Ringkasan Belanja</h2>

                <div class="summary-line">
                    <span>Total barang</span>
                    <strong><?= (int)$totalBarang ?> barang</strong>
                </div>

                <div class="summary-line">
                    <span>Jenis produk</span>
                    <strong><?= count($items) ?> produk</strong>
                </div>

                <div class="summary-line summary-total">
                    <span>Total harga</span>
                    <strong><?= rupiah($total) ?></strong>
                </div>

                <p class="summary-note">
                    Periksa kembali produk dan jumlah pesananmu sebelum melanjutkan checkout.
                </p>

                <?php if (!$adaMasalahStok): ?>
                    <a href="checkout.php" class="checkout-button">
                        Lanjut ke Checkout →
                    </a>
                <?php else: ?>
                    <div class="checkout-disabled">
                        Periksa stok produk terlebih dahulu
                    </div>
                <?php endif; ?>

                <a href="produk/daftar.php" class="continue">
                    ← Kembali ke Katalog
                </a>
            </aside>
        </div>

    <?php else: ?>
        <section class="cart-list empty">
            <div class="empty-icon">🛒</div>
            <h2>Keranjangmu masih kosong</h2>
            <p>
                Belum ada produk yang kamu pilih.
                Yuk, temukan produk menarik dari komunitas IAKN Tarutung
                dan masukkan ke keranjangmu.
            </p>
            <a href="produk/daftar.php">Mulai Belanja</a>
        </section>
    <?php endif; ?>
</main>

<footer>
    © 2026 IAKN MARKET<br>
    Marketplace Komunitas Kampus IAKN Tarutung
</footer>

<?php
$bottomNav = __DIR__ . "/bottom-nav.php";
if (is_file($bottomNav)) {
    include $bottomNav;
}
?>

<script>
/* =========================
   MODE GELAP / TERANG
========================= */
(function () {
    const html = document.documentElement;
    const toggle = document.getElementById("themeToggle");
    const icon = document.getElementById("themeIcon");

    function applyTheme(theme) {
        html.setAttribute("data-theme", theme);

        if (theme === "dark") {
            icon.className = "bi bi-sun-fill";
        } else {
            icon.className = "bi bi-moon-stars-fill";
        }
    }

    let savedTheme = "light";

    try {
        savedTheme = localStorage.getItem("iakn-theme") || "light";
    } catch (error) {}

    applyTheme(savedTheme);

    toggle.addEventListener("click", function () {
        const current = html.getAttribute("data-theme");
        const next = current === "dark" ? "light" : "dark";

        applyTheme(next);

        try {
            localStorage.setItem("iakn-theme", next);
        } catch (error) {}
    });
})();

/* =========================
   DROPDOWN NOTIFIKASI
========================= */
const notificationButton = document.getElementById("notificationButton");
const notificationPanel = document.getElementById("notificationPanel");

notificationButton.addEventListener("click", function (event) {
    event.stopPropagation();
    notificationPanel.classList.toggle("show");
});

notificationPanel.addEventListener("click", function (event) {
    event.stopPropagation();
});

document.addEventListener("click", function () {
    notificationPanel.classList.remove("show");
});
</script>

</body>
</html>
