
<?php
session_start();
require_once __DIR__ . "/config/database.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];
$nama = $_SESSION["nama"] ?? "Pembeli";

if (in_array($_SESSION["role"] ?? "", ["penjual", "admin"], true)) {
    header("Location: dashboard.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function statusLabel($status) {
    $labels = [
        "menunggu" => "Menunggu Konfirmasi",
        "dikonfirmasi" => "Dikonfirmasi",
        "diproses" => "Sedang Diproses",
        "selesai" => "Selesai",
        "dibatalkan" => "Dibatalkan"
    ];

    return $labels[$status] ?? ucfirst((string)$status);
}

if (empty($_SESSION["csrf_batal_pesanan"])) {
    $_SESSION["csrf_batal_pesanan"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_batal_pesanan"];

$flash = $_SESSION["flash_pesanan"] ?? "";
unset($_SESSION["flash_pesanan"]);

// Ambil seluruh pesanan milik pembeli.
$stmt = $conn->prepare("
    SELECT
        o.id_order,
        o.kode_pesanan,
        o.total_harga,
        o.metode_pembayaran,
        o.status,
        o.alamat_penyerahan,
        o.catatan,
        o.created_at,
        TIMESTAMPDIFF(SECOND, o.created_at, NOW()) AS umur_detik,
        COALESCE(u.nama, 'Penjual tidak ditemukan') AS nama_penjual,
        (
            SELECT COUNT(*)
            FROM order_items oi
            WHERE oi.id_order = o.id_order
        ) AS jumlah_item
    FROM orders o
    LEFT JOIN users u ON o.id_penjual = u.id_user
    WHERE o.id_pembeli = ?
    ORDER BY o.created_at DESC
");

if (!$stmt) {
    die("Gagal mengambil pesanan: " . e($conn->error));
}

$stmt->bind_param("i", $idUser);
$stmt->execute();

$pesanan = $stmt->get_result();
$totalPesanan = $pesanan->num_rows;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Pesanan Saya | IAKN Market</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f2f5fb;
    color: #17233d;
    padding-bottom: 90px;
}

.container {
    width: 100%;
    max-width: 1050px;
    margin: auto;
    padding: 25px;
}

.header {
    background: linear-gradient(120deg, #14264d, #2862d9);
    color: white;
    padding: 28px;
    border-radius: 15px;
    margin-bottom: 25px;
}

.header h1 {
    font-size: 27px;
    margin-bottom: 8px;
}

.header p {
    color: #dce7ff;
    font-size: 14px;
    line-height: 1.6;
}

.summary {
    background: white;
    border: 1px solid #e4eaf4;
    border-radius: 13px;
    padding: 20px;
    margin-bottom: 22px;
}

.summary-label {
    color: #7b879c;
    font-size: 13px;
    margin-bottom: 8px;
}

.summary-number {
    font-size: 27px;
    font-weight: bold;
    color: #2563eb;
}

.section-title {
    font-size: 20px;
    margin-bottom: 17px;
}

.order-card {
    background: white;
    border: 1px solid #e4eaf4;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 17px;
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.order-code {
    font-weight: bold;
    font-size: 16px;
    overflow-wrap: anywhere;
}

.order-date {
    color: #8993a5;
    font-size: 12px;
    margin-top: 7px;
}

.status {
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.menunggu {
    background: #fff3dc;
    color: #a96a0c;
}

.dikonfirmasi {
    background: #e7efff;
    color: #2856a5;
}

.diproses {
    background: #e5f3ff;
    color: #1670ad;
}

.selesai {
    background: #e4f8ed;
    color: #16834b;
}

.dibatalkan {
    background: #ffe8e8;
    color: #c03939;
}

.order-info {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
    background: #f7f9fd;
    padding: 18px;
    border-radius: 11px;
}

.info-label {
    color: #8993a5;
    font-size: 12px;
    margin-bottom: 7px;
}

.info-value {
    font-weight: bold;
    font-size: 14px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.order-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
    padding-top: 17px;
    border-top: 1px solid #edf0f5;
}

.order-total span {
    font-size: 14px;
    font-weight: bold;
}

.order-total strong {
    color: #e88724;
    font-size: 20px;
}

details {
    margin-top: 18px;
    border-top: 1px solid #edf0f5;
    padding-top: 15px;
}

summary {
    color: #2563eb;
    font-weight: bold;
    font-size: 14px;
    cursor: pointer;
}

.item-list {
    margin-top: 15px;
}

.item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 12px 0;
    border-bottom: 1px solid #edf0f5;
    font-size: 13px;
}

.item-name {
    font-weight: bold;
}

.item-price {
    color: #667085;
    text-align: right;
    white-space: nowrap;
}

.cancel-area {
    margin-top: 18px;
    padding: 16px;
    background: #fffaf5;
    border: 1px solid #f4dfc9;
    border-radius: 10px;
}

.cancel-info {
    color: #79552d;
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 12px;
}

.countdown {
    display: inline-block;
    color: #b45309;
    background: #fff0d8;
    padding: 7px 10px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 12px;
}

.cancel-button {
    display: inline-block;
    border: none;
    background: #dc3545;
    color: white;
    padding: 11px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
}

.cancel-button:hover {
    background: #bb2534;
}

.cancel-button:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.cancel-expired {
    color: #b45309;
    font-size: 12px;
    margin-top: 10px;
}

.return-area {
    margin-top: 20px;
    padding-top: 17px;
    border-top: 1px solid #edf0f5;
}

.return-info {
    color: #667085;
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 12px;
}

.return-button {
    display: inline-block;
    background: #2563eb;
    color: white;
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: bold;
}

.return-button:hover {
    background: #1d4ed8;
}

.alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 14px;
}

.alert.success {
    background: #dcfce7;
    color: #166534;
}

.alert.error {
    background: #fee2e2;
    color: #991b1b;
}

.empty {
    text-align: center;
    background: white;
    border: 1px solid #e4eaf4;
    border-radius: 14px;
    padding: 55px 20px;
}

.empty-icon {
    font-size: 45px;
    margin-bottom: 15px;
}

.empty h3 {
    margin-bottom: 10px;
}

.empty p {
    color: #8993a5;
    font-size: 14px;
    margin-bottom: 20px;
}

.shop-button {
    display: inline-block;
    background: #2563eb;
    color: white;
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 9px;
    font-weight: bold;
    font-size: 14px;
}

@media(max-width: 650px) {
    .container {
        padding: 15px;
    }

    .header {
        padding: 22px;
    }

    .header h1 {
        font-size: 23px;
    }

    .order-card {
        padding: 17px;
    }

    .order-info {
        grid-template-columns: 1fr;
    }

    .order-total strong {
        font-size: 17px;
    }

    .item {
        flex-direction: column;
        gap: 6px;
    }

    .item-price {
        text-align: left;
    }

    .return-button,
    .cancel-button {
        display: block;
        width: 100%;
        text-align: center;
    }
}
</style>
</head>

<body>

<div class="container">

    <header class="header">
        <h1>Pesanan Saya</h1>
        <p>
            Halo, <?= e($nama) ?>! Pantau status dan riwayat
            pesananmu di IAKN Market.
        </p>
    </header>

    <?php if ($flash === "berhasil"): ?>
        <div class="alert success">
            Pesanan berhasil dibatalkan. Stok produk telah dikembalikan.
        </div>
    <?php elseif ($flash === "gagal"): ?>
        <div class="alert error">
            Pesanan tidak dapat dibatalkan. Periksa status dan batas waktunya.
        </div>
    <?php elseif ($flash === "token"): ?>
        <div class="alert error">
            Permintaan tidak valid. Silakan muat ulang halaman.
        </div>
    <?php endif; ?>

    <section class="summary">
        <div class="summary-label">Total Pesanan Saya</div>
        <div class="summary-number"><?= $totalPesanan ?></div>
    </section>

    <h2 class="section-title">Riwayat Pesanan</h2>

    <?php if ($totalPesanan > 0): ?>

        <?php while ($row = $pesanan->fetch_assoc()): ?>

            <?php
            $statusClass = strtolower((string)$row["status"]);

            $statusClass = in_array(
                $statusClass,
                ["menunggu", "dikonfirmasi", "diproses", "selesai", "dibatalkan"],
                true
            ) ? $statusClass : "menunggu";

            $umurDetik = (int)$row["umur_detik"];
            $sisaDetik = 3600 - $umurDetik;

            $bolehBatalkan = (
                in_array($row["status"], ["menunggu", "dikonfirmasi"], true) &&
                $umurDetik >= 0 &&
                $sisaDetik > 0
            );

            $stmtItem = $conn->prepare("
                SELECT nama_produk, harga, jumlah, subtotal
                FROM order_items
                WHERE id_order = ?
            ");

            $stmtItem->bind_param("i", $row["id_order"]);
            $stmtItem->execute();
            $items = $stmtItem->get_result();
            ?>

            <article class="order-card">

                <div class="order-header">
                    <div>
                        <div class="order-code">
                            <?= e($row["kode_pesanan"]) ?>
                        </div>

                        <div class="order-date">
                            <?= date("d-m-Y H:i", strtotime($row["created_at"])) ?>
                        </div>
                    </div>

                    <span class="status <?= e($statusClass) ?>">
                        <?= e(statusLabel($row["status"])) ?>
                    </span>
                </div>

                <div class="order-info">

                    <div>
                        <div class="info-label">Penjual</div>
                        <div class="info-value">
                            <?= e($row["nama_penjual"]) ?>
                        </div>
                    </div>

                    <div>
                        <div class="info-label">Metode Pembayaran</div>
                        <div class="info-value">
                            <?= e(strtoupper($row["metode_pembayaran"])) ?>
                        </div>
                    </div>

                    <div>
                        <div class="info-label">Jumlah Produk</div>
                        <div class="info-value">
                            <?= (int)$row["jumlah_item"] ?> jenis produk
                        </div>
                    </div>

                    <div>
                        <div class="info-label">Alamat Penyerahan</div>
                        <div class="info-value">
                            <?= nl2br(e($row["alamat_penyerahan"])) ?>
                        </div>
                    </div>

                </div>

                <div class="order-total">
                    <span>Total Pembayaran</span>
                    <strong>
                        Rp <?= number_format((float)$row["total_harga"], 0, ",", ".") ?>
                    </strong>
                </div>

                <details>
                    <summary>Lihat Detail Produk</summary>

                    <div class="item-list">

                        <?php if ($items->num_rows > 0): ?>

                            <?php while ($item = $items->fetch_assoc()): ?>

                                <div class="item">
                                    <div>
                                        <div class="item-name">
                                            <?= e($item["nama_produk"]) ?>
                                        </div>

                                        <div class="item-price">
                                            <?= (int)$item["jumlah"] ?> x
                                            Rp <?= number_format((float)$item["harga"], 0, ",", ".") ?>
                                        </div>
                                    </div>

                                    <div class="item-price">
                                        Rp <?= number_format((float)$item["subtotal"], 0, ",", ".") ?>
                                    </div>
                                </div>

                            <?php endwhile; ?>

                        <?php else: ?>
                            <p>Belum ada rincian produk.</p>
                        <?php endif; ?>

                    </div>
                </details>

                <?php if (!empty($row["catatan"])): ?>
                    <details>
                        <summary>Lihat Catatan Pesanan</summary>
                        <p style="margin-top:12px; font-size:14px; line-height:1.6;">
                            <?= nl2br(e($row["catatan"])) ?>
                        </p>
                    </details>
                <?php endif; ?>

                <?php if ($bolehBatalkan): ?>

                    <div class="cancel-area">
                        <p class="cancel-info">
                            Kamu masih dapat membatalkan pesanan ini.
                            Batas pembatalan adalah 1 jam sejak pesanan dibuat.
                        </p>

                        <div class="countdown" data-sisa="<?= $sisaDetik ?>">
                            Sisa waktu pembatalan:
                            <span class="countdown-text">Menghitung...</span>
                        </div>

                        <form
                            method="POST"
                            action="batalkan_pesanan.php"
                            onsubmit="return confirm('Apakah kamu yakin ingin membatalkan pesanan ini? Stok akan dikembalikan.');"
                        >
                            <input type="hidden" name="id_order"
                                   value="<?= (int)$row["id_order"] ?>">

                            <input type="hidden" name="csrf_token"
                                   value="<?= e($csrfToken) ?>">

                            <button type="submit" class="cancel-button">
                                Batalkan Pesanan
                            </button>
                        </form>
                    </div>

                <?php elseif (
                    in_array($row["status"], ["menunggu", "dikonfirmasi"], true)
                ): ?>

                    <div class="cancel-expired">
                        Batas waktu pembatalan 1 jam telah berakhir.
                    </div>

                <?php endif; ?>

                <?php if ($row["status"] === "selesai"): ?>

                    <div class="return-area">
                        <p class="return-info">
                            Apakah produk yang kamu terima bermasalah?
                            Kamu dapat mengajukan retur sesuai kebijakan
                            retur yang ditetapkan penjual.
                        </p>

                        <a
                            href="ajukan_retur.php?id=<?= (int)$row["id_order"] ?>"
                            class="return-button"
                        >
                            ↩ Ajukan Retur
                        </a>
                    </div>

                <?php endif; ?>

            </article>

            <?php
            $stmtItem->close();
            ?>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <div class="empty-icon">🛍️</div>
            <h3>Belum Ada Pesanan</h3>

            <p>
                Kamu belum melakukan pemesanan produk.
                Yuk, cari produk menarik di IAKN Market!
            </p>

            <a href="produk/daftar.php" class="shop-button">
                Mulai Belanja
            </a>
        </div>

    <?php endif; ?>

</div>

<script>
document.querySelectorAll(".countdown").forEach(function (element) {
    let sisa = parseInt(element.dataset.sisa, 10);
    const teks = element.querySelector(".countdown-text");
    const tombol = element.parentElement.querySelector("button");

    function perbaruiCountdown() {
        if (sisa <= 0) {
            teks.textContent = "Waktu pembatalan habis";
            if (tombol) tombol.disabled = true;
            return;
        }

        const menit = Math.floor(sisa / 60);
        const detik = sisa % 60;

        teks.textContent = menit + " menit " + detik + " detik";
        sisa--;
    }

    perbaruiCountdown();

    const timer = setInterval(function () {
        perbaruiCountdown();

        if (sisa < 0) {
            clearInterval(timer);
        }
    }, 1000);
});
</script>

<?php
if (file_exists(__DIR__ . "/bottom-nav.php")) {
    include __DIR__ . "/bottom-nav.php";
}
?>

</body>
</html>
