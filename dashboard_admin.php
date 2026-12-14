
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["id_user"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: login.php");
    exit;
}

function ambilAngka($conn, $sql) {
    $hasil = $conn->query($sql);
    if (!$hasil) return 0;
    $data = $hasil->fetch_assoc();
    return $data["total"] ?? 0;
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

function aman($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, "UTF-8");
}

$totalPengguna = ambilAngka($conn,
    "SELECT COUNT(*) AS total FROM users");

$totalProduk = ambilAngka($conn,
    "SELECT COUNT(*) AS total FROM products");

$totalPesanan = ambilAngka($conn,
    "SELECT COUNT(*) AS total FROM orders");

$totalSelesai = ambilAngka($conn,
    "SELECT COUNT(*) AS total FROM orders WHERE status='selesai'");

$totalPenjualan = ambilAngka($conn,
    "SELECT COALESCE(SUM(total_harga),0) AS total FROM orders WHERE status='selesai'");

$pesanan = $conn->query("
    SELECT
        o.kode_pesanan,
        o.total_harga,
        o.status,
        o.created_at,
        pembeli.nama AS nama_pembeli,
        penjual.nama AS nama_penjual
    FROM orders o
    LEFT JOIN users pembeli ON o.id_pembeli = pembeli.id_user
    LEFT JOIN users penjual ON o.id_penjual = penjual.id_user
    ORDER BY o.created_at DESC
    LIMIT 6
");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin | IAKN Market</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root {
    --navy: #14264d;
    --blue: #2563eb;
    --blue-light: #eff6ff;
    --background: #f2f5fb;
    --white: #ffffff;
    --text: #263449;
    --muted: #78869b;
    --border: #e4eaf4;
    --green: #16a36a;
}

* {
    box-sizing: border-box;
}

html {
    width: 100%;
    overflow-x: hidden;
}

body {
    margin: 0;
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    background: var(--background);
    color: var(--text);
    font-family: 'Inter', Arial, sans-serif;
    min-height: 100vh;
}

a {
    text-decoration: none;
    color: inherit;
}

/* =================================
   KONTEN UTAMA DESKTOP
================================= */

.main {
    width: calc(100% - 260px);
    max-width: calc(100% - 260px);
    min-width: 0;
    margin-left: 260px;
    padding: 30px;
    box-sizing: border-box;
}

/* =================================
   HEADER
================================= */

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.breadcrumb {
    color: var(--muted);
    font-size: 11px;
    margin-bottom: 8px;
    letter-spacing: .5px;
}

.topbar h1 {
    color: var(--navy);
    font-size: 25px;
    font-weight: 800;
    margin: 0;
}

.date-chip {
    padding: 11px 15px;
    border: 1px solid var(--border);
    background: white;
    border-radius: 10px;
    color: var(--blue);
    font-size: 11px;
    font-weight: 700;
}

/* =================================
   HERO
================================= */

.welcome {
    position: relative;
    overflow: hidden;
    padding: 32px;
    min-height: 195px;
    border-radius: 16px;
    background: linear-gradient(110deg, #14264d, #2862d9);
    color: white;
    margin-bottom: 27px;
}

.welcome::after {
    content: "";
    position: absolute;
    width: 230px;
    height: 230px;
    border: 35px solid rgba(255,255,255,.07);
    border-radius: 50%;
    right: 7%;
    top: -125px;
}

.welcome-content {
    position: relative;
    z-index: 2;
    max-width: 650px;
}

.welcome-tag {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 30px;
    background: rgba(255,255,255,.13);
    color: #d9edff;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
    margin-bottom: 15px;
}

.welcome h2 {
    font-size: clamp(23px, 3vw, 33px);
    line-height: 1.3;
    margin: 0 0 10px;
}

.welcome h2 span {
    color: #91d9ff;
}

.welcome p {
    color: #d5e7ff;
    font-size: 12px;
    line-height: 1.8;
    margin: 0;
}

/* =================================
   JUDUL BAGIAN
================================= */

.section-title {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.section-title h2 {
    color: var(--navy);
    font-size: 16px;
    margin: 0;
}

.section-title p {
    color: var(--muted);
    font-size: 11px;
    margin: 6px 0 0;
}

/* =================================
   STATISTIK
================================= */

.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 28px;
}

.stat-card {
    min-width: 0;
    padding: 20px;
    border-radius: 14px;
    background: var(--white);
    border: 1px solid var(--border);
    box-shadow: 0 3px 12px rgba(20,38,77,.04);
    transition: .2s;
}

.stat-card:hover {
    border-color: #b7cdfb;
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 17px;
}

.stat-icon {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    font-size: 19px;
}

.icon-blue {
    background: #eff6ff;
    color: #2563eb;
}

.icon-cyan {
    background: #e8f8ff;
    color: #0891b2;
}

.icon-purple {
    background: #f2edff;
    color: #8055d6;
}

.icon-green {
    background: #e8f7ef;
    color: #16a36a;
}

.stat-caption {
    color: var(--muted);
    font-size: 9px;
    font-weight: 700;
}

.stat-card h3 {
    color: var(--navy);
    font-size: clamp(20px, 2vw, 27px);
    margin: 0;
    overflow-wrap: anywhere;
}

.stat-card .revenue {
    font-size: clamp(16px, 1.7vw, 23px);
}

.stat-card small {
    display: block;
    color: var(--muted);
    font-size: 10px;
    margin-top: 8px;
    line-height: 1.5;
}

/* =================================
   QUICK MANAGEMENT
================================= */

.quick-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 28px;
}

.quick-card {
    position: relative;
    min-width: 0;
    padding: 20px;
    border-radius: 14px;
    background: white;
    border: 1px solid var(--border);
    transition: .2s;
}

.quick-card:hover {
    border-color: #a9c6ff;
    background: #fbfdff;
}

.quick-icon {
    width: 42px;
    height: 42px;
    border-radius: 11px;
    display: grid;
    place-items: center;
    background: var(--blue-light);
    color: var(--blue);
    font-size: 20px;
    margin-bottom: 14px;
}

.quick-card h3 {
    color: var(--navy);
    font-size: 13px;
    margin: 0 0 7px;
}

.quick-card p {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.7;
    margin: 0;
}

.quick-arrow {
    position: absolute;
    right: 17px;
    top: 17px;
    color: var(--blue);
    font-size: 17px;
}

/* =================================
   TABEL
================================= */

.table-panel {
    border: 1px solid var(--border);
    border-radius: 14px;
    overflow: hidden;
    background: white;
}

.table-heading {
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    border-bottom: 1px solid var(--border);
}

.table-heading h2 {
    color: var(--navy);
    font-size: 14px;
    margin: 0;
}

.table-heading a {
    font-size: 11px;
    color: var(--blue);
    font-weight: 700;
}

.table-scroll {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
}

th, td {
    padding: 14px 17px;
    text-align: left;
    font-size: 11px;
    border-bottom: 1px solid var(--border);
}

th {
    color: var(--navy);
    background: #f4f7fc;
    font-weight: 700;
}

td {
    color: var(--text);
}

tbody tr:hover {
    background: #f8faff;
}

.order-code {
    color: var(--blue);
    font-weight: 700;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 700;
    background: #eff6ff;
    color: #2563eb;
}

.status.selesai {
    background: #e8f7ef;
    color: #13834d;
}

.status.dibatalkan {
    background: #fff0f0;
    color: #dc3545;
}

.status.menunggu {
    background: #fff4e5;
    color: #a45b08;
}

.empty {
    text-align: center;
    color: var(--muted);
    padding: 30px;
}

/* =================================
   FOOTER
================================= */

.footer {
    padding: 23px 0 5px;
    text-align: center;
    color: var(--muted);
    font-size: 10px;
}

/* =================================
   LAPTOP / DEVTOOLS
================================= */

@media (min-width: 801px) and (max-width: 1100px) {

    .main {
        width: calc(100% - 260px);
        max-width: calc(100% - 260px);
        margin-left: 260px;
        padding: 22px 18px;
    }

    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .quick-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .welcome {
        padding: 25px;
    }

    .topbar h1 {
        font-size: 22px;
    }
}

/* =================================
   HP
================================= */

@media (max-width: 800px) {

    body.admin-layout {
        padding-left: 0 !important;
        padding-bottom: 90px !important;
    }

    .main {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 20px 15px;
    }

    .topbar {
        margin-bottom: 20px;
    }

    .topbar h1 {
        font-size: 21px;
    }

    .welcome {
        min-height: auto;
        padding: 25px 20px;
        margin-bottom: 22px;
    }

    .welcome p {
        font-size: 11px;
    }

    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .stat-card {
        padding: 14px;
    }

    .quick-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .quick-card {
        padding: 15px;
    }

    .table-heading {
        padding: 15px;
    }
}

/* =================================
   HP KECIL
================================= */

@media (max-width: 380px) {

    .main {
        padding: 17px 11px;
    }

    .topbar h1 {
        font-size: 19px;
    }

    .breadcrumb {
        font-size: 9px;
    }

    .welcome {
        padding: 20px 15px;
    }

    .welcome h2 {
        font-size: 22px;
    }

    .stats {
        gap: 8px;
    }

    .stat-card {
        padding: 11px;
    }

    .stat-card h3 {
        font-size: 19px;
    }

    .stat-card .revenue {
        font-size: 15px;
    }

    .stat-caption {
        font-size: 8px;
    }

    .quick-card {
        padding: 12px;
    }
}
</style>
</head>

<body>

<?php include "admin/sidebar.php"; ?>

<main class="main">

    <header class="topbar">
        <div>
            <div class="breadcrumb">IAKN MARKET / ADMINISTRATION</div>
            <h1>Dashboard Overview</h1>
        </div>

        <div class="date-chip">
            ✦ ADMIN CONTROL CENTER
        </div>
    </header>

    <section class="welcome">
        <div class="welcome-content">
            <span class="welcome-tag">MARKETPLACE ADMINISTRATION</span>

            <h2>
                Selamat datang,<br>
                <span><?= aman($namaAdmin) ?>!</span>
            </h2>

            <p>
                Kelola seluruh aktivitas marketplace kampus dari satu tempat.
                Pantau pengguna, produk, pesanan, dan perkembangan IAKN Market.
            </p>
        </div>
    </section>

    <div class="section-title">
        <div>
            <h2>Ringkasan Marketplace</h2>
            <p>Statistik berdasarkan data yang tersimpan di database.</p>
        </div>
    </div>

    <section class="stats">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-blue">♙</div>
                <span class="stat-caption">01 / USERS</span>
            </div>
            <h3><?= number_format((int)$totalPengguna) ?></h3>
            <small>Total pengguna terdaftar</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-cyan">▣</div>
                <span class="stat-caption">02 / PRODUCTS</span>
            </div>
            <h3><?= number_format((int)$totalProduk) ?></h3>
            <small>Total produk marketplace</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-purple">🛒</div>
                <span class="stat-caption">03 / ORDERS</span>
            </div>
            <h3><?= number_format((int)$totalPesanan) ?></h3>
            <small>Total transaksi pesanan</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-green">💰</div>
                <span class="stat-caption">04 / REVENUE</span>
            </div>
            <h3 class="revenue"><?= rupiah($totalPenjualan) ?></h3>
            <small><?= number_format((int)$totalSelesai) ?> pesanan telah selesai</small>
        </div>

    </section>

    <div class="section-title">
        <div>
            <h2>Quick Management</h2>
            <p>Akses cepat ke fitur pengelolaan.</p>
        </div>
    </div>

    <section class="quick-grid">

        <a href="admin/pengguna.php" class="quick-card">
            <span class="quick-arrow">↗</span>
            <div class="quick-icon">♙</div>
            <h3>Kelola Pengguna</h3>
            <p>Atur akun mahasiswa, dosen, staf, dan admin.</p>
        </a>

        <a href="admin/produk.php" class="quick-card">
            <span class="quick-arrow">↗</span>
            <div class="quick-icon">▣</div>
            <h3>Kelola Produk</h3>
            <p>Pantau dan atur produk yang dijual pengguna.</p>
        </a>

        <a href="admin/kategori.php" class="quick-card">
            <span class="quick-arrow">↗</span>
            <div class="quick-icon">▤</div>
            <h3>Kelola Kategori</h3>
            <p>Atur kategori untuk memudahkan pencarian produk.</p>
        </a>

        <a href="admin/pesanan.php" class="quick-card">
            <span class="quick-arrow">↗</span>
            <div class="quick-icon">🛒</div>
            <h3>Kelola Pesanan</h3>
            <p>Pantau transaksi pembeli dan penjual.</p>
        </a>

        <a href="admin/laporan.php" class="quick-card">
            <span class="quick-arrow">↗</span>
            <div class="quick-icon">▥</div>
            <h3>Laporan Penjualan</h3>
            <p>Lihat ringkasan penjualan marketplace.</p>
        </a>

        <a href="produk/daftar.php" class="quick-card">
            <span class="quick-arrow">↗</span>
            <div class="quick-icon">🌐</div>
            <h3>Lihat Marketplace</h3>
            <p>Kunjungi halaman belanja IAKN Market.</p>
        </a>

    </section>

    <section class="table-panel">

        <div class="table-heading">
            <h2>Aktivitas Pesanan Terbaru</h2>
            <a href="admin/pesanan.php">Lihat semua →</a>
        </div>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>KODE PESANAN</th>
                        <th>PEMBELI</th>
                        <th>PENJUAL</th>
                        <th>TOTAL</th>
                        <th>STATUS</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($pesanan && $pesanan->num_rows > 0): ?>
                    <?php while ($row = $pesanan->fetch_assoc()): ?>
                    <tr>
                        <td class="order-code">
                            <?= aman($row["kode_pesanan"]) ?>
                        </td>

                        <td>
                            <?= aman($row["nama_pembeli"] ?? "-") ?>
                        </td>

                        <td>
                            <?= aman($row["nama_penjual"] ?? "-") ?>
                        </td>

                        <td>
                            <?= rupiah($row["total_harga"]) ?>
                        </td>

                        <td>
                            <span class="status <?= aman($row["status"]) ?>">
                                <?= aman(ucfirst($row["status"])) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="5" class="empty">
                            Belum ada transaksi yang tercatat.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

    <footer class="footer">
        © <?= date("Y") ?> IAKN MARKET · ADMIN CONTROL CENTER
    </footer>

</main>

</body>
</html>
