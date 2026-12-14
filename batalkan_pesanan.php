
<?php
session_start();
require_once __DIR__ . "/config/database.php";

function kembali($hasil) {
    $_SESSION["flash_pesanan"] = $hasil;
    header("Location: pesanan.php");
    exit;
}

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

if (in_array($_SESSION["role"] ?? "", ["penjual", "admin"], true)) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    kembali("gagal");
}

// Verifikasi token
$token = $_POST["csrf_token"] ?? "";
$tokenSession = $_SESSION["csrf_batal_pesanan"] ?? "";

if (
    !is_string($token) ||
    !is_string($tokenSession) ||
    $tokenSession === "" ||
    !hash_equals($tokenSession, $token)
) {
    kembali("token");
}

$idOrder = (int)($_POST["id_order"] ?? 0);
$idPembeli = (int)$_SESSION["id_user"];

// BATAS PEMBATALAN: 1 JAM
$BATAS_PEMBATALAN_DETIK = 60 * 60;

if ($idOrder <= 0) {
    kembali("gagal");
}

try {
    $conn->begin_transaction();

    // Kunci pesanan agar tidak diproses bersamaan.
    $stmt = $conn->prepare("
        SELECT
            id_order,
            id_pembeli,
            status,
            TIMESTAMPDIFF(SECOND, created_at, NOW()) AS umur_detik
        FROM orders
        WHERE id_order = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $idOrder);
    $stmt->execute();

    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order || (int)$order["id_pembeli"] !== $idPembeli) {
        throw new Exception("Pesanan tidak ditemukan.");
    }

    // Hanya menunggu dan dikonfirmasi yang boleh dibatalkan.
    if (!in_array($order["status"], ["menunggu", "dikonfirmasi"], true)) {
        throw new Exception("Status pesanan tidak mengizinkan pembatalan.");
    }

    // Tepat 60 menit sudah tidak boleh dibatalkan.
    $umurDetik = (int)$order["umur_detik"];

    if (
        $umurDetik < 0 ||
        $umurDetik >= $BATAS_PEMBATALAN_DETIK
    ) {
        throw new Exception("Batas pembatalan 1 jam telah berakhir.");
    }

    // Ambil item pesanan.
    $stmtItem = $conn->prepare("
        SELECT id_product, jumlah
        FROM order_items
        WHERE id_order = ?
        FOR UPDATE
    ");

    $stmtItem->bind_param("i", $idOrder);
    $stmtItem->execute();

    $items = $stmtItem->get_result();

    if ($items->num_rows === 0) {
        throw new Exception("Detail produk pesanan tidak ditemukan.");
    }

    // Kembalikan stok produk.
    $stmtStok = $conn->prepare("
        UPDATE products
        SET stok = stok + ?
        WHERE id_product = ?
    ");

    while ($item = $items->fetch_assoc()) {
        $jumlah = (int)$item["jumlah"];
        $idProduct = (int)$item["id_product"];

        if ($jumlah <= 0 || $idProduct <= 0) {
            throw new Exception("Detail produk tidak valid.");
        }

        $stmtStok->bind_param("ii", $jumlah, $idProduct);
        $stmtStok->execute();

        if ($stmtStok->affected_rows !== 1) {
            throw new Exception("Gagal mengembalikan stok produk.");
        }
    }

    $stmtItem->close();
    $stmtStok->close();

    // Ubah status menjadi dibatalkan.
    $stmtUpdate = $conn->prepare("
        UPDATE orders
        SET status = 'dibatalkan'
        WHERE id_order = ?
          AND id_pembeli = ?
          AND status IN ('menunggu', 'dikonfirmasi')
    ");

    $stmtUpdate->bind_param("ii", $idOrder, $idPembeli);
    $stmtUpdate->execute();

    if ($stmtUpdate->affected_rows !== 1) {
        throw new Exception("Gagal memperbarui status pesanan.");
    }

    $stmtUpdate->close();

    $conn->commit();

    kembali("berhasil");

} catch (Throwable $e) {
    $conn->rollback();

    error_log("Pembatalan pesanan: " . $e->getMessage());

    kembali("gagal");
}
