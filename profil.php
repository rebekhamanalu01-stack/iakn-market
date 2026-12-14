
<?php
session_start();
require_once __DIR__ . "/config/database.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Ambil informasi akun dari database
$idUser = (int) $_SESSION["id_user"];

$stmt = $conn->prepare("
    SELECT id_user, nama, email, role, status
    FROM users
    WHERE id_user = ?
    LIMIT 1
");

$stmt->bind_param("i", $idUser);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

$nama = $user["nama"];
$email = $user["email"];
$role = strtolower($user["role"]);
$status = $user["status"];

$inisial = strtoupper(substr($nama, 0, 1));

$jenisAkun = [
    "admin" => "Administrator",
    "penjual" => "Penjual",
    "mahasiswa" => "Mahasiswa / Pembeli",
    "dosen" => "Dosen",
    "staf" => "Staf"
];

$labelRole = $jenisAkun[$role] ?? ucfirst($role);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Profil Saya - IAKN Market</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6fc;
    color: #1e293b;
    padding-bottom: 90px;
}

.header {
    background: linear-gradient(120deg, #14264d, #2862d9);
    padding: 30px 20px 65px;
    color: white;
}

.header h2 {
    margin: 0;
    font-size: 22px;
}

.header p {
    margin: 8px 0 0;
    color: #dbeafe;
    font-size: 13px;
}

.container {
    max-width: 650px;
    margin: -40px auto 25px;
    padding: 0 16px;
}

.card {
    background: white;
    border: 1px solid #e4eaf4;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 16px;
}

.avatar {
    width: 75px;
    height: 75px;
    background: #2563eb;
    color: white;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 30px;
    font-weight: bold;
    margin-bottom: 15px;
}

.nama {
    font-size: 20px;
    font-weight: bold;
    margin-bottom: 5px;
}

.email {
    color: #64748b;
    font-size: 14px;
}

.judul {
    font-size: 16px;
    font-weight: bold;
    margin-bottom: 18px;
}

.info {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 0;
    border-bottom: 1px solid #edf0f5;
    font-size: 14px;
}

.info:last-child {
    border-bottom: none;
}

.label {
    color: #64748b;
}

.nilai {
    font-weight: 600;
    text-align: right;
}

.status {
    color: #15803d;
}

.logout {
    display: block;
    width: 100%;
    padding: 13px;
    background: #fff1f2;
    color: #dc2626;
    border: 1px solid #fecdd3;
    border-radius: 9px;
    text-align: center;
    text-decoration: none;
    font-weight: bold;
}

.logout:hover {
    background: #ffe4e6;
}

@media (min-width: 768px) {
    .header {
        padding-left: max(20px, calc((100% - 650px) / 2));
    }
}
</style>
</head>

<body>

<header class="header">
    <h2>Profil Saya</h2>
    <p>Informasi akun IAKN Market</p>
</header>

<main class="container">

    <section class="card">

        <div class="avatar">
            <?= e($inisial) ?>
        </div>

        <div class="nama">
            <?= e($nama) ?>
        </div>

        <div class="email">
            <?= e($email) ?>
        </div>

    </section>

    <section class="card">

        <div class="judul">Informasi Akun</div>

        <div class="info">
            <span class="label">ID Pengguna</span>
            <span class="nilai"><?= e($user["id_user"]) ?></span>
        </div>

        <div class="info">
            <span class="label">Nama Lengkap</span>
            <span class="nilai"><?= e($nama) ?></span>
        </div>

        <div class="info">
            <span class="label">Email</span>
            <span class="nilai"><?= e($email) ?></span>
        </div>

        <div class="info">
            <span class="label">Jenis Akun</span>
            <span class="nilai"><?= e($labelRole) ?></span>
        </div>

        <div class="info">
            <span class="label">Status Akun</span>
            <span class="nilai status"><?= e(ucfirst($status)) ?></span>
        </div>

    </section>

    <a href="logout.php" class="logout"
       onclick="return confirm('Apakah kamu yakin ingin keluar?')">
        Keluar dari Akun
    </a>

</main>

<?php include __DIR__ . "/bottom-nav.php"; ?>

</body>
</html>

