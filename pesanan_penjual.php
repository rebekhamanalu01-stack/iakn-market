
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];
$nama = $_SESSION["nama"] ?? "Penjual";

if (strtolower($_SESSION["role"] ?? "") !== "penjual") {
    header("Location: dashboard.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$stmt = $conn->prepare("
    SELECT
        o.id_order,
        o.kode_pesanan,
        o.total_harga,
        o.metode_pembayaran,
        o.status,
        o.alamat_penyerahan,
        o.catatan,
        o.created_at,
        u.nama AS nama_pembeli
    FROM orders o
    JOIN users u ON o.id_pembeli = u.id_user
    WHERE o.id_penjual = ?
    ORDER BY o.created_at DESC
");

$stmt->bind_param("i", $idUser);
$stmt->execute();
$pesanan = $stmt->get_result();

$pilihanStatus = [
    "menunggu" => [
        "dikonfirmasi" => "Terima Pesanan",
        "dibatalkan" => "Batalkan Pesanan"
    ],
    "dikonfirmasi" => [
        "diproses" => "Mulai Proses"
    ],
    "diproses" => [
        "selesai" => "Selesaikan Pesanan"
    ]
];

function statusLabel($status) {
    $labels = [
        "menunggu" => "Menunggu Konfirmasi",
        "dikonfirmasi" => "Dikonfirmasi",
        "diproses" => "Sedang Diproses",
        "selesai" => "Selesai",
        "dibatalkan" => "Dibatalkan"
    ];

    return $labels[$status] ?? ucfirst($status);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pesanan Masuk | IAKN Market</title>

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

.container {
    width: 100%;
    max-width: 1150px;
    margin: auto;
    padding: 30px 22px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
}

.header h1 {
    font-size: 27px;
    color: #172b50;
}

.header p {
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

.panel {
    background: white;
    padding: 25px;
    border-radius: 16px;
    border: 1px solid #e8edf5;
}

.panel h2 {
    font-size: 20px;
    margin-bottom: 8px;
}

.panel-description {
    color: #8993a5;
    margin-bottom: 25px;
}

.order {
    border: 1px solid #e8edf5;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 18px;
    background: white;
}

.order-top {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}

.order-code {
    font-weight: bold;
    font-size: 16px;
}

.order-date {
    color: #8993a5;
    font-size: 13px;
    margin-top: 7px;
}

.status {
    background: #fff3dc;
    color: #a96a0c;
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    height: fit-content;
}

.details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    background: #f8f9fc;
    padding: 17px;
    border-radius: 12px;
}

.detail-label {
    color: #8993a5;
    font-size: 12px;
    margin-bottom: 7px;
}

.detail-value {
    font-weight: bold;
    overflow-wrap: anywhere;
    line-height: 1.5;
}

.total {
    margin-top: 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.total strong {
    color: #e88724;
    font-size: 20px;
}

.actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 18px;
}

.detail-button {
    display: inline-block;
    padding: 12px 18px;
    background: #172b50;
    color: white;
    text-decoration: none;
    border-radius: 9px;
    font-weight: bold;
}

.detail-button:hover {
    background: #29477d;
}

.order-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.order-form select {
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 9px;
    background: white;
}

.order-form button {
    background: #ff9635;
    color: #17233d;
    border: 0;
    padding: 12px 18px;
    border-radius: 9px;
    font-weight: bold;
    cursor: pointer;
}

.order-form button:hover {
    background: #ed8425;
}

.empty {
    text-align: center;
    padding: 55px 15px;
    color: #8993a5;
}

.empty span {
    display: block;
    font-size: 45px;
    margin-bottom: 15px;
}

@media(max-width: 650px) {
    .container {
        padding: 20px 14px;
    }

    .header {
        align-items: flex-start;
        flex-direction: column;
    }

    .header h1 {
        font-size: 23px;
    }

    .panel {
        padding: 17px;
    }

    .details {
        grid-template-columns: 1fr;
    }

    .order {
        padding: 16px;
    }

    .actions {
        flex-direction: column;
        align-items: stretch;
    }

    .detail-button,
    .order-form button {
        text-align: center;
        width: 100%;
    }

    .order-form {
        flex-direction: column;
    }

    .order-form select {
        width: 100%;
    }
    html {
    scroll-behavior: smooth;
}

.order {
    scroll-margin-top: 25px;
}
}
</style>
</head>

<body>

<main class="container">

    <header class="header">
        <div>
            <h1>Pesanan Masuk</h1>
            <p>Kelola pesanan yang diterima dari pembeli.</p>
        </div>

        <div class="profile">
            👤 <?= htmlspecialchars($nama) ?>
        </div>
    </header>

    <section class="panel">

        <h2>Daftar Pesanan</h2>
        <p class="panel-description">
            Semua pesanan untuk produk tokomu.
        </p>

        <?php if ($pesanan->num_rows > 0): ?>

            <?php while ($row = $pesanan->fetch_assoc()): ?>

                <article class="order" id="pesanan-<?= (int)$row["id_order"] ?>">

                    <div class="order-top">
                        <div>
                            <div class="order-code">
                                <?= htmlspecialchars($row["kode_pesanan"]) ?>
                            </div>

                            <div class="order-date">
                                <?= date("d-m-Y H:i", strtotime($row["created_at"])) ?>
                            </div>
                        </div>

                        <div class="status">
                            <?= htmlspecialchars(statusLabel($row["status"])) ?>
                        </div>
                    </div>

                    <div class="details">

                        <div>
                            <div class="detail-label">Nama Pembeli</div>
                            <div class="detail-value">
                                <?= htmlspecialchars($row["nama_pembeli"]) ?>
                            </div>
                        </div>

                        <div>
                            <div class="detail-label">Metode Pembayaran</div>
                            <div class="detail-value">
                                <?= htmlspecialchars(strtoupper($row["metode_pembayaran"])) ?>
                            </div>
                        </div>

                        <div>
                            <div class="detail-label">Alamat Penyerahan</div>
                            <div class="detail-value">
                                <?= nl2br(htmlspecialchars($row["alamat_penyerahan"] ?? "-")) ?>
                            </div>
                        </div>

                        <div>
                            <div class="detail-label">Catatan Pembeli</div>
                            <div class="detail-value">
                                <?= htmlspecialchars($row["catatan"] ?: "-") ?>
                            </div>
                        </div>

                    </div>

                    <div class="total">
                        <span>Total Pesanan</span>
                        <strong>
                            Rp <?= number_format((float)$row["total_harga"], 0, ",", ".") ?>
                        </strong>
                    </div>

                    <div class="actions">

                        <a class="detail-button"
                           href="detail_pesanan_penjual.php?id=<?= (int)$row["id_order"] ?>">
                            Lihat Detail Pesanan →
                        </a>

                        <?php $opsi = $pilihanStatus[$row["status"]] ?? []; ?>

                        <?php if (!empty($opsi)): ?>

                            <form class="order-form"
                                  action="proses_pesanan.php"
                                  method="POST">

                                <input type="hidden"
                                       name="id_order"
                                       value="<?= (int)$row["id_order"] ?>">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                                <select name="status" required>
                                    <?php foreach ($opsi as $nilai => $label): ?>
                                        <option value="<?= htmlspecialchars($nilai) ?>">
                                            <?= htmlspecialchars($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="submit">
                                    Perbarui Pesanan
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                <span>🛍️</span>
                <h3>Belum Ada Pesanan</h3>
                <p>Pesanan pembeli akan muncul di sini.</p>
            </div>

        <?php endif; ?>

    </section>

</main>

<?php include __DIR__ . "/bottom-nav.php"; ?>

</body>
</html>