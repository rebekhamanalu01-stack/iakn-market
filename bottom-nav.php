
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = strtolower(trim($_SESSION["role"] ?? "mahasiswa"));
$isPenjual = ($role === "penjual");

$halaman = basename($_SERVER["PHP_SELF"]);

$menuAktif = [
    "dashboard.php" => "beranda",
    "dashboard_penjual.php" => "beranda",
    "daftar.php" => "produk",
    "detail.php" => "produk",
    "tambah.php" => "jual",
    "keranjang.php" => "keranjang",
    "pesanan.php" => "pesanan",
    "pesanan_penjual.php" => "pesanan",
    "profil.php" => "profil"
];

$aktif = $menuAktif[$halaman] ?? "";

$linkBeranda = $isPenjual
    ? "/iakn-market/dashboard_penjual.php"
    : "/iakn-market/dashboard.php";

$linkPesanan = $isPenjual
    ? "/iakn-market/pesanan_penjual.php"
    : "/iakn-market/pesanan.php";
?>

<style>
.bottom-nav {
    position: fixed !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    z-index: 99999 !important;
    width: 100% !important;
    height: 68px !important;
    display: grid !important;
    grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
    background: #FFFFFF !important;
    border-top: 1px solid #DFE7F0 !important;
    box-shadow: 0 -4px 15px rgba(0, 0, 0, .05);
    padding: 0 0 env(safe-area-inset-bottom) !important;
    box-sizing: content-box;
}

.bottom-nav a {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
    min-width: 0 !important;
    width: 100% !important;
    height: 68px !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 5px !important;
    background: #FFFFFF !important;
    color: #64748B !important;
    font-size: 10px !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    white-space: nowrap;
    transition: color .2s ease, background .2s ease;
    -webkit-tap-highlight-color: transparent;
}

.bottom-nav a.active {
    color: #4389D8 !important;
    background: #EAF1F9 !important;
    font-weight: 800 !important;
}

.bottom-nav svg {
    display: block !important;
    width: 23px !important;
    height: 23px !important;
    fill: none !important;
    stroke: #64748B !important;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}

.bottom-nav a.active svg {
    stroke: #4389D8 !important;
    stroke-width: 2.3;
}

.bottom-nav a:active {
    color: #4389D8 !important;
    background: #DCEAF9 !important;
}

.bottom-nav a:active svg {
    stroke: #4389D8 !important;
}

.bottom-nav a:focus-visible {
    color: #4389D8 !important;
    outline: 2px solid #4389D8;
    outline-offset: -3px;
}

@media (min-width: 900px) {
    .bottom-nav {
        max-width: 520px;
        left: 50% !important;
        right: auto !important;
        transform: translateX(-50%);
        border: 1px solid #DFE7F0;
        border-bottom: 0;
        border-radius: 16px 16px 0 0;
    }
}
</style>

<nav class="bottom-nav">

    <!-- BERANDA -->
    <a href="<?= $linkBeranda ?>"
       class="<?= $aktif === 'beranda' ? 'active' : '' ?>">

        <svg viewBox="0 0 24 24">
            <path d="m3 10 9-7 9 7"></path>
            <path d="M5 9v12h14V9"></path>
            <path d="M9 21v-7h6v7"></path>
        </svg>

        Beranda
    </a>

    <!-- PRODUK -->
    <a href="/iakn-market/produk/daftar.php"
       class="<?= $aktif === 'produk' ? 'active' : '' ?>">

        <svg viewBox="0 0 24 24">
            <rect x="3" y="3" width="7" height="7" rx="1"></rect>
            <rect x="14" y="3" width="7" height="7" rx="1"></rect>
            <rect x="3" y="14" width="7" height="7" rx="1"></rect>
            <rect x="14" y="14" width="7" height="7" rx="1"></rect>
        </svg>

        Produk
    </a>

    <!-- JUAL / KERANJANG -->
    <?php if ($isPenjual): ?>

        <a href="/iakn-market/produk/tambah.php"
           class="<?= $aktif === 'jual' ? 'active' : '' ?>">

            <svg viewBox="0 0 24 24">
                <path d="M12 5v14"></path>
                <path d="M5 12h14"></path>
            </svg>

            Jual
        </a>

    <?php else: ?>

        <a href="/iakn-market/keranjang.php"
           class="<?= $aktif === 'keranjang' ? 'active' : '' ?>">

            <svg viewBox="0 0 24 24">
                <path d="M3 3h2l2.5 12h11L21 7H6"></path>
                <circle cx="10" cy="20" r="1"></circle>
                <circle cx="18" cy="20" r="1"></circle>
            </svg>

            Keranjang
        </a>

    <?php endif; ?>

    <!-- PESANAN -->
    <a href="<?= $linkPesanan ?>"
       class="<?= $aktif === 'pesanan' ? 'active' : '' ?>">

        <svg viewBox="0 0 24 24">
            <path d="M4 5h16v15H4z"></path>
            <path d="M8 9h8M8 13h8M8 17h5"></path>
        </svg>

        Pesanan
    </a>

    <!-- PROFIL -->
    <a href="/iakn-market/profil.php"
       class="<?= $aktif === 'profil' ? 'active' : '' ?>">

        <svg viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4 21a8 8 0 0 1 16 0"></path>
        </svg>

        Profil
    </a>

</nav>
