
<?php
error_reporting(E_ALL);
ini_set("display_errors", "1");

session_start();
require_once __DIR__ . "/config/database.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$nama = $_SESSION["nama"] ?? "Pengguna";
$role = strtolower($_SESSION["role"] ?? "mahasiswa");
$isPenjual = ($role === "penjual");
$idUser = (int) $_SESSION["id_user"];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// NOTIFIKASI
$notifQuery = $conn->prepare("
    SELECT id_notification, judul, pesan, link, is_read, created_at
    FROM notifications
    WHERE id_user = ?
    ORDER BY created_at DESC
    LIMIT 10
");

if (!$notifQuery) {
    die("Gagal mengambil notifikasi: " . e($conn->error));
}

$notifQuery->bind_param("i", $idUser);
$notifQuery->execute();
$notifikasi = $notifQuery->get_result();

$notifBelumDibaca = $conn->prepare("
    SELECT COUNT(*) AS jumlah
    FROM notifications
    WHERE id_user = ? AND is_read = 0
");

if (!$notifBelumDibaca) {
    die("Gagal menghitung notifikasi: " . e($conn->error));
}

$notifBelumDibaca->bind_param("i", $idUser);
$notifBelumDibaca->execute();
$jumlahNotif = (int)$notifBelumDibaca->get_result()->fetch_assoc()["jumlah"];

// KATEGORI
$kategoriQuery = $conn->query("
    SELECT id_category, nama_kategori
    FROM categories
    ORDER BY nama_kategori ASC
");

if (!$kategoriQuery) {
    die("Gagal mengambil kategori: " . e($conn->error));
}

// PRODUK
$produkQuery = $conn->query("
    SELECT
        p.id_product,
        p.nama_produk,
        p.harga,
        p.stok,
        p.foto,
        p.status,
        c.nama_kategori
    FROM products p
    LEFT JOIN categories c
        ON p.id_category = c.id_category
    WHERE p.status <> 'disembunyikan'
    ORDER BY p.created_at DESC
    LIMIT 12
");

if (!$produkQuery) {
    die("Gagal mengambil produk: " . e($conn->error));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>IAKN Market - Beranda</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<script>
(function () {
    const tema = localStorage.getItem("iakn-theme") || "light";
    document.documentElement.setAttribute("data-theme", tema);
})();
</script>

<style>
:root {
    color-scheme: light;
    --primary: #244B7A;
    --primary-dark: #18385F;
    --primary-soft: #EAF1F9;
    --accent: #4389D8;
    --bg: #F3F6FA;
    --card: #FFFFFF;
    --text: #192B42;
    --muted: #718096;
    --border: #DFE7F0;
    --header: #244B7A;
    --shadow: 0 8px 24px rgba(28,59,94,.08);
}

html[data-theme="dark"] {
    color-scheme: dark;
    --primary: #82B5EF;
    --primary-dark: #A9D0FA;
    --primary-soft: #263D59;
    --accent: #4389D8;
    --bg: #111B2A;
    --card: #1B293B;
    --text: #EDF3FA;
    --muted: #A5B4C7;
    --border: #314258;
    --header: #172438;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: "Segoe UI", Arial, sans-serif;
    background: var(--bg);
    color: var(--text);
    padding-bottom: 90px;
    transition: .2s;
}

a {
    color: inherit;
    text-decoration: none;
}

button, input {
    font-family: inherit;
}

.container {
    width: min(1200px, 94%);
    margin: auto;
}

/* HEADER */
.header {
    background: linear-gradient(120deg, #173D78, #2864C7);
    border: none;
    position: sticky;
    top: 0;
    z-index: 100;
}

.header-content {
    min-height: 70px;
    display: flex;
    align-items: center;
    gap: 18px;
}

/* LOGO DAN NAMA IAKN MARKET */
.logo {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    flex-shrink: 0;
    gap: 10px;
    min-height: 62px;
    text-decoration: none;
}

.logo img {
    display: block;
    width: 55px;
    height: 55px;
    object-fit: contain;
    background: transparent;
    padding: 0;
    border: none;
    border-radius: 0;
    box-shadow: none;
}

.logo-text {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 3px;
    white-space: nowrap;
}

.logo-text strong {
    color: #FFFFFF;
    font-size: 18px;
    font-weight: 800;
    letter-spacing: .4px;
    line-height: 1.2;
}

.logo-text small {
    color: #DCEBFF;
    font-size: 10px;
    font-weight: 500;
    line-height: 1.2;
}

/* PENCARIAN */
.search {
    flex: 1;
    display: flex;
    align-items: center;
    min-width: 0;
    height: 44px;
    background: #FFFFFF;
    border: 1px solid rgba(255,255,255,.5);
    border-radius: 999px;
    padding: 3px 4px 3px 16px;
}

.search:focus-within {
    border-color: #FFFFFF;
    box-shadow: 0 0 0 3px rgba(255,255,255,.18);
}

.search input {
    width: 100%;
    min-width: 0;
    border: none;
    outline: none;
    background: transparent;
    color: #192B42;
    font-size: 13px;
}

.search input::placeholder {
    color: #718096;
}

.search button {
    height: 36px;
    padding: 0 18px;
    border: none;
    border-radius: 999px;
    background: #FFFFFF;
    color: #2864C7;
    cursor: pointer;
    font-weight: 700;
}

.search button:hover {
    background: #EAF1F9;
}

/* BAGIAN KANAN HEADER */
.header-right {
    display: flex;
    align-items: center;
    gap: 9px;
}

.icon-btn {
    width: 38px;
    height: 38px;
    border: 1px solid rgba(255,255,255,.55);
    border-radius: 50%;
    background: transparent;
    color: #FFFFFF;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}

.icon-btn:hover {
    background: rgba(255,255,255,.16);
    border-color: #FFFFFF;
    color: #FFFFFF;
}

/* NOTIFIKASI */
.notification-wrapper {
    position: relative;
}

.notification-count {
    position: absolute;
    top: -4px;
    right: -4px;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 20px;
    background: #4389D8;
    color: white;
    font-size: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-panel {
    display: none;
    position: absolute;
    top: 48px;
    right: 0;
    width: 340px;
    max-width: calc(100vw - 24px);
    max-height: 410px;
    overflow-y: auto;
    background: var(--card);
    color: var(--text);
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: var(--shadow);
    z-index: 300;
}

.notification-panel.show {
    display: block;
}

.notification-heading {
    padding: 14px 16px;
    font-weight: 700;
    border-bottom: 1px solid var(--border);
}

.notification-item {
    display: block;
    padding: 12px 16px;
    border-bottom: 1px solid var(--border);
}

.notification-item:hover,
.notification-item.unread {
    background: var(--primary-soft);
}

.notification-item strong {
    display: block;
    font-size: 13px;
    margin-bottom: 4px;
}

.notification-item p {
    font-size: 12px;
    color: var(--muted);
    line-height: 1.5;
}

.notification-item small {
    display: block;
    margin-top: 6px;
    color: var(--muted);
}

.notification-empty {
    padding: 28px 16px;
    text-align: center;
    color: var(--muted);
}

/* KONTEN */
main.container {
    padding-top: 20px;
}

/* BANNER */
.hero {
    position: relative;
    overflow: hidden;
    border-radius: 18px;
    background: linear-gradient(120deg,#142F50,#244B7A 55%,#4389D8);
    color: white;
    min-height: 235px;
    box-shadow: 0 12px 28px rgba(36,75,122,.18);
}

.hero::after {
    content: "";
    position: absolute;
    right: -60px;
    bottom: -70px;
    width: 240px;
    height: 240px;
    border-radius: 50%;
    background: rgba(255,255,255,.08);
}

.slide {
    display: none;
    min-height: 235px;
    padding: 34px 44px 46px;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    position: relative;
    z-index: 1;
}

.slide.active {
    display: flex;
}

.hero-badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 30px;
    background: rgba(255,255,255,.18);
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 10px;
}

.slide h1 {
    font-size: clamp(22px,3vw,32px);
    margin-bottom: 10px;
    line-height: 1.25;
    color: white;
}

.slide p {
    color: rgba(255,255,255,.92);
    font-size: 14px;
    line-height: 1.65;
    max-width: 520px;
}

.slide-icon {
    font-size: 88px;
    color: rgba(255,255,255,.9);
    flex-shrink: 0;
}

.banner-action {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 18px;
    padding: 10px 20px;
    background: white;
    color: #244B7A;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}

.banner-action:hover {
    background: #EAF1F9;
}

.dots {
    position: absolute;
    bottom: 16px;
    left: 44px;
    display: flex;
    gap: 7px;
    z-index: 2;
}

.dot {
    width: 8px;
    height: 8px;
    border: none;
    border-radius: 20px;
    background: rgba(255,255,255,.45);
    cursor: pointer;
}

.dot.active {
    width: 24px;
    background: white;
}

/* SECTION */
.section {
    margin-top: 30px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.section-heading h2 {
    font-size: 18px;
    color: var(--text);
}

.section-heading a {
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
}

/* KATEGORI */
.category-grid {
    display: grid;
    grid-template-columns: repeat(7,1fr);
    gap: 12px;
}

.category-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 16px 8px;
    text-align: center;
    transition: .2s;
}

.category-card:hover {
    transform: translateY(-2px);
    border-color: var(--primary);
    box-shadow: var(--shadow);
}

.category-icon {
    width: 48px;
    height: 48px;
    margin: 0 auto 10px;
    border-radius: 14px;
    font-size: 21px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--primary-soft);
    color: var(--primary);
}

.category-card span {
    font-size: 12px;
    font-weight: 600;
    line-height: 1.35;
    display: block;
}

/* PRODUK */
.product-grid {
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 16px;
}

.product-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: .2s;
}

.product-card:hover {
    transform: translateY(-2px);
    border-color: var(--primary);
    box-shadow: var(--shadow);
}

.product-image {
    position: relative;
    height: 178px;
    background: var(--primary-soft);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.stok-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    padding: 4px 9px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
    background: rgba(20,47,80,.85);
    color: white;
}

.product-placeholder {
    font-size: 46px;
    color: var(--muted);
}

.product-info {
    padding: 14px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.product-cat {
    font-size: 11px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 4px;
}

.product-info h3 {
    font-size: 13px;
    font-weight: 600;
    line-height: 1.45;
    min-height: 39px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    margin-bottom: 10px;
}

.price {
    color: var(--primary);
    font-size: 16px;
    font-weight: 800;
    margin-top: auto;
    padding-top: 4px;
}

.empty {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 36px 20px;
    text-align: center;
    color: var(--muted);
}

/* FOOTER */
.footer {
    margin-top: 44px;
    background: var(--card);
    border-top: 1px solid var(--border);
    color: var(--muted);
    padding: 24px 0;
    text-align: center;
    font-size: 12px;
}

/* NAVIGASI BAWAH */
.bottom-nav {
    background: #FFFFFF !important;
    border-top: 1px solid #DFE7F0 !important;
}

html[data-theme="dark"] .bottom-nav {
    background: #172438 !important;
    border-top-color: #314258 !important;
}

/* TABLET */
@media(max-width:900px) {
    .category-grid {
        grid-template-columns: repeat(4,1fr);
    }

    .product-grid {
        grid-template-columns: repeat(3,1fr);
    }
}

/* HP */
@media(max-width:800px) {
    .header-content {
        flex-wrap: wrap;
        gap: 10px;
        padding: 10px 0;
    }

    .logo {
        flex: 1;
        justify-content: flex-start;
        min-width: 0;
        min-height: 48px;
        gap: 8px;
    }

    .logo img {
        width: 45px;
        height: 45px;
        max-width: 45px;
    }

    .logo-text strong {
        font-size: 16px;
    }

    .logo-text small {
        font-size: 9px;
    }

    .search {
        flex-basis: 100%;
        order: 3;
        height: 41px;
    }

    .slide {
        padding: 26px 22px 44px;
        min-height: 205px;
    }

    .slide-icon {
        font-size: 56px;
    }

    .dots {
        left: 22px;
    }
}

@media(max-width:560px) {
    body {
        padding-bottom: 80px;
    }

    .icon-btn {
        width: 34px;
        height: 34px;
        font-size: 15px;
    }

    .search button {
        width: 36px;
        padding: 0;
        background: #FFFFFF;
        color: #2864C7;
    }

    .search button span {
        display: none;
    }

    .hero,
    .slide {
        min-height: 185px;
    }

    .slide h1 {
        font-size: 20px;
    }

    .slide p {
        font-size: 12px;
    }

    .slide-icon {
        display: none;
    }

    .category-grid {
        grid-template-columns: repeat(3,1fr);
        gap: 9px;
    }

    .category-icon {
        width: 42px;
        height: 42px;
        font-size: 19px;
    }

    .category-card span {
        font-size: 11px;
    }

    .product-grid {
        grid-template-columns: repeat(2,1fr);
        gap: 11px;
    }

    .product-image {
        height: 138px;
    }

    .product-info {
        padding: 11px;
    }

    .price {
        font-size: 14px;
    }
}

@media(prefers-reduced-motion:reduce) {
    *,
    *::before,
    *::after {
        scroll-behavior: auto !important;
        transition-duration: .01ms !important;
    }
}
</style>
</head>

<body>

<header class="header">
    <div class="container header-content">

        <a href="dashboard.php" class="logo" title="IAKN Market">
            <img
                src="/iakn-market/assets/images/logo-iakn.png?v=5"
                alt="Logo IAKN Market"
            >

            <span class="logo-text">
                <strong>IAKN MARKET</strong>
                <small>Marketplace Kampus</small>
            </span>
        </a>

        <form class="search" action="produk/daftar.php" method="GET">
            <input
                type="text"
                name="q"
                placeholder="Cari buku, makanan, atau kebutuhan kampus..."
            >
            <button type="submit" aria-label="Cari produk">
                <i class="bi bi-search"></i>
                <span>Cari</span>
            </button>
        </form>

        <div class="header-right">

            <div class="notification-wrapper">
                <button
                    type="button"
                    class="icon-btn"
                    id="notificationButton"
                    title="Notifikasi"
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
                        Notifikasi
                    </div>

                    <?php if ($notifikasi->num_rows > 0): ?>
                        <?php while ($notif = $notifikasi->fetch_assoc()): ?>
                            <a
                                class="notification-item <?= !$notif["is_read"] ? "unread" : "" ?>"
                                href="notifikasi_baca.php?id=<?= (int)$notif["id_notification"] ?>"
                            >
                                <strong><?= e($notif["judul"]) ?></strong>
                                <p><?= e($notif["pesan"]) ?></p>
                                <small>
                                    <?= date("d/m/Y H:i", strtotime($notif["created_at"])) ?>
                                </small>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="notification-empty">
                            <i class="bi bi-bell-slash" style="font-size:24px"></i>
                            <p style="margin-top:6px">Belum ada notifikasi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <button
                type="button"
                class="icon-btn"
                id="themeToggle"
                title="Ganti tema"
            >
                <i class="bi bi-moon-stars-fill"></i>
            </button>

        </div>
    </div>
</header>

<main class="container">

    <section class="hero">

        <div class="slide active">
            <div>
                <span class="hero-badge">MARKETPLACE KAMPUS</span>
                <h1>Selamat Datang di IAKN Market</h1>
                <p>
                    Jual beli produk mahasiswa, dosen, dan keluarga besar
                    IAKN Tarutung dengan lebih cepat dan praktis.
                </p>
                <a href="produk/daftar.php" class="banner-action">
                    Mulai Belanja <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <i class="bi bi-shop-window slide-icon"></i>
        </div>

        <div class="slide">
            <div>
                <span class="hero-badge">PRODUK LOKAL</span>
                <h1>Dukung Karya &amp; Usaha Warga Kampus</h1>
                <p>
                    Temukan kebutuhan kuliah, kuliner, hingga produk kreatif
                    langsung dari penjual di lingkungan kampus.
                </p>
                <a href="produk/daftar.php" class="banner-action">
                    Jelajahi Produk <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <i class="bi bi-bag-heart slide-icon"></i>
        </div>

        <div class="slide">
            <div>
                <span class="hero-badge">PRAKTIS &amp; AMAN</span>
                <h1>Belanja Harian dalam Satu Tempat</h1>
                <p>
                    Cek stok terbaru, pantau notifikasi pesanan, dan kelola
                    belanjaan Anda dengan mudah.
                </p>
                <a href="produk/daftar.php" class="banner-action">
                    Lihat Katalog <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <i class="bi bi-shield-check slide-icon"></i>
        </div>

        <div class="dots">
            <button type="button" class="dot active" aria-label="Banner 1" onclick="showSlide(0)"></button>
            <button type="button" class="dot" aria-label="Banner 2" onclick="showSlide(1)"></button>
            <button type="button" class="dot" aria-label="Banner 3" onclick="showSlide(2)"></button>
        </div>

    </section>

    <!-- KATEGORI -->
    <section class="section">
        <div class="section-heading">
            <h2>Kategori Pilihan</h2>
            <a href="produk/daftar.php">
                Lihat Semua <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="category-grid">
            <?php
            $nomorKategori = 0;
            $ikonKategori = [
                "bi-book",
                "bi-cup-hot",
                "bi-bag",
                "bi-laptop",
                "bi-shirt",
                "bi-grid"
            ];
            ?>

            <?php if ($kategoriQuery->num_rows > 0): ?>
                <?php while ($kategori = $kategoriQuery->fetch_assoc()): ?>
                    <?php
                    $ikon = $ikonKategori[$nomorKategori % count($ikonKategori)];
                    $nomorKategori++;
                    ?>

                    <a
                        class="category-card"
                        href="produk/daftar.php?kategori=<?= (int)$kategori["id_category"] ?>"
                    >
                        <div class="category-icon">
                            <i class="bi <?= e($ikon) ?>"></i>
                        </div>
                        <span><?= e($kategori["nama_kategori"]) ?></span>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty">Belum ada kategori produk.</div>
            <?php endif; ?>
        </div>
    </section>

    <!-- PRODUK TERBARU -->
    <section class="section">
        <div class="section-heading">
            <h2>Produk Terbaru</h2>
            <a href="produk/daftar.php">
                Lihat Semua <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <?php if ($produkQuery->num_rows > 0): ?>
            <div class="product-grid">

                <?php while ($produk = $produkQuery->fetch_assoc()): ?>
                    <?php
                    $foto = trim((string)($produk["foto"] ?? ""));
                    $fotoPath = "";

                    if ($foto !== "") {
                        $fotoPath = "uploads/produk/" . rawurlencode(basename($foto));
                    }
                    ?>

                    <a
                        href="produk/detail.php?id=<?= (int)$produk["id_product"] ?>"
                        class="product-card"
                    >

                        <div class="product-image">
                            <?php if ($fotoPath !== ""): ?>
                                <img
                                    src="<?= e($fotoPath) ?>"
                                    alt="<?= e($produk["nama_produk"]) ?>"
                                    loading="lazy"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='block';"
                                >
                                <i
                                    class="bi bi-image product-placeholder"
                                    style="display:none"
                                ></i>
                            <?php else: ?>
                                <i class="bi bi-image product-placeholder"></i>
                            <?php endif; ?>

                            <span class="stok-badge">
                                <?= (int)$produk["stok"] > 0 ? "Tersedia" : "Stok Habis" ?>
                            </span>
                        </div>

                        <div class="product-info">
                            <span class="product-cat">
                                <?= e($produk["nama_kategori"] ?? "Umum") ?>
                            </span>

                            <h3><?= e($produk["nama_produk"]) ?></h3>

                            <div class="price">
                                Rp <?= number_format((float)$produk["harga"], 0, ",", ".") ?>
                            </div>
                        </div>

                    </a>
                <?php endwhile; ?>

            </div>
        <?php else: ?>
            <div class="empty">
                <i class="bi bi-box-seam" style="font-size:38px"></i>
                <p style="margin-top:10px">
                    Belum ada produk yang tersedia.
                </p>
            </div>
        <?php endif; ?>

    </section>

</main>

<!-- FOOTER -->
<footer class="footer">
    <div class="container">
        <p>
            &copy; <?= date("Y") ?> IAKN Market.
            Marketplace Keluarga Besar IAKN Tarutung.
        </p>
    </div>
</footer>

<!-- NAVIGASI BAWAH -->
<?php
$bottomNavFile = __DIR__ . "/bottom-nav.php";

if (file_exists($bottomNavFile)) {
    require $bottomNavFile;
}
?>

<script>
// SLIDER BANNER
let slideIndex = 0;
let slideTimer;

function showSlide(index) {
    const slides = document.querySelectorAll(".slide");
    const dots = document.querySelectorAll(".dot");

    if (!slides.length) return;

    slideIndex = (index + slides.length) % slides.length;

    slides.forEach((slide, i) => {
        slide.classList.toggle("active", i === slideIndex);
    });

    dots.forEach((dot, i) => {
        dot.classList.toggle("active", i === slideIndex);
    });

    clearInterval(slideTimer);

    slideTimer = setInterval(() => {
        showSlide(slideIndex + 1);
    }, 4500);
}

showSlide(0);

// NOTIFIKASI
const notificationButton = document.getElementById("notificationButton");
const notificationPanel = document.getElementById("notificationPanel");

notificationButton?.addEventListener("click", function(event) {
    event.stopPropagation();
    notificationPanel.classList.toggle("show");
});

document.addEventListener("click", function(event) {
    if (
        notificationPanel &&
        notificationButton &&
        !notificationPanel.contains(event.target) &&
        !notificationButton.contains(event.target)
    ) {
        notificationPanel.classList.remove("show");
    }
});

// MODE GELAP DAN TERANG
const themeToggle = document.getElementById("themeToggle");

function updateThemeIcon() {
    if (!themeToggle) return;

    const tema = document.documentElement.getAttribute("data-theme");

    themeToggle.innerHTML = tema === "dark"
        ? '<i class="bi bi-sun-fill"></i>'
        : '<i class="bi bi-moon-stars-fill"></i>';
}

updateThemeIcon();

themeToggle?.addEventListener("click", function() {
    const temaSekarang =
        document.documentElement.getAttribute("data-theme");

    const temaBaru = temaSekarang === "dark" ? "light" : "dark";

    document.documentElement.setAttribute("data-theme", temaBaru);
    localStorage.setItem("iakn-theme", temaBaru);

    updateThemeIcon();
});
</script>

</body>
</html>
