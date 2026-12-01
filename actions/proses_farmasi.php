<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

// PERBAIKAN: Cek langsung id_kunjungan agar tidak mantul ke dashboard
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_kunjungan'])) {
    $id_kunjungan = (int)$_POST['id_kunjungan'];
    
    try {
        // 1. SIMPAN ATURAN MINUM, JUMLAH, & CATATAN FARMASI
        if (isset($_POST['aturan_pakai']) && is_array($_POST['aturan_pakai'])) {
            $stmt_update = $pdo->prepare("UPDATE resep_obat SET aturan_pakai = ?, catatan_farmasi = ?, jumlah_obat = ? WHERE id = ?");
            
            // Looping semua obat yang diedit oleh farmasi
            foreach ($_POST['aturan_pakai'] as $id_resep => $aturan) {
                $catatan = $_POST['catatan_farmasi'][$id_resep] ?? '';
                $jumlah = $_POST['jumlah_obat'][$id_resep] ?? 1;
                $stmt_update->execute([$aturan, $catatan, $jumlah, $id_resep]);
            }
        }

        // 2. KURANGI STOK OBAT DI TABEL OBAT (Berdasarkan jumlah yang diserahkan)
        if (isset($_POST['jumlah_obat']) && is_array($_POST['jumlah_obat'])) {
            $stmt_stok = $pdo->prepare("UPDATE obat SET stok = stok - ? WHERE id = ?");
            $stmt_get_obat = $pdo->prepare("SELECT id_obat FROM resep_obat WHERE id = ?");
            
            foreach ($_POST['jumlah_obat'] as $id_resep => $jumlah) {
                $stmt_get_obat->execute([$id_resep]);
                $id_obat = $stmt_get_obat->fetchColumn();
                if ($id_obat) {
                    $stmt_stok->execute([(int)$jumlah, $id_obat]);
                }
            }
        }

        // 3. UBAH STATUS FARMASI MENJADI 'SELESAI'
        $pdo->prepare("UPDATE kunjungan SET status_farmasi = 'selesai' WHERE id = ?")->execute([$id_kunjungan]);

        // 4. REDIRECT KEMBALI KE ANTREAN RESEP DENGAN PESAN SUKSES
        header("Location: ../modules/farmasi/antrean_resep.php?status=selesai");
        exit;

    } catch (PDOException $e) {
        die("Error Query: " . $e->getMessage());
    }
} else {
    // Jika file ini diakses langsung tanpa melalui form POST
    header("Location: ../dashboard.php");
    exit;
}
?>