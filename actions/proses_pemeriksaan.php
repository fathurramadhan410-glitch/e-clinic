<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kunjungan = (int)$_POST['id_kunjungan'];
    $id_dokter = $_SESSION['user_id'];
    
    // Data SOAP
    $keluhan = $_POST['keluhan'];
    $fisik = $_POST['pemeriksaan_fisik'];
    $diagnosa = $_POST['diagnosa'];
    $tatalaksana = $_POST['tatalaksana'];
    $catatan_resep = $_POST['catatan_resep'];
    $status_pasien = $_POST['status_pasien'];

    // Data Rujukan (Default NULL)
    $r_tipe = null; $r_tujuan = null; $r_tanggal = null; $r_diagnosa = null;

    // Cek jika ada rujukan
    if ($status_pasien == 'Rujuk Internal') {
        $r_tipe = 'Internal';
        $r_tujuan = $_POST['rujuk_internal_poli']; // ID Poli tujuan
        $r_tanggal = $_POST['rujuk_internal_tanggal'];
        $r_diagnosa = $_POST['rujuk_internal_diagnosa'];
        
        // Ambil id_pasien dari kunjungan saat ini
        $stmt_k = $pdo->prepare("SELECT id_pasien, jenis_bayar FROM kunjungan WHERE id = ?");
        $stmt_k->execute([$id_kunjungan]);
        $k_data = $stmt_k->fetch();
        
        // Daftarkan otomatis ke poli tujuan
        $tgl_hari_ini = date('Y-m-d');
        $stmt_antre = $pdo->prepare("SELECT COUNT(id) as total FROM kunjungan WHERE id_poli = ? AND tanggal_kunjungan = ?");
        $stmt_antre->execute([$r_tujuan, $tgl_hari_ini]);
        $nomor_antrean = $stmt_antre->fetch()['total'] + 1;

        $stmt_new_kunj = $pdo->prepare("INSERT INTO kunjungan (id_pasien, id_poli, tanggal_kunjungan, nomor_antrean, jenis_bayar, status) VALUES (?, ?, ?, ?, ?, 'menunggu')");
        $stmt_new_kunj->execute([$k_data['id_pasien'], $r_tujuan, $tgl_hari_ini, $nomor_antrean, $k_data['jenis_bayar']]);

    } elseif ($status_pasien == 'Rujuk Eksternal') {
        $r_tipe = 'Eksternal';
        $r_tujuan = $_POST['rujuk_eksternal_rs']; // Nama RS
        $r_tanggal = $_POST['rujuk_eksternal_tanggal'];
        $r_diagnosa = $_POST['rujuk_eksternal_diagnosa'];
    }

    try {
        // 1. Simpan Rekam Medis + Data Rujukan
        $stmt_rm = $pdo->prepare("INSERT INTO rekam_medis (id_kunjungan, id_dokter, keluhan, pemeriksaan_fisik, diagnosa, tatalaksana, catatan_resep, status_pasien, rujukan_tipe, rujukan_tujuan, rujukan_tanggal, rujukan_diagnosa) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt_rm->execute([$id_kunjungan, $id_dokter, $keluhan, $fisik, $diagnosa, $tatalaksana, $catatan_resep, $status_pasien, $r_tipe, $r_tujuan, $r_tanggal, $r_diagnosa]);

        // 2. Simpan Resep Obat
        if (!empty($_POST['id_obat'][0])) {
            $stmt_obat = $pdo->prepare("INSERT INTO resep_obat (id_kunjungan, id_obat, jumlah_obat, aturan_pakai) VALUES (?, ?, ?, ?)");
            for ($i = 0; $i < count($_POST['id_obat']); $i++) {
                if (!empty($_POST['id_obat'][$i])) {
                    $stmt_obat->execute([$id_kunjungan, $_POST['id_obat'][$i], 1, $_POST['aturan_pakai'][$i]]);
                    $pdo->prepare("UPDATE obat SET stok = stok - 1 WHERE id = ?")->execute([$_POST['id_obat'][$i]]);
                }
            }
            $pdo->prepare("UPDATE kunjungan SET status_farmasi = 'antre' WHERE id = ?")->execute([$id_kunjungan]);
        } else {
            $pdo->prepare("UPDATE kunjungan SET status_farmasi = 'selesai' WHERE id = ?")->execute([$id_kunjungan]);
        }

        // 3. Update Status Kunjungan
        $pdo->prepare("UPDATE kunjungan SET status = 'selesai' WHERE id = ?")->execute([$id_kunjungan]);

        // 4. Redirect
        $id_poli_user = $_SESSION['id_poli'] ?? 1;
        $folder_dokter = 'dokter_umum';
        if ($id_poli_user == 2) $folder_dokter = 'dokter_gigi';
        if ($id_poli_user == 3) $folder_dokter = 'dokter_anak';
        if ($id_poli_user == 4) $folder_dokter = 'dokter_penyakit_dalam';

        header("Location: ../modules/$folder_dokter/daftar_pasien.php?status=selesai");
        exit;

    } catch (PDOException $e) {
        die("Error Query: " . $e->getMessage());
    }
}
?>