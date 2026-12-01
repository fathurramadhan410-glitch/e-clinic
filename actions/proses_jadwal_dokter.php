<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_dokter = (int)$_POST['id_dokter'];
    $hari = $_POST['hari'];
    $jam_mulai = $_POST['jam_mulai'];
    $jam_selesai = $_POST['jam_selesai'];
    $kuota = (int)$_POST['kuota'];
    $status = $_POST['status'];

    try {
        $stmt = $pdo->prepare("INSERT INTO jadwal_dokter (id_dokter, hari, jam_mulai, jam_selesai, kuota, status) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id_dokter, $hari, $jam_mulai, $jam_selesai, $kuota, $status]);

        header("Location: ../modules/admin_user/jadwal_dokter.php?status=sukses");
        exit;
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: ../modules/admin_user/jadwal_dokter.php");
    exit;
}
?>