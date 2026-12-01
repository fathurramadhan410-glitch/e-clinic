<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nik = $_POST['nik'];
    $nama = $_POST['nama'];
    $tgl_lahir = $_POST['tanggal_lahir'];
    $jekel = $_POST['jenis_kelamin'];
    $status_khusus = $_POST['status_khusus']; 
    $agama = $_POST['agama'];
    $status_nikah = $_POST['status_pernikahan'];
    $pekerjaan = $_POST['pekerjaan'];
    $telp = $_POST['no_telepon'];
    $darurat = $_POST['kontak_darurat'];
    $alamat = $_POST['alamat'];
    
    $id_poli = $_POST['id_poli'];
    $tgl_hari_ini = date('Y-m-d');
    $tgl_rm = date('Ymd');

    // PROSES JENIS BAYAR (ASURANSI)
    $jenis_bayar = $_POST['jenis_bayar'];
    if($jenis_bayar == 'Asuransi' && !empty($_POST['nama_perusahaan'])) {
        $jenis_bayar = 'Asuransi ('.$_POST['nama_perusahaan'].')';
    }

    try {
        // 1. Buat No. RM Otomatis (Cari urutan terbesar hari ini)
        $prefix_rm = "RM-" . $tgl_rm . "-";
        $stmt_urut = $pdo->prepare("SELECT no_rm FROM pasien WHERE no_rm LIKE ? ORDER BY id DESC LIMIT 1");
        $stmt_urut->execute([$prefix_rm . "%"]);
        $data_urut = $stmt_urut->fetch();

        if ($data_urut) {
            $urutan = (int)substr($data_urut['no_rm'], -3) + 1;
        } else {
            $urutan = 1;
        }
        $no_rm = $prefix_rm . str_pad($urutan, 3, "0", STR_PAD_LEFT);

        // 2. Simpan Data Pasien
        $query_pasien = "INSERT INTO pasien (no_rm, nik, nama, tanggal_lahir, status_khusus, jenis_kelamin, alamat, no_telepon, agama, status_pernikahan, pekerjaan, kontak_darurat) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_pasien = $pdo->prepare($query_pasien);
        $stmt_pasien->execute([$no_rm, $nik, $nama, $tgl_lahir, $status_khusus, $jekel, $alamat, $telp, $agama, $status_nikah, $pekerjaan, $darurat]);
        
        $id_pasien_baru = $pdo->lastInsertId();

        // 3. Buat No. Antrean Otomatis untuk poli tersebut hari ini
        $stmt_antre = $pdo->prepare("SELECT COUNT(id) as total FROM kunjungan WHERE id_poli = ? AND tanggal_kunjungan = ?");
        $stmt_antre->execute([$id_poli, $tgl_hari_ini]);
        $data_antre = $stmt_antre->fetch();
        $nomor_antrean = $data_antre['total'] + 1;

        // 4. Simpan Data Kunjungan (Check-in) menggunakan $jenis_bayar yang sudah diproses
        $query_kunjungan = "INSERT INTO kunjungan (id_pasien, id_poli, tanggal_kunjungan, nomor_antrean, jenis_bayar) 
                            VALUES (?, ?, ?, ?, ?)";
        $stmt_kunjungan = $pdo->prepare($query_kunjungan);
        $stmt_kunjungan->execute([$id_pasien_baru, $id_poli, $tgl_hari_ini, $nomor_antrean, $jenis_bayar]);

        // 5. Redirect
        header("Location: ../modules/pendaftaran/pendaftaran_baru.php?sukses=berhasil");
        exit;

    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
} else {
    header("Location: ../modules/pendaftaran/pendaftaran_baru.php");
    exit;
}
?>