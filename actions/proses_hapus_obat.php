<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM obat WHERE id = ?");
        $stmt->execute([$id]);

        header("Location: ../modules/farmasi/data_obat.php?status=dihapus");
        exit;
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: ../modules/farmasi/data_obat.php");
    exit;
}
?>