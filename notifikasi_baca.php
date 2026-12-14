<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["id_user"])) {
    header("Location: login.php");
    exit;
}

$idUser = (int) $_SESSION["id_user"];
$idNotif = (int) ($_GET["id"] ?? 0);

$stmt = $conn->prepare("
    SELECT link
    FROM notifications
    WHERE id_notification = ? AND id_user = ?
    LIMIT 1
");

$stmt->bind_param("ii", $idNotif, $idUser);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();

if ($data) {
    $update = $conn->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE id_notification = ? AND id_user = ?
    ");

    $update->bind_param("ii", $idNotif, $idUser);
    $update->execute();

    $link = $data["link"] ?? "dashboard.php";

    // Hanya izinkan tujuan halaman lokal
    if (
        $link === "" ||
        strpos($link, "//") === 0 ||
        preg_match('/^[a-z][a-z0-9+.-]*:/i', $link)
    ) {
        $link = "dashboard.php";
    }
} else {
    $link = "dashboard.php";
}

header("Location: " . $link);
exit;