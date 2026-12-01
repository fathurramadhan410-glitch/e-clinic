<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)$_POST['id'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $nama_pengguna = $_POST['nama_pengguna'];
    $peran = $_POST['peran'];
    $id_poli = !empty($_POST['id_poli']) ? (int)$_POST['id_poli'] : NULL;

    try {
        $stmt = $pdo->prepare("UPDATE pengguna SET nama_lengkap = ?, nama_pengguna = ?, peran = ?, id_poli = ? WHERE id = ?");
        $stmt->execute([$nama_lengkap, $nama_pengguna, $peran, $id_poli, $id]);

        header("Location: ../modules/admin_user/manajemen_user.php?status=sukses");
        exit;
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}
?>