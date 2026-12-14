
<?php
// Halaman utama IAKN Market
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>IAKN Market | Marketplace Kampus</title>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');

:root {
    --navy: #101c3b;
    --blue: #2563eb;
    --orange: #ff8a32;
    --light: #f5f7fc;
    --text: #18233d;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: var(--light);
    color: var(--text);
}

a {
    text-decoration: none;
    color: inherit;
}

/* NAVBAR */
.navbar {
    background: var(--navy);
    padding: 17px 7%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;
    color: white;
}

.logo {
    font-size: 25px;
    font-weight: 900;
    letter-spacing: -1px;
    white-space: nowrap;
}

.logo span {
    color: #60a5fa;
}

.nav-search {
    flex: 1;
    max-width: 520px;
    position: relative;
}

.nav-search input {
    width: 100%;
    padding: 14px 20px;
    border: none;
    outline: none;
    border-radius: 12px;
    font-size: 14px;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 22px;
    font-size: 14px;
    font-weight: 600;
}

.nav-links a:hover {
    color: #93c5fd;
}

.btn-login {
    background: white;
    color: var(--navy);
    padding: 11px 20px;
    border-radius: 10px;
    font-weight: 800;
}

/* HERO */
.hero {
    margin: 35px auto;
    width: 86%;
    min-height: 340px;
    border-radius: 25px;
    padding: 55px;
    background:
        radial-gradient(circle at 85% 20%, #3b82f6 0%, transparent 35%),
        linear-gradient(120deg, #101c3b, #1d4ed8);
    display: flex;
    align-items: center;
    justify-content: space-between;
    overflow: hidden;
    color: white;
    position: relative;
}

.hero-content {
    max-width: 530px;
    z-index: 1;
}

.hero-label {
    display: inline-block;
    background: rgba(255,255,255,.15);
    padding: 9px 15px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 22px;
}

.hero h1 {
    font-size: clamp(32px, 4vw, 49px);
    line-height: 1.15;
    font-weight: 900;
    margin-bottom: 17px;
}

.hero h1 span {
    color: #ffae65;
}

.hero p {
    color: #dbeafe;
    line-height: 1.8;
    font-size: 15px;
    margin-bottom: 28px;
}

.hero-buttons {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.btn-orange {
    background: var(--orange);
    color: white;
    padding: 15px 23px;
    border-radius: 11px;
    font-weight: 800;
    display: inline-block;
    transition: .3s;
}

.btn-orange:hover {
    background: #f97316;
    transform: translateY(-3px);
}

.btn-outline {
    border: 1px solid rgba(255,255,255,.5);
    color: white;
    padding: 15px 23px;
    border-radius: 11px;
    font-weight: 700;
}

.hero-image {
    width: 37%;
    max-width: 350px;
    height: 260px;
    object-fit: cover;
    border-radius: 25px;
    transform: rotate(3deg);
    box-shadow: 0 20px 45px rgba(0,0,0,.25);
}

/* BENEFITS */
.benefits {
    width: 86%;
    margin: 0 auto 45px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}

.benefit {
    background: white;
    padding: 23px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 5px 20px rgba(16,28,59,.04);
}

.benefit-icon {
    background: #eaf1ff;
    width: 48px;
    height: 48px;
    border-radius: 13px;
    display: grid;
    place-items: center;
    font-size: 23px;
    flex-shrink: 0;
}

.benefit h3 {
    font-size: 14px;
    margin-bottom: 5px;
}

.benefit p {
    color: #8992a6;
    font-size: 12px;
}

/* GENERAL SECTION */
.section {
    width: 86%;
    margin: 0 auto 55px;
}

.section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 23px;
}

.section-heading h2 {
    font-size: 25px;
    font-weight: 900;
}

.section-heading p {
    color: #8992a6;
    font-size: 13px;
    margin-top: 7px;
}

.see-all {
    color: var(--blue);
    font-weight: 700;
    font-size: 13px;
}

/* CATEGORIES */
.categories {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 16px;
}

.category {
    background: white;
    padding: 25px 10px;
    text-align: center;
    border-radius: 17px;
    transition: .3s;
    border: 1px solid #edf0f6;
}

.category:hover {
    transform: translateY(-5px);
    border-color: #93b7ff;
    box-shadow: 0 10px 25px rgba(37,99,235,.09);
}

.category-icon {
    font-size: 34px;
    margin-bottom: 12px;
}

.category h3 {
    font-size: 13px;
}

/* PRODUCTS */
.products {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.product {
    background: white;
    border-radius: 17px;
    overflow: hidden;
    border: 1px solid #edf0f6;
    transition: .3s;
}

.product:hover {
    transform: translateY(-6px);
    box-shadow: 0 15px 35px rgba(16,28,59,.09);
}

.product img {
    width: 100%;
    height: 190px;
    object-fit: cover;
    display: block;
}

.product-info {
    padding: 17px;
}

.product-tag {
    color: var(--blue);
    background: #edf4ff;
    padding: 6px 9px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 800;
}

.product h3 {
    font-size: 14px;
    margin: 13px 0 8px;
}

.product-price {
    font-size: 18px;
    font-weight: 900;
    color: var(--navy);
}

.product-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 16px;
}

.product-bottom span {
    color: #929bad;
    font-size: 11px;
}

.btn-detail {
    background: var(--navy);
    color: white;
    padding: 9px 13px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
}

/* CTA */
.cta {
    width: 86%;
    margin: 0 auto 55px;
    background: linear-gradient(110deg, #172b55, #2563eb);
    border-radius: 22px;
    padding: 38px;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

.cta h2 {
    font-size: 25px;
    margin-bottom: 10px;
}

.cta p {
    color: #dbeafe;
    font-size: 14px;
    line-height: 1.7;
}

/* FOOTER */
footer {
    background: #101c3b;
    color: white;
    padding: 35px 7%;
    text-align: center;
}

footer p {
    color: #aab8d4;
    font-size: 13px;
    margin-top: 10px;
}

/* RESPONSIVE */
@media(max-width: 900px) {
    .navbar {
        flex-wrap: wrap;
    }

    .nav-search {
        order: 3;
        max-width: 100%;
        flex-basis: 100%;
    }

    .hero {
        padding: 35px;
    }

    .categories {
        grid-template-columns: repeat(3, 1fr);
    }

    .products {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 600px) {
    .navbar {
        padding: 16px 5%;
    }

    .nav-links {
        gap: 12px;
        font-size: 12px;
    }

    .hero {
        width: 92%;
        padding: 28px 22px;
        margin: 22px auto;
    }

    .hero-image {
        display: none;
    }

    .hero h1 {
        font-size: 34px;
    }

    .benefits {
        width: 92%;
        grid-template-columns: 1fr;
    }

    .section {
        width: 92%;
    }

    .section-heading h2 {
        font-size: 20px;
    }

    .categories {
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }

    .category {
        padding: 18px 5px;
    }

    .products {
        gap: 12px;
    }

    .product img {
        height: 140px;
    }

    .product-info {
        padding: 12px;
    }

    .product h3 {
        font-size: 12px;
    }

    .product-price {
        font-size: 15px;
    }

    .cta {
        width: 92%;
        padding: 25px;
        flex-direction: column;
        align-items: flex-start;
    }
}

/* NAVIGASI BAWAH KHUSUS HP */
.mobile-bottom-nav {
    display: none;
}

@media (max-width: 768px) {
    body {
        padding-bottom: 95px;
    }

    .nav-links {
        display: none !important;
    }

    .mobile-bottom-nav {
        position: fixed;
        display: flex;
        justify-content: space-around;
        align-items: center;
        left: 0;
        bottom: 0;
        width: 100%;
        height: 72px;
        padding: 8px 5px;
        padding-bottom: calc(8px + env(safe-area-inset-bottom));
        background: #ffffff;
        border-top: 1px solid #e5e7eb;
        box-shadow: 0 -5px 20px rgba(16, 28, 59, .13);
        z-index: 99999;
    }

    .mobile-bottom-nav a {
        width: 25%;
        height: 52px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748b;
        border-radius: 14px;
        text-decoration: none;
        transition: .2s;
    }

    .mobile-bottom-nav a.active {
        color: #2563eb;
        background: #eaf1ff;
        transform: translateY(-3px);
    }

    .mobile-bottom-nav svg {
        width: 27px;
        height: 27px;
        stroke: currentColor;
        stroke-width: 2;
        fill: none;
        stroke-linecap: round;
        stroke-linejoin: round;
    }
}

</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="index.php" class="logo">IAKN<span>Market.</span></a>

    <div class="nav-search">
        <input type="text" placeholder="Cari produk yang kamu butuhkan...">
    </div>

    <div class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="produk/tambah.php">Jual Produk</a>
        <a href="keranjang.php">🛒 Keranjang</a>
        <a href="login.php" class="btn-login">Masuk</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-label">✦ MARKETPLACE EKSKLUSIF KAMPUS</div>

        <h1>Belanja & Jualan Jadi Lebih <span>Mudah!</span></h1>

        <p>
            Temukan berbagai kebutuhan mahasiswa dalam satu tempat.
            Belanja praktis, jual produk sendiri, dan dukung
            ekonomi kreatif keluarga besar IAKN Tarutung.
        </p>

        <div class="hero-buttons">
            <a href="produk/tambah.php" class="btn-orange">Mulai Berjualan →</a>
            <a href="produk/tambah.php" class="btn-outline">Mulai Berjualan</a>
        </div>
    </div>

    <img class="hero-image"
         src="https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=800"
         alt="Belanja online">
</section>

<!-- BENEFITS -->
<section class="benefits">
    <div class="benefit">
        <div class="benefit-icon">🛍️</div>
        <div>
            <h3>Belanja Praktis</h3>
            <p>Cari kebutuhan kampus dengan mudah</p>
        </div>
    </div>

    <div class="benefit">
        <div class="benefit-icon">🏪</div>
        <div>
            <h3>Bebas Berjualan</h3>
            <p>Pasarkan produk milikmu sendiri</p>
        </div>
    </div>

    <div class="benefit">
        <div class="benefit-icon">🤝</div>
        <div>
            <h3>Komunitas Kampus</h3>
            <p>Terhubung dengan warga IAKN</p>
        </div>
    </div>
</section>

<!-- CATEGORIES -->
<section class="section">
    <div class="section-heading">
        <div>
            <h2>Jelajahi Kategori</h2>
            <p>Temukan produk sesuai kebutuhanmu</p>
        </div>
        <a href="#produk" class="see-all">Lihat produk →</a>
    </div>

    <div class="categories">
        <a href="#produk" class="category">
            <div class="category-icon">👕</div>
            <h3>Fashion</h3>
        </a>

        <a href="#produk" class="category">
            <div class="category-icon">📚</div>
            <h3>Buku</h3>
        </a>

        <a href="#produk" class="category">
            <div class="category-icon">💻</div>
            <h3>Elektronik</h3>
        </a>

        <a href="#produk" class="category">
            <div class="category-icon">🍔</div>
            <h3>Makanan</h3>
        </a>

        <a href="#produk" class="category">
            <div class="category-icon">🎒</div>
            <h3>Aksesoris</h3>
        </a>

        <a href="#produk" class="category">
            <div class="category-icon">✨</div>
            <h3>Lainnya</h3>
        </a>
    </div>
</section>

<!-- PRODUCTS -->
<section class="section" id="produk">
    <div class="section-heading">
        <div>
            <h2>Produk Pilihan</h2>
            <p>Beberapa contoh produk di IAKN Market</p>
        </div>
        <a href="daftar.php" class="see-all">Jual produk →</a>
    </div>

    <div class="products">

        <div class="product">
            <img src="https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=600"
                 alt="Kaos">
            <div class="product-info">
                <span class="product-tag">FASHION</span>
                <h3>Kaos Casual</h3>
                <div class="product-price">Rp75.000</div>
                <div class="product-bottom">
                    <span>Produk contoh</span>
                    <a href="login.php" class="btn-detail">Detail</a>
                </div>
            </div>
        </div>

        <div class="product">
            <img src="https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600"
                 alt="Buku">
            <div class="product-info">
                <span class="product-tag">BUKU</span>
                <h3>Buku Bacaan</h3>
                <div class="product-price">Rp45.000</div>
                <div class="product-bottom">
                    <span>Produk contoh</span>
                    <a href="login.php" class="btn-detail">Detail</a>
                </div>
            </div>
        </div>

        <div class="product">
            <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600"
                 alt="Headphone">
            <div class="product-info">
                <span class="product-tag">ELEKTRONIK</span>
                <h3>Headphone</h3>
                <div class="product-price">Rp120.000</div>
                <div class="product-bottom">
                    <span>Produk contoh</span>
                    <a href="login.php" class="btn-detail">Detail</a>
                </div>
            </div>
        </div>

        <div class="product">
            <img src="https://images.unsplash.com/photo-1551024506-0bccd828d307?w=600"
                 alt="Makanan">
            <div class="product-info">
                <span class="product-tag">MAKANAN</span>
                <h3>Camilan Manis</h3>
                <div class="product-price">Rp15.000</div>
                <div class="product-bottom">
                    <span>Produk contoh</span>
                    <a href="login.php" class="btn-detail">Detail</a>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- SELLER CTA -->
<section class="cta">
    <div>
        <h2>Punya Produk untuk Dijual?</h2>
        <p>Gabung bersama IAKN Market dan mulai tawarkan produkmu<br>
           kepada komunitas kampus.</p>
    </div>

    <a href="daftar.php" class="btn-orange">Mulai Berjualan →</a>
</section>

<!-- FOOTER -->
<footer>
    <div class="logo">IAKN<span>Market.</span></div>
    <p>Marketplace Mahasiswa, Dosen, dan Staf IAKN Tarutung.</p>
    <p>© 2026 IAKN Market. All Rights Reserved.</p>
</footer>

</body>
</html>
