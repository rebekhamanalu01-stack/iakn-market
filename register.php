<?php
require_once "config/database.php";

$pesan = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nim = trim($_POST["nim"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi"] ?? "";

    if ($nim === "" || $email === "" || $password === "") {
        $pesan = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak sama.";
    } else {
        // Cocokkan NIM dan email dengan data anggota kampus
        $stmt = $conn->prepare(
            "SELECT id, nama, email_kampus, jenis_anggota, status_anggota
             FROM verified_members
             WHERE nim = ? AND email_kampus = ?
             LIMIT 1"
        );
        $stmt->bind_param("ss", $nim, $email);
        $stmt->execute();
        $anggota = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$anggota) {
            $pesan = "Data anggota kampus tidak ditemukan. Periksa NIM dan email kampus.";
        } elseif ($anggota["status_anggota"] !== "aktif") {
            $pesan = "Status keanggotaan kampus tidak aktif.";
        } else {
            $id_anggota = $anggota["id"];

            // Periksa apakah anggota sudah memiliki akun
            $cek = $conn->prepare(
                "SELECT id_user FROM users WHERE verified_member_id = ? LIMIT 1"
            );
            $cek->bind_param("i", $id_anggota);
            $cek->execute();
            $sudah_terdaftar = $cek->get_result()->num_rows > 0;
            $cek->close();

            if ($sudah_terdaftar) {
                $pesan = "Anggota ini sudah memiliki akun.";
            } else {
                $nama = $anggota["nama"];
                $role = $anggota["jenis_anggota"];
                $hash_password = password_hash($password, PASSWORD_DEFAULT);
                $status = "aktif";

                $insert = $conn->prepare(
                    "INSERT INTO users
                    (verified_member_id, nama, email, password, role, status)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $insert->bind_param(
                    "isssss",
                    $id_anggota,
                    $nama,
                    $email,
                    $hash_password,
                    $role,
                    $status
                );

                if ($insert->execute()) {
                    header("Location: login.php?daftar=berhasil");
                    exit;
                } else {
                    $pesan = "Pendaftaran gagal. Silakan coba lagi.";
                }

                $insert->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - IAKN MARKET</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            background: white;
            width: 100%;
            max-width: 420px;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 5px 20px #00000012;
        }
        h1 { color: #164e63; text-align: center; }
        p { color: #64748b; text-align: center; }
        input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 16px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
        }
        button {
            width: 100%;
            padding: 13px;
            border: 0;
            border-radius: 7px;
            background: #0f766e;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
        .pesan { color: #b91c1c; text-align: center; }
        a { color: #0f766e; }
    </style>
</head>
<body>
    <div class="container">
        <h1>IAKN MARKET</h1>
        <p>Buat akun anggota IAKN Tarutung</p>

        <?php if ($pesan): ?>
            <div class="pesan">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>NIM / ID Anggota</label>
            <input type="text" name="nim" required>

            <label>Email Kampus</label>
            <input type="email" name="email" required>

            <label>Password</label>
            <input type="password" name="password" minlength="8" required>

            <label>Konfirmasi Password</label>
            <input type="password" name="konfirmasi" minlength="8" required>

            <button type="submit">Daftar Sekarang</button>
        </form>

        <p>Sudah punya akun? <a href="login.php">Login</a></p>
    </div>
</body>
</html>