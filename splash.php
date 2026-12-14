<?php
session_start();

// Pastikan pengguna sudah login
if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

// Tentukan dashboard berdasarkan role
$role = strtolower($_SESSION["role"] ?? "");

if ($role === "admin") {
    $tujuan = "dashboard_admin.php";
} elseif (in_array($role, ["penjual", "mahasiswa", "dosen", "staf"], true)) {
    $tujuan = "dashboard.php";
} else {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

$nama = $_SESSION["nama"] ?? "Pengguna";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>IAKN Market</title>

    <meta http-equiv="refresh" content="3;url=<?= htmlspecialchars($tujuan, ENT_QUOTES, 'UTF-8') ?>">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #eef4fb, #ffffff, #e4edf8);
            overflow: hidden;
        }

        .splash {
            text-align: center;
            padding: 25px;
            animation: muncul 1s ease;
        }

        .logo-wrapper {
            width: 150px;
            height: 150px;
            margin: 0 auto 22px;
            background: white;
            border-radius: 28px;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 12px 40px #18385f20;
            animation: mengambang 2s ease-in-out infinite;
        }

        .logo-wrapper img {
            width: 125px;
            height: 125px;
            object-fit: contain;
        }

        h1 {
            color: #18385F;
            font-size: 29px;
            margin: 0 0 10px;
            letter-spacing: 1px;
        }

        .subtitle {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .welcome {
            color: #244B7A;
            font-size: 14px;
            margin-bottom: 22px;
        }

        .loading {
            display: flex;
            justify-content: center;
            gap: 7px;
        }

        .loading span {
            width: 9px;
            height: 9px;
            background: #4389D8;
            border-radius: 50%;
            animation: titik .8s infinite alternate;
        }

        .loading span:nth-child(2) {
            animation-delay: .2s;
        }

        .loading span:nth-child(3) {
            animation-delay: .4s;
        }

        .footer {
            margin-top: 30px;
            color: #94a3b8;
            font-size: 11px;
        }

        @keyframes mengambang {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-9px);
            }
        }

        @keyframes titik {
            from {
                opacity: .3;
                transform: translateY(0);
            }
            to {
                opacity: 1;
                transform: translateY(-6px);
            }
        }

        @keyframes muncul {
            from {
                opacity: 0;
                transform: scale(.92);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @media (max-width: 480px) {
            .logo-wrapper {
                width: 130px;
                height: 130px;
            }

            .logo-wrapper img {
                width: 110px;
                height: 110px;
            }

            h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

    <div class="splash">

        <div class="logo-wrapper">
            <img
                src="/iakn-market/assets/images/logo-iakn.png"
                alt="Logo IAKN Market"
            >
        </div>

        <h1>IAKN MARKET</h1>

        <div class="subtitle">
            Marketplace Keluarga Besar IAKN Tarutung
        </div>

        <div class="welcome">
            Selamat datang, <?= htmlspecialchars($nama, ENT_QUOTES, "UTF-8") ?>!
        </div>

        <div class="loading">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <div class="footer">
            Memuat aplikasi...
        </div>

    </div>

    <script>
        const tujuan = <?= json_encode($tujuan) ?>;

        setTimeout(function () {
            window.location.replace(tujuan);
        }, 3000);
    </script>

</body>
</html>