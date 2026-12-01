<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pasien = (int)$_POST['id_pasien'];
    $id_poli   = (int)$_POST['id_poli'];
    $bayar     = $_POST['jenis_bayar'];
    $tgl_hari_ini = date('Y-m-d');

    try {
        // 1. Cek apakah pasien sudah daftar hari ini (mencegah dobel antrean)
        $stmt_cek = $pdo->prepare("SELECT id FROM kunjungan WHERE id_pasien = ? AND tanggal_kunjungan = ?");
        $stmt_cek->execute([$id_pasien, $tgl_hari_ini]);
        if ($stmt_cek->fetch()) {
            header("Location: ../modules/pendaftaran/data_pasien.php?status=gagal_daftar");
            exit;
        }

        // 2. Buat No. Antrean Otomatis untuk poli tersebut hari ini
        $stmt_antre = $pdo->prepare("SELECT COUNT(id) as total FROM kunjungan WHERE id_poli = ? AND tanggal_kunjungan = ?");
        $stmt_antre->execute([$id_poli, $tgl_hari_ini]);
        $data_antre = $stmt_antre->fetch();
        $nomor_antrean = $data_antre['total'] + 1;

        // 3. Ambil nama poli untuk pesan sukses
        $stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
        $stmt_poli->execute([$id_poli]);
        $data_poli = $stmt_poli->fetch();
        $nama_poli = $data_poli['nama_poli'];

        // 4. Simpan Data Kunjungan Baru (Check-in)
        $query_kunjungan = "INSERT INTO kunjungan (id_pasien, id_poli, tanggal_kunjungan, nomor_antrean, jenis_bayar) 
                            VALUES (?, ?, ?, ?, ?)";
        $stmt_kunjungan = $pdo->prepare($query_kunjungan);
        $stmt_kunjungan->execute([$id_pasien, $id_poli, $tgl_hari_ini, $nomor_antrean, $bayar]);

        // 5. Redirect kembali ke data pasien dengan pesan sukses
        $pesan_antrean = $nomor_antrean;
        header("Location: ../modules/pendaftaran/data_pasien.php?status=daftar_ulang&antrean=" . urlencode($pesan_antrean) . "&poli=" . urlencode($nama_poli));
        exit;

    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: ../modules/pendaftaran/data_pasien.php");
    exit;
}
?>