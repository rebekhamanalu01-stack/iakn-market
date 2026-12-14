
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];
$nama = $_SESSION["nama"] ?? "Penjual";
$role = strtolower($_SESSION["role"] ?? "");

if ($role !== "penjual") {
    header("Location: dashboard.php");
    exit;
}

// Menghitung jumlah produk milik penjual
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total FROM products WHERE id_user = ?"
);
$stmt->bind_param("i", $idUser);
$stmt->execute();
$totalProduk = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
$stmt->close();

// Menghitung jumlah pesanan masuk
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total FROM orders WHERE id_penjual = ?"
);
$stmt->bind_param("i", $idUser);
$stmt->execute();
$totalPesanan = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
$stmt->close();

// Menghitung total nilai pesanan
$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(total_harga), 0) AS total
     FROM orders
     WHERE id_penjual = ?"
);
$stmt->bind_param("i", $idUser);
$stmt->execute();
$totalPenjualan = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Beranda Penjual | IAKN Market</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fc;
    color: #17233d;
}

.main {
    width: 100%;
    max-width: 1150px;
    margin: auto;
    padding: 30px 22px 100px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
}

.topbar h1 {
    font-size: 27px;
    color: #172b50;
}

.topbar p {
    color: #8993a5;
    margin-top: 8px;
}

.profile {
    background: white;
    padding: 13px 18px;
    border-radius: 12px;
    border: 1px solid #e8edf5;
    font-weight: bold;
}

.welcome {
    background: linear-gradient(120deg, #172b50, #345783);
    color: white;
    padding: 30px;
    border-radius: 17px;
    margin-bottom: 25px;
}

.welcome h2 {
    font-size: 25px;
    margin-bottom: 10px;
}

.welcome p {
    color: #dce6f5;
    line-height: 1.7;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 24px;
    border-radius: 15px;
    border: 1px solid #e8edf5;
}

.stat-card .icon {
    font-size: 27px;
    margin-bottom: 16px;
}

.stat-card p {
    color: #8993a5;
    margin-bottom: 10px;
}

.stat-card h3 {
    font-size: 26px;
    color: #172b50;
    overflow-wrap: anywhere;
}

.content-card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    border: 1px solid #e8edf5;
}

.content-card h2 {
    font-size: 20px;
    margin-bottom: 12px;
}

.content-card p {
    color: #7c8799;
    line-height: 1.7;
}

.action {
    display: inline-block;
    margin-top: 20px;
    background: #ff9635;
    color: #17233d;
    padding: 13px 20px;
    border-radius: 9px;
    text-decoration: none;
    font-weight: bold;
}

.action:hover {
    background: #ffad5f;
}

@media(max-width: 750px) {
    .main {
        padding: 20px 15px 100px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .welcome {
        padding: 23px;
    }

    .welcome h2 {
        font-size: 21px;
    }
}
</style>
</head>

<body>

<main class="main">

    <header class="topbar">
        <div>
            <h1>Beranda Penjual</h1>
            <p>Kelola toko dan pantau aktivitas penjualanmu.</p>
        </div>

        <div class="profile">
            👤 <?= htmlspecialchars($nama) ?>
        </div>
    </header>

    <section class="welcome">
        <h2>
            Selamat datang, <?= htmlspecialchars($nama) ?>!
        </h2>

        <p>
            Pantau produk, pesanan, dan aktivitas tokomu
            melalui IAKN Market.
        </p>
    </section>

    <section class="stats">

        <div class="stat-card">
            <div class="icon">📦</div>
            <p>Total Produk</p>
            <h3><?= number_format((int)$totalProduk) ?></h3>
        </div>

        <div class="stat-card">
            <div class="icon">🛍️</div>
            <p>Total Pesanan</p>
            <h3><?= number_format((int)$totalPesanan) ?></h3>
        </div>

        <div class="stat-card">
            <div class="icon">💰</div>
            <p>Total Nilai Pesanan</p>
            <h3 style="font-size:22px">
                Rp <?= number_format((float)$totalPenjualan, 0, ',', '.') ?>
            </h3>
        </div>

    </section>

    <section class="content-card">
        <h2>Mulai Kelola Toko</h2>

        <p>
            Tambahkan produk yang ingin kamu jual agar dapat
            ditemukan dan dipesan oleh mahasiswa, dosen,
            serta staf IAKN Tarutung.
        </p>

        <a href="produk/tambah.php" class="action">
            + Tambah Produk
        </a>
    </section>

</main>

<?php include __DIR__ . "/bottom-nav.php"; ?>

</body>
</html>
