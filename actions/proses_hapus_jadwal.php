<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM jadwal_dokter WHERE id = ?");
        $stmt->execute([$id]);

        header("Location: ../modules/admin_user/jadwal_dokter.php?status=dihapus");
        exit;
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: ../modules/admin_user/jadwal_dokter.php");
    exit;
}
?>