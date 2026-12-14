
<?php
session_start();
require_once "config/database.php";

// Periksa login
if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];

// Buat token keamanan
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$pesan = "";
$jenisPesan = "";

// Proses penyimpanan
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenisPesan = "error";

    } else {

        $transfer = isset($_POST["transfer_enabled"]) ? 1 : 0;
        $cod = isset($_POST["cod_enabled"]) ? 1 : 0;

        $bank = trim($_POST["bank_name"] ?? "");
        $namaRekening = trim($_POST["account_name"] ?? "");
        $nomorRekening = trim($_POST["account_number"] ?? "");

        if ($transfer === 0 && $cod === 0) {

            $pesan = "Aktifkan minimal satu metode pembayaran.";
            $jenisPesan = "error";

        } elseif (
            $transfer === 1 &&
            ($bank === "" || $namaRekening === "" || $nomorRekening === "")
        ) {

            $pesan = "Lengkapi informasi rekening bank terlebih dahulu.";
            $jenisPesan = "error";

        } else {

            $stmt = $conn->prepare(
                "INSERT INTO seller_payment_settings
                (id_user, transfer_enabled, cod_enabled,
                 bank_name, account_name, account_number)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    transfer_enabled = VALUES(transfer_enabled),
                    cod_enabled = VALUES(cod_enabled),
                    bank_name = VALUES(bank_name),
                    account_name = VALUES(account_name),
                    account_number = VALUES(account_number)"
            );

            if ($stmt) {

                $stmt->bind_param(
                    "iiisss",
                    $idUser,
                    $transfer,
                    $cod,
                    $bank,
                    $namaRekening,
                    $nomorRekening
                );

                if ($stmt->execute()) {

                    header("Location: pengaturan_pembayaran.php?saved=1");
                    exit;

                } else {

                    $pesan = "Pengaturan gagal disimpan: " . $stmt->error;
                    $jenisPesan = "error";

                }

                $stmt->close();

            } else {

                $pesan = "Terjadi kesalahan saat menyiapkan penyimpanan.";
                $jenisPesan = "error";

            }
        }
    }
}

// Pesan berhasil
if (isset($_GET["saved"])) {
    $pesan = "Pengaturan pembayaran berhasil disimpan!";
    $jenisPesan = "success";
}

// Ambil pengaturan pembayaran penjual
$stmt = $conn->prepare(
    "SELECT transfer_enabled, cod_enabled,
            bank_name, account_name, account_number
     FROM seller_payment_settings
     WHERE id_user = ?
     LIMIT 1"
);

$stmt->bind_param("i", $idUser);
$stmt->execute();

$result = $stmt->get_result();
$pengaturan = $result->fetch_assoc();

$stmt->close();

// Nilai awal jika belum ada pengaturan
$pengaturan = $pengaturan ?: [
    "transfer_enabled" => 0,
    "cod_enabled" => 0,
    "bank_name" => "",
    "account_name" => "",
    "account_number" => ""
];
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pengaturan Pembayaran - IAKN Market</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: #f5f7fc;
    color: #172746;
}

.container {
    width: min(850px, 92%);
    margin: auto;
}

.navbar {
    background: white;
    border-bottom: 1px solid #e7ecf4;
}

.nav-inner {
    min-height: 72px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.logo {
    font-size: 20px;
    font-weight: 800;
    color: #14264b;
    text-decoration: none;
}

.logo span {
    color: #3478f6;
}

.back {
    color: #3478f6;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

main {
    padding: 40px 0 70px;
}

.eyebrow {
    color: #3478f6;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1px;
    margin-bottom: 12px;
}

h1 {
    font-size: 30px;
    color: #14264b;
    margin-bottom: 10px;
}

.subtitle {
    color: #8190a8;
    font-size: 13px;
    line-height: 1.7;
    margin-bottom: 28px;
}

.card {
    background: white;
    border: 1px solid #e6ebf3;
    border-radius: 18px;
    padding: 25px;
    margin-bottom: 20px;
}

.card-header {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-bottom: 20px;
}

.icon-box {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: #edf3ff;
    display: grid;
    place-items: center;
    font-size: 22px;
}

.card-header h2 {
    font-size: 17px;
    color: #172746;
    margin-bottom: 5px;
}

.card-header p {
    font-size: 11px;
    color: #8b97aa;
}

.method-toggle {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 16px;
    background: #f7f9fd;
    border: 1px solid #e9eef6;
    border-radius: 12px;
    margin-bottom: 18px;
}

.method-title {
    font-size: 14px;
    font-weight: 700;
}

.method-description {
    font-size: 11px;
    color: #8996aa;
    margin-top: 5px;
    line-height: 1.5;
}

.switch {
    width: 48px;
    height: 26px;
    position: relative;
    flex-shrink: 0;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    inset: 0;
    background: #cbd3df;
    border-radius: 30px;
    cursor: pointer;
    transition: .25s;
}

.slider:before {
    content: "";
    position: absolute;
    width: 20px;
    height: 20px;
    left: 3px;
    top: 3px;
    background: white;
    border-radius: 50%;
    transition: .25s;
}

.switch input:checked + .slider {
    background: #3478f6;
}

.switch input:checked + .slider:before {
    transform: translateX(22px);
}

.form-group {
    margin-bottom: 17px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    padding: 13px;
    border: 1px solid #e1e7f0;
    border-radius: 9px;
    outline: none;
    font-family: inherit;
    font-size: 13px;
}

.form-group input:focus {
    border-color: #3478f6;
}

.hint {
    color: #8996aa;
    font-size: 11px;
    line-height: 1.6;
    margin-top: 7px;
}

.notice {
    padding: 14px;
    border-radius: 10px;
    font-size: 12px;
    line-height: 1.6;
    margin-bottom: 20px;
}

.success {
    color: #087b51;
    background: #e9f9f1;
}

.error {
    color: #b83232;
    background: #fff0f0;
}

.save-button {
    width: 100%;
    border: 0;
    border-radius: 11px;
    padding: 15px;
    background: #3478f6;
    color: white;
    font-family: inherit;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
}

.save-button:hover {
    background: #245fc9;
}

footer {
    text-align: center;
    padding: 25px;
    background: white;
    border-top: 1px solid #e7ecf4;
    color: #8996aa;
    font-size: 11px;
}

@media(max-width:600px) {
    h1 {
        font-size: 24px;
    }

    .card {
        padding: 17px;
    }

    .nav-inner {
        min-height: 65px;
    }
}

</style>
</head>

<body>

<nav class="navbar">
    <div class="container nav-inner">

        <a href="dashboard.php" class="logo">
            IAKN <span>MARKET</span>
        </a>

        <a href="dashboard.php" class="back">
            ← Dashboard
        </a>

    </div>
</nav>

<main class="container">

    <div class="eyebrow">
        PENGATURAN TOKO
    </div>

    <h1>Pengaturan Pembayaran</h1>

    <p class="subtitle">
        Pilih metode pembayaran yang ingin kamu sediakan
        untuk pembeli di tokomu.
    </p>

    <?php if ($pesan !== ""): ?>

        <div class="notice <?= htmlspecialchars($jenisPesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>

    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
        >

        <!-- TRANSFER BANK -->

        <section class="card">

            <div class="card-header">

                <div class="icon-box">🏦</div>

                <div>
                    <h2>Transfer Bank</h2>
                    <p>Pembayaran melalui rekening bank penjual</p>
                </div>

            </div>

            <div class="method-toggle">

                <div>
                    <div class="method-title">
                        Aktifkan Transfer Bank
                    </div>

                    <div class="method-description">
                        Pembeli dapat membayar melalui transfer.
                    </div>
                </div>

                <label class="switch">

                    <input
                        type="checkbox"
                        name="transfer_enabled"
                        value="1"
                        <?= $pengaturan["transfer_enabled"] ? "checked" : "" ?>
                    >

                    <span class="slider"></span>

                </label>

            </div>

            <div class="form-group">

                <label>Nama Bank</label>

                <input
                    type="text"
                    name="bank_name"
                    placeholder="Contoh: BRI, BNI, BCA, Mandiri"
                    value="<?= htmlspecialchars($pengaturan["bank_name"] ?? "") ?>"
                >

            </div>

            <div class="form-group">

                <label>Nama Pemilik Rekening</label>

                <input
                    type="text"
                    name="account_name"
                    placeholder="Masukkan nama pemilik rekening"
                    value="<?= htmlspecialchars($pengaturan["account_name"] ?? "") ?>"
                >

            </div>

            <div class="form-group">

                <label>Nomor Rekening</label>

                <input
                    type="text"
                    name="account_number"
                    placeholder="Masukkan nomor rekening"
                    value="<?= htmlspecialchars($pengaturan["account_number"] ?? "") ?>"
                >

                <p class="hint">
                    Pastikan informasi rekening benar agar pembeli
                    tidak salah melakukan transfer.
                </p>

            </div>

        </section>

        <!-- COD -->

        <section class="card">

            <div class="card-header">

                <div class="icon-box">📦</div>

                <div>
                    <h2>Cash on Delivery (COD)</h2>
                    <p>Pembayaran langsung ketika barang diterima</p>
                </div>

            </div>

            <div class="method-toggle">

                <div>
                    <div class="method-title">
                        Aktifkan COD
                    </div>

                    <div class="method-description">
                        Pembeli membayar langsung kepada penjual
                        saat menerima barang.
                    </div>
                </div>

                <label class="switch">

                    <input
                        type="checkbox"
                        name="cod_enabled"
                        value="1"
                        <?= $pengaturan["cod_enabled"] ? "checked" : "" ?>
                    >

                    <span class="slider"></span>

                </label>

            </div>

        </section>

        <button type="submit" class="save-button">
            Simpan Pengaturan Pembayaran
        </button>

    </form>

</main>

<footer>
    © 2026 IAKN MARKET
    <br>
    Marketplace Komunitas Kampus IAKN Tarutung
</footer>

</body>
</html>
