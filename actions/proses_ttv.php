<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_kunjungan'])) {
    $id_kunjungan = (int)$_POST['id_kunjungan'];
    $td = $_POST['tekanan_darah'];
    $suhu = $_POST['suhu'];
    $nadi = $_POST['nadi'];
    $resp = $_POST['respirasi'];
    $bb = $_POST['berat_badan'];
    $tb = $_POST['tinggi_badan'];
    $keluhan = $_POST['keluhan'];
    $alergi = $_POST['alergi'];

    try {
        // 1. Simpan data TTV
        $stmt_ttv = $pdo->prepare("INSERT INTO tanda_vital (id_kunjungan, tekanan_darah, suhu, nadi, respirasi, berat_badan, tinggi_badan, keluhan, alergi) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt_ttv->execute([$id_kunjungan, $td, $suhu, $nadi, $resp, $bb, $tb, $keluhan, $alergi]);

        // 2. Ubah status kunjungan menjadi 'diperiksa'
        $stmt_update = $pdo->prepare("UPDATE kunjungan SET status = 'diperiksa' WHERE id = ?");
        $stmt_update->execute([$id_kunjungan]);

        // 3. Redirect kembali ke halaman TTV sesuai poli admin yang login
        $id_poli_user = $_SESSION['id_poli'] ?? 1;
        $folder_poli = 'poli_umum';
        if ($id_poli_user == 2) $folder_poli = 'poli_gigi';
        if ($id_poli_user == 3) $folder_poli = 'poli_anak';
        if ($id_poli_user == 4) $folder_poli = 'poli_penyakit_dalam';

        header("Location: ../modules/$folder_poli/input_ttv.php?status=ttv_sukses");
        exit;
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: ../dashboard.php");
    exit;
}
?>