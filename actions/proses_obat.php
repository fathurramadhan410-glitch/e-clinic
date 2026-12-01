<?php
session_start();
require '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_obat = $_POST['nama_obat'];
    $dosis = $_POST['dosis'];
    $jenis_obat = $_POST['jenis_obat'];
    $tanggal_expired = !empty($_POST['tanggal_expired']) ? $_POST['tanggal_expired'] : NULL;
    $stok = $_POST['stok'];
    $harga = $_POST['harga']; // Ambil variabel harga

    // Jika ini proses Tambah Obat
    if (!isset($_POST['id'])) {
        $stmt = $pdo->prepare("INSERT INTO obat (nama_obat, dosis, jenis_obat, tanggal_expired, stok, harga) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nama_obat, $dosis, $jenis_obat, $tanggal_expired, $stok, $harga]);
    } 
    // Jika ini proses Edit Obat
    else {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE obat SET dosis = ?, jenis_obat = ?, tanggal_expired = ?, stok = ?, harga = ? WHERE id = ?");
        $stmt->execute([$dosis, $jenis_obat, $tanggal_expired, $stok, $harga, $id]);
    }

    header("Location: ../farmasi/data_obat.php?status=sukses");
    exit();
}
?>