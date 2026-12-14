
<?php
session_start();
require_once "config/database.php";

// Pastikan pengguna sudah login
if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];
$role = strtolower($_SESSION["role"] ?? "");

// Khusus penjual
if ($role !== "penjual") {
    header("Location: dashboard.php");
    exit;
}

// Hanya menerima POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pesanan_penjual.php");
    exit;
}

// Validasi CSRF
if (
    !isset($_POST["id_order"], $_POST["status"], $_POST["csrf_token"]) ||
    !hash_equals(
        $_SESSION["csrf_token"] ?? "",
        $_POST["csrf_token"]
    )
) {
    die("Permintaan tidak valid. Silakan kembali dan coba lagi.");
}

$idOrder = (int) $_POST["id_order"];
$statusBaru = $_POST["status"];

if ($idOrder <= 0) {
    die("ID pesanan tidak valid.");
}

// Aturan perubahan status
$perubahanDiizinkan = [
    "menunggu" => ["dikonfirmasi", "dibatalkan"],
    "dikonfirmasi" => ["diproses", "dibatalkan"],
    "diproses" => ["selesai"]
];

try {
    $conn->begin_transaction();

    // Ambil pesanan milik penjual
    $stmt = $conn->prepare("
        SELECT status, id_pembeli, kode_pesanan
        FROM orders
        WHERE id_order = ?
          AND id_penjual = ?
        FOR UPDATE
    ");

    $stmt->bind_param("ii", $idOrder, $idUser);
    $stmt->execute();

    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order) {
        throw new Exception("Pesanan tidak ditemukan.");
    }

    $statusLama = $order["status"];
    $idPembeli = (int) $order["id_pembeli"];
    $kodePesanan = $order["kode_pesanan"];

    // Periksa perubahan status
    if (!in_array(
        $statusBaru,
        $perubahanDiizinkan[$statusLama] ?? [],
        true
    )) {
        throw new Exception("Perubahan status tidak diizinkan.");
    }

    // Kembalikan stok jika pesanan dibatalkan
    if ($statusBaru === "dibatalkan") {

        $items = $conn->prepare("
            SELECT id_product, jumlah
            FROM order_items
            WHERE id_order = ?
        ");

        $items->bind_param("i", $idOrder);
        $items->execute();

        $hasilItems = $items->get_result();

        while ($item = $hasilItems->fetch_assoc()) {

            $idProduk = (int) $item["id_product"];
            $jumlah = (int) $item["jumlah"];

            $restore = $conn->prepare("
                UPDATE products
                SET stok = stok + ?,
                    status = CASE
                        WHEN stok + ? > 0 THEN 'tersedia'
                        ELSE 'habis'
                    END
                WHERE id_product = ?
                  AND id_user = ?
            ");

            $restore->bind_param(
                "iiii",
                $jumlah,
                $jumlah,
                $idProduk,
                $idUser
            );

            $restore->execute();
            $restore->close();
        }

        $items->close();
    }

    // Perbarui status pesanan
    $update = $conn->prepare("
        UPDATE orders
        SET status = ?
        WHERE id_order = ?
          AND id_penjual = ?
    ");

    $update->bind_param(
        "sii",
        $statusBaru,
        $idOrder,
        $idUser
    );

    $update->execute();
    $update->close();

    // Tentukan isi notifikasi
    $judul = "";
    $pesan = "";

    switch ($statusBaru) {

        case "dikonfirmasi":
            $judul = "Pesanan dikonfirmasi";
            $pesan = "Pesanan " . $kodePesanan .
                " telah dikonfirmasi oleh penjual.";
            break;

        case "diproses":
            $judul = "Pesanan sedang diproses";
            $pesan = "Pesanan " . $kodePesanan .
                " sedang diproses oleh penjual.";
            break;

        case "selesai":
            $judul = "Pesanan selesai";
            $pesan = "Pesanan " . $kodePesanan .
                " telah diselesaikan.";
            break;

        case "dibatalkan":
            $judul = "Pesanan dibatalkan";
            $pesan = "Pesanan " . $kodePesanan .
                " telah dibatalkan oleh penjual.";
            break;
    }

    // Simpan notifikasi untuk pembeli
    if ($judul !== "") {

        $link = "pesanan.php";

        $notif = $conn->prepare("
            INSERT INTO notifications
                (id_user, judul, pesan, link)
            VALUES (?, ?, ?, ?)
        ");

        $notif->bind_param(
            "isss",
            $idPembeli,
            $judul,
            $pesan,
            $link
        );

        $notif->execute();
        $notif->close();
    }

    // Simpan perubahan
    $conn->commit();

    // Kembali tepat ke kartu pesanan yang diperbarui
    header(
        "Location: pesanan_penjual.php?pesan=berhasil#pesanan-" .
        $idOrder
    );
    exit;

} catch (Throwable $e) {

    $conn->rollback();

    die(
        "Gagal memperbarui pesanan: " .
        htmlspecialchars($e->getMessage())
    );
}
