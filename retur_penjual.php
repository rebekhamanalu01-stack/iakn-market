
<?php
session_start();
require_once __DIR__ . "/config/database.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];

if (($_SESSION["role"] ?? "") !== "penjual") {
    header("Location: dashboard.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function rupiah($value) {
    return "Rp " . number_format((float)$value, 0, ",", ".");
}

$pesan = "";
$jenisPesan = "success";

// Token keamanan
if (empty($_SESSION["csrf_kelola_retur"])) {
    $_SESSION["csrf_kelola_retur"] = bin2hex(random_bytes(32));
}

// PROSES PERSETUJUAN / PENOLAKAN
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_kelola_retur"], $token)) {
        die("Permintaan tidak valid.");
    }

    $idReturn = (int)($_POST["id_return"] ?? 0);
    $aksi = $_POST["aksi"] ?? "";

    if ($idReturn <= 0) {
        $pesan = "Pengajuan retur tidak valid.";
        $jenisPesan = "error";
    } else {

        try {

            $conn->begin_transaction();

            $stmt = $conn->prepare("
                SELECT id_return, status
                FROM return_requests
                WHERE id_return = ?
                  AND id_penjual = ?
                FOR UPDATE
            ");

            $stmt->bind_param("ii", $idReturn, $idUser);
            $stmt->execute();

            $retur = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$retur) {
                throw new Exception("Pengajuan retur tidak ditemukan.");
            }

            if (!in_array($retur["status"], ["diajukan", "ditinjau"], true)) {
                throw new Exception("Pengajuan ini sudah diproses.");
            }

            if ($aksi === "setujui") {

                $solusi = $_POST["solusi_disepakati"] ?? "";
                $catatan = trim($_POST["catatan_penjual"] ?? "");

                $solusiValid = [
                    "pengembalian_dana",
                    "tukar_barang",
                    "refund_sebagian",
                    "tukar_produk_lain"
                ];

                if (!in_array($solusi, $solusiValid, true)) {
                    throw new Exception("Solusi retur tidak valid.");
                }

                $update = $conn->prepare("
                    UPDATE return_requests
                    SET status = 'disetujui',
                        solusi_disepakati = ?,
                        catatan_penjual = ?,
                        updated_at = NOW()
                    WHERE id_return = ?
                      AND id_penjual = ?
                ");

                $update->bind_param(
                    "ssii",
                    $solusi,
                    $catatan,
                    $idReturn,
                    $idUser
                );

                $update->execute();
                $update->close();

                $pesan = "Pengajuan retur berhasil disetujui.";

            } elseif ($aksi === "tolak") {

                $alasanTolak = trim($_POST["alasan_penolakan"] ?? "");

                if (strlen($alasanTolak) < 5) {
                    throw new Exception("Alasan penolakan minimal 5 karakter.");
                }

                $update = $conn->prepare("
                    UPDATE return_requests
                    SET status = 'ditolak',
                        alasan_penolakan = ?,
                        updated_at = NOW()
                    WHERE id_return = ?
                      AND id_penjual = ?
                ");

                $update->bind_param(
                    "sii",
                    $alasanTolak,
                    $idReturn,
                    $idUser
                );

                $update->execute();
                $update->close();

                $pesan = "Pengajuan retur berhasil ditolak.";

            } else {
                throw new Exception("Aksi tidak dikenali.");
            }

            $conn->commit();

        } catch (Throwable $e) {

            $conn->rollback();

            $pesan = $e->getMessage();
            $jenisPesan = "error";
        }
    }
}

// AMBIL DAFTAR PENGAJUAN RETUR
$stmt = $conn->prepare("
    SELECT
        rr.*,
        o.kode_pesanan,
        o.created_at AS tanggal_pesanan,
        u.nama AS nama_pembeli
    FROM return_requests rr
    JOIN orders o ON rr.id_order = o.id_order
    JOIN users u ON rr.id_pembeli = u.id_user
    WHERE rr.id_penjual = ?
    ORDER BY rr.created_at DESC
");

$stmt->bind_param("i", $idUser);
$stmt->execute();

$result = $stmt->get_result();

$daftarRetur = [];

while ($row = $result->fetch_assoc()) {
    $daftarRetur[] = $row;
}

$stmt->close();

$totalRetur = count($daftarRetur);

function labelStatus($status) {
    $labels = [
        "diajukan" => "Menunggu Pemeriksaan",
        "ditinjau" => "Sedang Ditinjau",
        "disetujui" => "Disetujui",
        "ditolak" => "Ditolak",
        "menunggu_pengembalian" => "Menunggu Pengembalian",
        "selesai" => "Selesai",
        "mediasi_admin" => "Mediasi Admin"
    ];

    return $labels[$status] ?? ucfirst($status);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Pusat Retur Penjual | IAKN Market</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f2f5fb;
    color: #17233d;
    padding-bottom: 35px;
}

.container {
    max-width: 1100px;
    margin: auto;
    padding: 25px;
}

.header {
    background: linear-gradient(120deg, #14264d, #2862d9);
    color: white;
    padding: 28px;
    border-radius: 15px;
    margin-bottom: 23px;
}

.header h1 {
    font-size: 26px;
    margin-bottom: 9px;
}

.header p {
    color: #dce7ff;
    font-size: 13px;
    line-height: 1.6;
}

.summary {
    background: white;
    border: 1px solid #e4eaf4;
    border-radius: 13px;
    padding: 20px;
    margin-bottom: 23px;
}

.summary-label {
    font-size: 13px;
    color: #8993a5;
    margin-bottom: 8px;
}

.summary-number {
    font-size: 27px;
    font-weight: bold;
    color: #2563eb;
}

.retur-card {
    background: white;
    border: 1px solid #e4eaf4;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 18px;
}

.retur-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.kode {
    font-weight: bold;
    font-size: 15px;
}

.tanggal {
    color: #8993a5;
    font-size: 12px;
    margin-top: 7px;
}

.status {
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.diajukan, .ditinjau {
    background: #fff3dc;
    color: #a96a0c;
}

.disetujui, .selesai {
    background: #e4f8ed;
    color: #16834b;
}

.ditolak {
    background: #ffe8e8;
    color: #c03939;
}

.menunggu_pengembalian, .mediasi_admin {
    background: #e7efff;
    color: #2856a5;
}

.info {
    background: #f7f9fd;
    padding: 17px;
    border-radius: 10px;
    margin-bottom: 17px;
}

.info p {
    font-size: 13px;
    line-height: 1.8;
}

.info strong {
    color: #17233d;
}

.keterangan {
    padding: 15px 0;
    border-top: 1px solid #edf0f5;
    border-bottom: 1px solid #edf0f5;
    margin-bottom: 17px;
}

.keterangan h3 {
    font-size: 14px;
    margin-bottom: 9px;
}

.keterangan p {
    font-size: 13px;
    line-height: 1.7;
    color: #667085;
    overflow-wrap: anywhere;
}

.foto {
    margin-bottom: 18px;
}

.foto img {
    width: 100%;
    max-width: 260px;
    max-height: 220px;
    object-fit: contain;
    border: 1px solid #e4eaf4;
    border-radius: 9px;
    margin-top: 10px;
}

.form-box {
    background: #f7f9fd;
    border-radius: 11px;
    padding: 17px;
    margin-top: 18px;
}

.form-box h3 {
    font-size: 15px;
    margin-bottom: 15px;
}

.form-group {
    margin-bottom: 13px;
}

label {
    display: block;
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 7px;
}

select, textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #dce3ef;
    border-radius: 8px;
    font-family: Arial, sans-serif;
    font-size: 13px;
    background: white;
}

textarea {
    min-height: 75px;
    resize: vertical;
}

.button {
    border: none;
    padding: 11px 17px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
    color: white;
}

.approve {
    background: #16834b;
}

.reject {
    background: #dc4545;
}

.success-message {
    background: #e4f8ed;
    color: #16834b;
    padding: 13px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 13px;
}

.error-message {
    background: #ffe8e8;
    color: #b42318;
    padding: 13px;
    border-radius: 9px;
    margin-bottom: 18px;
    font-size: 13px;
}

.empty {
    background: white;
    border: 1px solid #e4eaf4;
    border-radius: 13px;
    padding: 55px 20px;
    text-align: center;
}

.empty h3 {
    margin-bottom: 10px;
}

.empty p {
    font-size: 13px;
    color: #8993a5;
}

.back {
    display: inline-block;
    margin-bottom: 17px;
    color: #2563eb;
    font-weight: bold;
    text-decoration: none;
    font-size: 13px;
}

@media(max-width: 650px) {
    .container {
        padding: 15px;
    }

    .retur-card {
        padding: 16px;
    }

    .button {
        width: 100%;
        margin-top: 7px;
    }
}
</style>
</head>

<body>

<div class="container">

    <a href="pesanan_penjual.php" class="back">
        ← Kembali ke Pesanan Penjual
    </a>

    <header class="header">
        <h1>Pusat Retur</h1>
        <p>
            Kelola pengajuan retur dari pembeli IAKN Market.
            Periksa alasan, bukti, dan tentukan solusi terbaik.
        </p>
    </header>

    <section class="summary">
        <div class="summary-label">Total Pengajuan Retur</div>
        <div class="summary-number"><?= $totalRetur ?></div>
    </section>

    <?php if ($pesan !== ""): ?>
        <div class="<?= $jenisPesan === "success" ? "success-message" : "error-message" ?>">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <h2 style="font-size:20px; margin-bottom:17px;">
        Daftar Pengajuan Pembeli
    </h2>

    <?php if ($totalRetur > 0): ?>

        <?php foreach ($daftarRetur as $retur): ?>

            <?php
            $statusClass = preg_replace(
                '/[^a-z_]/',
                '',
                $retur["status"]
            );

            $stmtItem = $conn->prepare("
                SELECT
                    ri.jumlah,
                    oi.nama_produk,
                    oi.harga
                FROM return_items ri
                JOIN order_items oi
                  ON ri.id_order_item = oi.id_order_item
                WHERE ri.id_return = ?
            ");

            $stmtItem->bind_param("i", $retur["id_return"]);
            $stmtItem->execute();

            $items = $stmtItem->get_result();
            ?>

            <article class="retur-card">

                <div class="retur-header">
                    <div>
                        <div class="kode">
                            <?= e($retur["kode_pesanan"]) ?>
                        </div>

                        <div class="tanggal">
                            Diajukan:
                            <?= date("d-m-Y H:i", strtotime($retur["created_at"])) ?>
                        </div>
                    </div>

                    <span class="status <?= e($statusClass) ?>">
                        <?= e(labelStatus($retur["status"])) ?>
                    </span>
                </div>

                <div class="info">
                    <p>
                        <strong>Pembeli:</strong>
                        <?= e($retur["nama_pembeli"]) ?>
                    </p>

                    <p>
                        <strong>Alasan:</strong>
                        <?= e(str_replace("_", " ", ucfirst($retur["alasan"]))) ?>
                    </p>

                    <p>
                        <strong>Solusi yang diminta:</strong>
                        <?= e($retur["solusi_diajukan"] ?? "-") ?>
                    </p>
                </div>

                <div class="keterangan">
                    <h3>Barang yang Diretur</h3>

                    <?php while ($item = $items->fetch_assoc()): ?>
                        <p>
                            <?= e($item["nama_produk"]) ?>
                            — <?= (int)$item["jumlah"] ?> unit
                            — <?= rupiah($item["harga"]) ?> per unit
                        </p>
                    <?php endwhile; ?>

                    <h3 style="margin-top:15px;">Keterangan Pembeli</h3>

                    <p><?= nl2br(e($retur["keterangan"])) ?></p>
                </div>

                <?php
                $foto = basename($retur["foto_bukti"] ?? "");
                $fotoPath = __DIR__ . "/uploads/retur/" . $foto;
                ?>

                <?php if ($foto !== "" && is_file($fotoPath)): ?>
                    <div class="foto">
                        <strong style="font-size:13px;">Foto Bukti Pembeli</strong>
                        <br>
                        <a href="uploads/retur/<?= rawurlencode($foto) ?>" target="_blank">
                            <img
                                src="uploads/retur/<?= rawurlencode($foto) ?>"
                                alt="Foto bukti retur"
                            >
                        </a>
                    </div>
                <?php endif; ?>

                <?php if ($retur["status"] === "diajukan" || $retur["status"] === "ditinjau"): ?>

                    <div class="form-box">
                        <h3>Setujui Pengajuan Retur</h3>

                        <form method="POST">
                            <input type="hidden" name="csrf_token"
                                value="<?= e($_SESSION["csrf_kelola_retur"]) ?>">

                            <input type="hidden" name="id_return"
                                value="<?= (int)$retur["id_return"] ?>">

                            <input type="hidden" name="aksi" value="setujui">

                            <div class="form-group">
                                <label>Solusi yang Disepakati</label>

                                <select name="solusi_disepakati" required>
                                    <option value="">-- Pilih Solusi --</option>
                                    <option value="pengembalian_dana">Pengembalian dana</option>
                                    <option value="tukar_barang">Tukar barang yang sama</option>
                                    <option value="refund_sebagian">Pengembalian dana sebagian</option>
                                    <option value="tukar_produk_lain">Tukar produk lain</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Catatan Penjual</label>

                                <textarea
                                    name="catatan_penjual"
                                    placeholder="Tuliskan petunjuk atau kesepakatan retur..."
                                ></textarea>
                            </div>

                            <button type="submit" class="button approve">
                                Setujui Retur
                            </button>
                        </form>
                    </div>

                    <div class="form-box">
                        <h3>Tolak Pengajuan Retur</h3>

                        <form method="POST">
                            <input type="hidden" name="csrf_token"
                                value="<?= e($_SESSION["csrf_kelola_retur"]) ?>">

                            <input type="hidden" name="id_return"
                                value="<?= (int)$retur["id_return"] ?>">

                            <input type="hidden" name="aksi" value="tolak">

                            <div class="form-group">
                                <label>Alasan Penolakan</label>

                                <textarea
                                    name="alasan_penolakan"
                                    minlength="5"
                                    required
                                    placeholder="Jelaskan alasan penolakan..."
                                ></textarea>
                            </div>

                            <button type="submit" class="button reject">
                                Tolak Retur
                            </button>
                        </form>
                    </div>

                <?php else: ?>

                    <div class="info" style="margin-top:18px;">
                        <?php if ($retur["status"] === "disetujui"): ?>

                            <p>
                                <strong>Solusi disepakati:</strong>
                                <?= e($retur["solusi_disepakati"] ?? "-") ?>
                            </p>

                            <p>
                                <strong>Catatan penjual:</strong>
                                <?= nl2br(e($retur["catatan_penjual"] ?? "-")) ?>
                            </p>

                        <?php elseif ($retur["status"] === "ditolak"): ?>

                            <p>
                                <strong>Alasan penolakan:</strong>
                                <?= nl2br(e($retur["alasan_penolakan"] ?? "-")) ?>
                            </p>

                        <?php endif; ?>
                    </div>

                <?php endif; ?>

            </article>

            <?php $stmtItem->close(); ?>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty">
            <h3>Belum Ada Pengajuan Retur</h3>
            <p>
                Pengajuan retur dari pembeli akan muncul di halaman ini.
            </p>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
