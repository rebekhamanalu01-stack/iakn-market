<?php
session_start();
require_once "config/database.php";

$pesan = "";
$emailInput = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $emailInput = $email;

    $stmt = $conn->prepare(
        "SELECT id_user, nama, email, password, role, status
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    if (!$stmt) {
        die("Terjadi kesalahan pada database.");
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user["password"])) {

        if ($user["status"] !== "aktif") {
            $pesan = "Akun belum aktif atau sedang dinonaktifkan.";
        } else {
            session_regenerate_id(true);

            $_SESSION["id_user"] = $user["id_user"];
            $_SESSION["nama"] = $user["nama"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];

            if (
                in_array(
                    $user["role"],
                    ["admin", "penjual", "mahasiswa", "dosen", "staf"],
                    true
                )
            ) {
                header("Location: splash.php");
                exit;
            }

            session_unset();
            session_destroy();
            $pesan = "Jenis akun tidak dikenali.";
        }

    } else {
        $pesan = "Email atau password salah.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - IAKN MARKET</title>

    <style>
        * {
            box-sizing: border-box;
        }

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

        .logo {
            display: block;
            width: 95px;
            height: 95px;
            object-fit: contain;
            margin: 0 auto 12px;
        }

        h1 {
            color: #18385F;
            text-align: center;
            margin-bottom: 8px;
        }

        p {
            color: #64748b;
            text-align: center;
        }

        label {
            display: block;
            margin-top: 12px;
            color: #334155;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin: 8px 0 16px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #4389D8;
            box-shadow: 0 0 0 3px #4389D822;
        }

        button {
            width: 100%;
            padding: 13px;
            border: 0;
            border-radius: 7px;
            background: #244B7A;
            color: white;
            font-weight: bold;
            font-size: 15px;
            cursor: pointer;
            transition: .2s;
        }

        button:hover {
            background: #18385F;
        }

        .pesan {
            color: #b91c1c;
            text-align: center;
            background: #fee2e2;
            padding: 10px;
            border-radius: 7px;
            margin-bottom: 15px;
        }

        a {
            color: #244B7A;
            font-weight: bold;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <div class="container">

        <img
            src="/iakn-market/assets/images/logo-iakn.png"
            alt="Logo IAKN Market"
            class="logo"
        >

        <h1>IAKN MARKET</h1>
        <p>Silakan masuk ke akunmu</p>

        <?php if (isset($_GET["daftar"])): ?>
            <p style="color:green">
                Pendaftaran berhasil. Silakan login.
            </p>
        <?php endif; ?>

        <?php if ($pesan): ?>
            <div class="pesan">
                <?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Email Kampus</label>
            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($emailInput, ENT_QUOTES, "UTF-8") ?>"
                placeholder="Masukkan email kampus"
                required
                autocomplete="username"
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Masukkan password"
                required
                autocomplete="current-password"
            >

            <button type="submit">Login</button>

        </form>

        <p>
            Belum punya akun?
            <a href="register.php">Daftar</a>
        </p>

    </div>

</body>
</html>