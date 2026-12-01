<?php
require '../../includes/auth.php';
checkRole('admin_pendaftaran');
require '../../config/database.php';
require '../../includes/function.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $nik            = $_POST['nik'];
    $nama           = $_POST['nama'];
    $kontak         = $_POST['kontak'];
    $penjamin       = $_POST['penjamin'];
    $alamat         = $_POST['alamat'];
    $riwayat        = $_POST['riwayat'];

    // Query insert data pasien (kolom riwayat diubah menjadi riwayat_penyakit)
    $query = "INSERT INTO patients (nik, nama, alamat, kontak, penjamin, riwayat_penyakit) 
              VALUES (?, ?, ?, ?, ?, ?)";
    
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute([$nik, $nama, $alamat, $kontak, $penjamin, $riwayat]);
        
        // Ambil ID pasien yang baru saja di-insert
        $id_pasien_baru = $pdo->lastInsertId();
        
        // Redirect kembali ke dashboard dengan mengirim ID pasien
        header("Location: dashboard.php?sukses=" . urlencode($id_pasien_baru));
        exit;
    } catch (PDOException $e) {
        // Jika gagal, redirect dengan parameter error
        // Bisa juga ditambahkan: die("ERROR: " . $e->getMessage()); jika ingin cek error lagi
        header("Location: dashboard.php?error=1");
        exit;
    }
} else {
    header("Location: dashboard.php");
    exit;
}
?>