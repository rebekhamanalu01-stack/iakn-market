
<?php
session_start();
require_once __DIR__ . "/config/database.php";

date_default_timezone_set("Asia/Jakarta");

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];

if (in_array($_SESSION["role"] ?? "", ["penjual", "admin"], true)) {
    header("Location: dashboard.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function rupiah($value) {
    return "Rp " . number_format((float)$value, 0, ",", ".");
}

// Batas retur adalah 2 jam sejak pembeli mengonfirmasi penerimaan.
function batasRetur($waktuPenyerahan) {
    $tanggal = new DateTime($waktuPenyerahan);
    $tanggal->modify("+2 hours");
    return $tanggal;
}

// Aturan alasan retur berdasarkan kebijakan produk.
function alasanDiizinkan($kebijakan, $berubahPikiran, $alasan) {
    if ($kebijakan === "makanan_minuman") {
        return $alasan === "salah_kirim";
    }

    if ($kebijakan === "preloved") {
        return $alasan === "cacat_tersembunyi";
    }

    $alasanUmum = [
        "tidak_sesuai",
        "rusak",
        "salah_kirim"
    ];

    if (
        $alasan === "berubah_pikiran" &&
        (int)$berubahPikiran === 1
    ) {
        return true;
    }

    return in_array($alasan, $alasanUmum, true);
}

if (empty($_SESSION["csrf_retur"])) {
    $_SESSION["csrf_retur"] = bin2hex(random_bytes(32));
}

$idOrder = (int)($_GET["id"] ?? $_POST["id_order"] ?? 0);

if ($idOrder <= 0) {
    die("ID pesanan tidak valid.");
}

// Ambil pesanan milik pembeli yang sedang login.
$stmt = $conn->prepare("
    SELECT
        id_order,
        kode_pesanan,
        id_pembeli,
        id_penjual,
        status,
        diserahkan_at
    FROM orders
    WHERE id_order = ?
      AND id_pembeli = ?
    LIMIT 1
");

$stmt->bind_param("ii", $idOrder, $idUser);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Pesanan tidak ditemukan.");
}

if ($order["status"] !== "selesai") {
    die("Retur hanya dapat diajukan untuk pesanan yang sudah selesai.");
}

if (empty($order["diserahkan_at"])) {
    die("Kamu harus mengonfirmasi penerimaan barang terlebih dahulu.");
}

$waktuPenyerahan = new DateTime($order["diserahkan_at"]);
$batasUmumRetur = batasRetur($order["diserahkan_at"]);

$pesan = "";

// Ambil barang-barang dalam pesanan.
$stmt = $conn->prepare("
    SELECT
        oi.id_order_item,
        oi.id_product,
        oi.nama_produk,
        oi.harga,
        oi.jumlah,
        oi.subtotal,
        p.kebijakan_retur,
        p.retur_berubah_pikiran,
        p.ketentuan_retur
    FROM order_items oi
    JOIN products p ON p.id_product = oi.id_product
    WHERE oi.id_order = ?
    ORDER BY oi.id_order_item ASC
");

$stmt->bind_param("i", $idOrder);
$stmt->execute();
$resultItems = $stmt->get_result();

$items = [];

while ($item = $resultItems->fetch_assoc()) {
    $items[] = $item;
}

$stmt->close();

// Memeriksa kelayakan barang untuk diajukan retur.
function cekKelayakan($conn, $item, $waktuPenyerahan) {
    $batas = batasRetur($waktuPenyerahan);

    if (new DateTime() > $batas) {
        return [
            "boleh" => false,
            "batas" => $batas,
            "pesan" => "Batas waktu retur 2 jam sudah berakhir."
        ];
    }

    // Periksa apakah barang sudah pernah diajukan retur.
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM return_items ri
        JOIN return_requests rr
          ON rr.id_return = ri.id_return
        WHERE ri.id_order_item = ?
          AND rr.status <> 'ditolak'
    ");

    $stmt->bind_param("i", $item["id_order_item"]);
    $stmt->execute();

    $sudahDiajukan = (int)$stmt
        ->get_result()
        ->fetch_assoc()["total"];

    $stmt->close();

    if ($sudahDiajukan > 0) {
        return [
            "boleh" => false,
            "batas" => $batas,
            "pesan" => "Barang ini sudah memiliki pengajuan retur."
        ];
    }

    return [
        "boleh" => true,
        "batas" => $batas,
        "pesan" => "Barang memenuhi batas waktu pengajuan."
    ];
}

$daftarLayak = [];

foreach ($items as $item) {
    $kelayakan = cekKelayakan(
        $conn,
        $item,
        $order["diserahkan_at"]
    );

    $item["kelayakan"] = $kelayakan;

    if ($kelayakan["boleh"]) {
        $daftarLayak[] = $item;
    }
}

// Proses pengajuan retur.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals(
            $_SESSION["csrf_retur"],
            $_POST["csrf_token"]
        )
    ) {
        die("Permintaan tidak valid. Silakan muat ulang halaman.");
    }

    $idOrderItem = (int)($_POST["id_order_item"] ?? 0);
    $jumlahRetur = (int)($_POST["jumlah"] ?? 0);
    $alasan = $_POST["alasan"] ?? "";
    $keterangan = trim($_POST["keterangan"] ?? "");
    $solusi = $_POST["solusi_diajukan"] ?? "pengembalian_dana";

    $solusiDiizinkan = [
        "pengembalian_dana",
        "tukar_barang",
        "refund_sebagian",
        "tukar_produk_lain"
    ];

    $itemDipilih = null;

    foreach ($daftarLayak as $item) {
        if ((int)$item["id_order_item"] === $idOrderItem) {
            $itemDipilih = $item;
            break;
        }
    }

    if (!$itemDipilih) {
        $pesan = "Produk tidak ditemukan atau tidak memenuhi syarat retur.";
    } elseif (
        $jumlahRetur < 1 ||
        $jumlahRetur > (int)$itemDipilih["jumlah"]
    ) {
        $pesan = "Jumlah retur tidak valid.";
    } elseif (
        !alasanDiizinkan(
            $itemDipilih["kebijakan_retur"],
            $itemDipilih["retur_berubah_pikiran"],
            $alasan
        )
    ) {
        $pesan = "Alasan retur tidak sesuai dengan kebijakan produk.";
    } elseif (strlen($keterangan) < 10) {
        $pesan = "Keterangan minimal 10 karakter.";
    } elseif (!in_array($solusi, $solusiDiizinkan, true)) {
        $pesan = "Pilihan solusi tidak valid.";
    } else {

        $fotoNama = null;
        $fotoPath = null;

        // Validasi foto bukti.
        if (
            isset($_FILES["foto_bukti"]) &&
            $_FILES["foto_bukti"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            $foto = $_FILES["foto_bukti"];

            if ($foto["error"] !== UPLOAD_ERR_OK) {
                $pesan = "Upload foto gagal.";
            } elseif ($foto["size"] > 3 * 1024 * 1024) {
                $pesan = "Ukuran foto maksimal 3 MB.";
            } else {
                $info = @getimagesize($foto["tmp_name"]);
                $mime = $info["mime"] ?? "";

                $ekstensi = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($ekstensi[$mime])) {
                    $pesan = "Foto harus JPG, PNG, atau WEBP.";
                } else {
                    $folder = __DIR__ . "/uploads/retur/";

                    if (
                        !is_dir($folder) &&
                        !mkdir($folder, 0755, true)
                    ) {
                        $pesan = "Folder upload tidak dapat dibuat.";
                    } else {
                        $fotoNama = bin2hex(random_bytes(16))
                            . "." . $ekstensi[$mime];

                        $fotoPath = $folder . $fotoNama;

                        if (!move_uploaded_file(
                            $foto["tmp_name"],
                            $fotoPath
                        )) {
                            $pesan = "Foto bukti gagal disimpan.";
                            $fotoNama = null;
                        }
                    }
                }
            }
        }

        if ($pesan === "") {
            try {
                $conn->begin_transaction();

                // Kunci dan periksa kembali pesanan.
                $cekOrder = $conn->prepare("
                    SELECT
                        status,
                        diserahkan_at,
                        id_penjual
                    FROM orders
                    WHERE id_order = ?
                      AND id_pembeli = ?
                    FOR UPDATE
                ");

                $cekOrder->bind_param("ii", $idOrder, $idUser);
                $cekOrder->execute();

                $dataOrder = $cekOrder
                    ->get_result()
                    ->fetch_assoc();

                $cekOrder->close();

                if (
                    !$dataOrder ||
                    $dataOrder["status"] !== "selesai" ||
                    empty($dataOrder["diserahkan_at"])
                ) {
                    throw new Exception(
                        "Pesanan belum dikonfirmasi diterima atau tidak memenuhi syarat retur."
                    );
                }

                // Periksa ulang batas 2 jam saat formulir dikirim.
                $batasTransaksi = batasRetur(
                    $dataOrder["diserahkan_at"]
                );

                if (new DateTime() > $batasTransaksi) {
                    throw new Exception(
                        "Batas pengajuan retur 2 jam sejak konfirmasi penerimaan sudah berakhir."
                    );
                }

                // Periksa kembali barang dan kebijakan produknya.
                $cekItem = $conn->prepare("
                    SELECT
                        oi.jumlah,
                        oi.id_product,
                        p.kebijakan_retur,
                        p.retur_berubah_pikiran
                    FROM order_items oi
                    JOIN products p ON p.id_product = oi.id_product
                    WHERE oi.id_order_item = ?
                      AND oi.id_order = ?
                    FOR UPDATE
                ");

                $cekItem->bind_param(
                    "ii",
                    $idOrderItem,
                    $idOrder
                );

                $cekItem->execute();

                $dataItem = $cekItem
                    ->get_result()
                    ->fetch_assoc();

                $cekItem->close();

                if (
                    !$dataItem ||
                    $jumlahRetur < 1 ||
                    $jumlahRetur > (int)$dataItem["jumlah"]
                ) {
                    throw new Exception("Jumlah barang retur tidak valid.");
                }

                if (!alasanDiizinkan(
                    $dataItem["kebijakan_retur"],
                    $dataItem["retur_berubah_pikiran"],
                    $alasan
                )) {
                    throw new Exception(
                        "Alasan retur tidak sesuai dengan kebijakan produk."
                    );
                }

                // Cegah pengajuan retur ganda.
                $cekRetur = $conn->prepare("
                    SELECT COUNT(*) AS total
                    FROM return_items ri
                    JOIN return_requests rr
                      ON rr.id_return = ri.id_return
                    WHERE ri.id_order_item = ?
                      AND rr.status <> 'ditolak'
                ");

                $cekRetur->bind_param("i", $idOrderItem);
                $cekRetur->execute();

                $jumlahPengajuan = (int)$cekRetur
                    ->get_result()
                    ->fetch_assoc()["total"];

                $cekRetur->close();

                if ($jumlahPengajuan > 0) {
                    throw new Exception(
                        "Barang ini sudah diajukan untuk retur."
                    );
                }

                // Buat pengajuan retur.
                $insert = $conn->prepare("
                    INSERT INTO return_requests (
                        id_order,
                        id_pembeli,
                        id_penjual,
                        alasan,
                        keterangan,
                        foto_bukti,
                        solusi_diajukan,
                        status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'diajukan')
                ");

                $idPenjual = (int)$dataOrder["id_penjual"];

                $insert->bind_param(
                    "iiissss",
                    $idOrder,
                    $idUser,
                    $idPenjual,
                    $alasan,
                    $keterangan,
                    $fotoNama,
                    $solusi
                );

                $insert->execute();

                $idReturn = $conn->insert_id;
                $insert->close();

                // Hubungkan barang dengan pengajuan retur.
                $insertItem = $conn->prepare("
                    INSERT INTO return_items (
                        id_return,
                        id_order_item,
                        id_product,
                        jumlah
                    ) VALUES (?, ?, ?, ?)
                ");

                $idProduct = (int)$dataItem["id_product"];

                $insertItem->bind_param(
                    "iiii",
                    $idReturn,
                    $idOrderItem,
                    $idProduct,
                    $jumlahRetur
                );

                $insertItem->execute();
                $insertItem->close();

                $conn->commit();

                header("Location: pesanan.php?retur=berhasil");
                exit;

            } catch (Throwable $e) {
                $conn->rollback();

                if ($fotoPath && is_file($fotoPath)) {
                    unlink($fotoPath);
                }

                $pesan = "Pengajuan gagal: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Ajukan Retur | IAKN Market</title>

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
    padding-bottom: 90px;
}

.container {
    max-width: 850px;
    margin: auto;
    padding: 25px;
}

.header {
    background: linear-gradient(120deg, #14264d, #2862d9);
    color: white;
    padding: 27px;
    border-radius: 15px;
    margin-bottom: 22px;
}

.header h1 {
    font-size: 25px;
    margin-bottom: 9px;
}

.header p {
    color: #dce7ff;
    font-size: 13px;
    line-height: 1.6;
}

.card {
    background: white;
    border: 1px solid #e4eaf4;
    border-radius: 13px;
    padding: 23px;
    margin-bottom: 18px;
}

.card h2 {
    font-size: 18px;
    margin-bottom: 17px;
}

.order-code {
    color: #2563eb;
    font-weight: bold;
}

.form-group {
    margin-bottom: 18px;
}

label {
    display: block;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce3ef;
    border-radius: 9px;
    font-family: Arial, sans-serif;
    font-size: 14px;
    background: white;
}

textarea {
    min-height: 115px;
    resize: vertical;
}

input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #2563eb;
}

small {
    display: block;
    color: #7b879c;
    font-size: 12px;
    margin-top: 7px;
    line-height: 1.5;
}

.notice, .error {
    padding: 13px;
    border-radius: 9px;
    font-size: 13px;
    line-height: 1.6;
    margin-bottom: 18px;
}

.notice {
    background: #eff6ff;
    color: #2856a5;
}

.error {
    background: #ffe8e8;
    color: #b42318;
}

.product-option {
    padding: 15px;
    border: 1px solid #e4eaf4;
    border-radius: 10px;
    margin-bottom: 12px;
}

.product-option strong {
    font-size: 14px;
}

.product-option p {
    color: #667085;
    font-size: 12px;
    margin-top: 6px;
    line-height: 1.6;
}

.button {
    display: inline-block;
    border: none;
    background: #2563eb;
    color: white;
    padding: 13px 20px;
    border-radius: 9px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
}

.button:hover {
    background: #1d4ed8;
}

.back {
    display: inline-block;
    color: #2563eb;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 17px;
}

.empty {
    text-align: center;
    padding: 35px 15px;
    color: #667085;
    line-height: 1.7;
}

@media(max-width: 600px) {
    .container {
        padding: 15px;
    }

    .card {
        padding: 17px;
    }

    .button {
        width: 100%;
        text-align: center;
    }
}
</style>
</head>

<body>

<div class="container">

    <a href="pesanan.php" class="back">
        ← Kembali ke Pesanan Saya
    </a>

    <header class="header">
        <h1>Ajukan Retur Produk</h1>
        <p>
            Sampaikan masalah produk yang kamu terima.
            Penjual akan memeriksa pengajuan retur kamu.
        </p>
    </header>

    <section class="card">
        <h2>Informasi Pesanan</h2>

        <p style="font-size:13px; margin-bottom:9px;">
            Kode Pesanan:
            <strong class="order-code">
                <?= e($order["kode_pesanan"]) ?>
            </strong>
        </p>

        <p style="font-size:13px; color:#667085;">
            Waktu konfirmasi penerimaan:
            <?= e($waktuPenyerahan->format("d-m-Y H:i")) ?>
        </p>

        <p style="font-size:13px; color:#667085; margin-top:7px;">
            Batas akhir pengajuan retur:
            <strong>
                <?= e($batasUmumRetur->format("d-m-Y H:i")) ?>
            </strong>
        </p>

        <p style="font-size:12px; color:#667085; margin-top:7px;">
            Batas pengajuan retur adalah 2 jam sejak kamu mengonfirmasi barang diterima.
        </p>
    </section>

    <?php if ($pesan !== ""): ?>
        <div class="error"><?= e($pesan) ?></div>
    <?php endif; ?>

    <?php if (count($daftarLayak) > 0): ?>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="id_order" value="<?= $idOrder ?>">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_retur"]) ?>"
            >

            <section class="card">
                <h2>Pilih Produk yang Ingin Diretur</h2>

                <?php foreach ($items as $item): ?>
                    <div class="product-option">
                        <strong><?= e($item["nama_produk"]) ?></strong>

                        <p>
                            Jumlah dibeli: <?= (int)$item["jumlah"] ?><br>
                            Harga: <?= rupiah($item["harga"]) ?><br>
                            Kebijakan: <?= e($item["kebijakan_retur"]) ?>
                        </p>

                        <?php if (!$item["kelayakan"]["boleh"]): ?>
                            <p style="color:#c03939;">
                                <?= e($item["kelayakan"]["pesan"]) ?>
                            </p>
                        <?php elseif ($item["kelayakan"]["batas"]): ?>
                            <p style="color:#16834b;">
                                Batas pengajuan:
                                <?= e($item["kelayakan"]["batas"]->format("d-m-Y H:i")) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="form-group">
                    <label for="id_order_item">Produk yang Diretur</label>

                    <select name="id_order_item" id="id_order_item" required>
                        <option value="">-- Pilih Produk --</option>

                        <?php foreach ($daftarLayak as $item): ?>
                            <option
                                value="<?= (int)$item["id_order_item"] ?>"
                                <?= (
                                    (int)($_POST["id_order_item"] ?? 0)
                                    === (int)$item["id_order_item"]
                                ) ? "selected" : "" ?>
                            >
                                <?= e($item["nama_produk"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jumlah">Jumlah yang Diretur</label>

                    <input
                        type="number"
                        name="jumlah"
                        id="jumlah"
                        min="1"
                        value="<?= e($_POST["jumlah"] ?? "1") ?>"
                        required
                    >

                    <small>
                        Jumlah tidak boleh melebihi jumlah barang yang dibeli.
                    </small>
                </div>
            </section>

            <section class="card">
                <h2>Informasi Retur</h2>

                <div class="form-group">
                    <label for="alasan">Alasan Retur</label>

                    <select name="alasan" id="alasan" required>
                        <option value="">-- Pilih Alasan --</option>
                        <option value="tidak_sesuai">Produk tidak sesuai deskripsi</option>
                        <option value="rusak">Produk rusak atau cacat</option>
                        <option value="salah_kirim">Produk salah kirim</option>
                        <option value="berubah_pikiran">Berubah pikiran</option>
                        <option value="cacat_tersembunyi">Cacat tersembunyi (preloved)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="keterangan">Keterangan Masalah</label>

                    <textarea
                        name="keterangan"
                        id="keterangan"
                        minlength="10"
                        maxlength="3000"
                        required
                        placeholder="Jelaskan masalah produk yang kamu terima..."
                    ><?= e($_POST["keterangan"] ?? "") ?></textarea>
                </div>

                <div class="form-group">
                    <label for="foto_bukti">Foto Bukti</label>

                    <input
                        type="file"
                        name="foto_bukti"
                        id="foto_bukti"
                        accept="image/jpeg,image/png,image/webp"
                    >

                    <small>
                        Format JPG, PNG, WEBP. Maksimal 3 MB.
                        Foto bukti dianjurkan agar penjual dapat memeriksa masalah.
                    </small>
                </div>

                <div class="form-group">
                    <label for="solusi_diajukan">Solusi yang Diinginkan</label>

                    <select
                        name="solusi_diajukan"
                        id="solusi_diajukan"
                        required
                    >
                        <option value="pengembalian_dana">Pengembalian dana</option>
                        <option value="tukar_barang">Tukar barang yang sama</option>
                        <option value="refund_sebagian">Pengembalian dana sebagian</option>
                        <option value="tukar_produk_lain">Tukar produk lain dari penjual</option>
                    </select>
                </div>

                <div class="notice">
                    Pengajuan akan dikirim kepada penjual untuk diperiksa.
                    Solusi akhir ditentukan melalui kesepakatan pembeli dan penjual.
                </div>

                <button type="submit" class="button">
                    Kirim Pengajuan Retur
                </button>
            </section>

        </form>

    <?php else: ?>

        <section class="card">
            <div class="empty">
                <h3>Belum Ada Produk yang Bisa Diretur</h3>

                <p>
                    Batas waktu retur mungkin sudah berakhir,
                    barang sudah memiliki pengajuan retur,
                    atau barang tidak memenuhi kebijakan retur.
                </p>

                <a href="pesanan.php" class="button">
                    Kembali ke Pesanan
                </a>
            </div>
        </section>

    <?php endif; ?>

</div>

<?php
if (file_exists(__DIR__ . "/bottom-nav.php")) {
    include __DIR__ . "/bottom-nav.php";
}
?>

</body>
</html>
