<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kunjungan = (int)$_POST['id_kunjungan'];
    $jenis = $_POST['jenis_order'];
    $item = $_POST['item_order'];

    try {
        $stmt = $pdo->prepare("INSERT INTO order_penunjang (id_kunjungan, jenis, item_pemeriksaan) VALUES (?, ?, ?)");
        $stmt->execute([$id_kunjungan, $jenis, $item]);

        // Redirect balik ke halaman order sesuai poli dokter
        $id_poli_user = $_SESSION['id_poli'] ?? 1;
        $folder_dokter = 'dokter_umum';
        if ($id_poli_user == 2) $folder_dokter = 'dokter_gigi';
        if ($id_poli_user == 3) $folder_dokter = 'dokter_anak';
        if ($id_poli_user == 4) $folder_dokter = 'dokter_penyakit_dalam';

        header("Location: ../modules/$folder_dokter/order_lab.php?status=order_sukses");
        exit;
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: ../dashboard.php");
    exit;
}
?>