
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];

if (($_SESSION["role"] ?? "") !== "penjual") {
    header("Location: dashboard.php");
    exit;
}

$idOrder = (int) ($_GET["id"] ?? 0);

$stmt = $conn->prepare("
    SELECT o.*, u.nama AS nama_pembeli
    FROM orders o
    JOIN users u ON o.id_pembeli = u.id_user
    WHERE o.id_order = ? AND o.id_penjual = ?
    LIMIT 1
");

$stmt->bind_param("ii", $idOrder, $idUser);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    http_response_code(404);
    exit("Pesanan tidak ditemukan.");
}

$stmtItem = $conn->prepare("
    SELECT nama_produk, harga, jumlah, subtotal
    FROM order_items
    WHERE id_order = ?
");

$stmtItem->bind_param("i", $idOrder);
$stmtItem->execute();
$items = $stmtItem->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Pesanan | IAKN Market</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6fb;
    color: #17233d;
    padding: 30px;
}

.container {
    max-width: 1000px;
    margin: auto;
}

.back {
    display: inline-block;
    color: #29477d;
    text-decoration: none;
    margin-bottom: 22px;
    font-weight: bold;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    font-size: 28px;
    margin-bottom: 8px;
}

.header p {
    color: #8993a5;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    margin-bottom: 20px;
    box-shadow: 0 5px 20px rgba(20,35,65,.04);
}

.card h2 {
    font-size: 19px;
    margin-bottom: 20px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}

.label {
    color: #8993a5;
    font-size: 13px;
    margin-bottom: 7px;
}

.value {
    font-weight: bold;
    overflow-wrap: anywhere;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    text-align: left;
    padding: 15px 10px;
    border-bottom: 1px solid #edf0f5;
}

th {
    color: #8993a5;
    font-size: 13px;
}

.total {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-top: 22px;
    font-size: 17px;
    font-weight: bold;
}

.total strong {
    color: #e88724;
    font-size: 23px;
}

@media(max-width: 650px) {
    body {
        padding: 15px;
    }

    .info-grid {
        grid-template-columns: 1fr;
    }

    .table-wrap {
        overflow-x: auto;
    }

    table {
        min-width: 550px;
    }
}
</style>
</head>

<body>

<div class="container">

    <a href="pesanan_penjual.php" class="back">
        ← Kembali ke Pesanan
    </a>

    <div class="header">
        <h1>Detail Pesanan</h1>
        <p>Informasi lengkap pesanan pembeli.</p>
    </div>

    <section class="card">
        <h2>Informasi Pesanan</h2>

        <div class="info-grid">

            <div>
                <div class="label">Kode Pesanan</div>
                <div class="value">
                    <?= htmlspecialchars($pesanan["kode_pesanan"]) ?>
                </div>
            </div>

            <div>
                <div class="label">Nama Pembeli</div>
                <div class="value">
                    <?= htmlspecialchars($pesanan["nama_pembeli"]) ?>
                </div>
            </div>

            <div>
                <div class="label">Tanggal Pesanan</div>
                <div class="value">
                    <?= date("d-m-Y H:i", strtotime($pesanan["created_at"])) ?>
                </div>
            </div>

            <div>
                <div class="label">Status</div>
                <div class="value">
                    <?= htmlspecialchars(ucfirst($pesanan["status"])) ?>
                </div>
            </div>

            <div>
                <div class="label">Metode Pembayaran</div>
                <div class="value">
                    <?= htmlspecialchars(strtoupper($pesanan["metode_pembayaran"])) ?>
                </div>
            </div>

            <div>
                <div class="label">Alamat Penyerahan</div>
                <div class="value">
                    <?= nl2br(htmlspecialchars($pesanan["alamat_penyerahan"])) ?>
                </div>
            </div>

        </div>

        <div style="margin-top:20px">
            <div class="label">Catatan Pembeli</div>
            <div class="value">
                <?= htmlspecialchars($pesanan["catatan"] ?: "-") ?>
            </div>
        </div>
    </section>

    <section class="card">
        <h2>Barang yang Dipesan</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Harga Satuan</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $total = 0; ?>

                    <?php while ($item = $items->fetch_assoc()): ?>
                        <?php $total += (float)$item["subtotal"]; ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($item["nama_produk"]) ?>
                            </td>

                            <td>
                                Rp <?= number_format((float)$item["harga"], 0, ",", ".") ?>
                            </td>

                            <td>
                                <?= (int)$item["jumlah"] ?>
                            </td>

                            <td>
                                Rp <?= number_format((float)$item["subtotal"], 0, ",", ".") ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="total">
            <span>Total Pesanan</span>
            <strong>
                Rp <?= number_format((float)$pesanan["total_harga"], 0, ",", ".") ?>
            </strong>
        </div>

    </section>

</div>

</body>
</html>
