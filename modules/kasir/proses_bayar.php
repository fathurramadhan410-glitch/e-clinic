<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kunjungan = $_POST['id_kunjungan'];
    $jenis_bayar = $_POST['jenis_bayar'];
    $petugas = $_SESSION['nama_lengkap'];
    
    $total_tagihan = 0;
    $items = [];

    // Ambil id_poli dari kunjungan pasien
    $stmt_poli = $pdo->prepare("SELECT id_poli FROM kunjungan WHERE id = ?");
    $stmt_poli->execute([$id_kunjungan]);
    $id_poli = $stmt_poli->fetchColumn();

    // Tentukan nama tarif konsul berdasarkan id_poli (1 = Umum, selain itu = Spesialis)
    $nama_tarif_konsul = ($id_poli == 1) ? 'Konsultasi Dokter Umum' : 'Konsultasi Dokter Spesialis';

    // 1. Hitung Tarif Layanan (Admin & Konsul yang sesuai)
    $stmt_tarif = $pdo->prepare("SELECT nama_layanan, harga FROM tarif_layanan WHERE nama_layanan IN ('Biaya Administrasi', ?)");
    $stmt_tarif->execute([$nama_tarif_konsul]);
    while($t = $stmt_tarif->fetch()) {
        $items[] = ['deskripsi' => $t['nama_layanan'], 'kategori' => 'Layanan', 'qty' => 1, 'harga' => $t['harga'], 'subtotal' => $t['harga']];
        $total_tagihan += $t['harga'];
    }

    // 2. Hitung Obat
    $stmt_obat = $pdo->prepare("SELECT o.nama_obat, o.harga, ro.jumlah_obat FROM resep_obat ro JOIN obat o ON ro.id_obat = o.id WHERE ro.id_kunjungan = ?");
    $stmt_obat->execute([$id_kunjungan]);
    while($o = $stmt_obat->fetch()) {
        $subtotal = $o['harga'] * $o['jumlah_obat'];
        $items[] = ['deskripsi' => $o['nama_obat'], 'kategori' => 'Obat', 'qty' => $o['jumlah_obat'], 'harga' => $o['harga'], 'subtotal' => $subtotal];
        $total_tagihan += $subtotal;
    }

    // 3. Tentukan Metode & Jumlah Bayar
    if ($jenis_bayar != 'Umum') {
        $metode = $jenis_bayar;
        $jumlah_bayar = 0;
    } else {
        $metode = $_POST['metode_pembayaran'];
        $jumlah_bayar = $_POST['jumlah_bayar'];
    }

    $status = "Lunas";

    // 4. Simpan ke Tabel Transaksi
    $stmt = $pdo->prepare("INSERT INTO transaksi (id_kunjungan, total_tagihan, jumlah_bayar, metode_pembayaran, status, petugas) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$id_kunjungan, $total_tagihan, $jumlah_bayar, $metode, $status, $petugas]);
    $id_transaksi = $pdo->lastInsertId();

    // 5. Simpan Rincian Item
    $stmt_detail = $pdo->prepare("INSERT INTO transaksi_detail (id_kunjungan, id_transaksi, item_deskripsi, kategori, qty, harga, subtotal, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($items as $item) {
        $stmt_detail->execute([$id_kunjungan, $id_transaksi, $item['deskripsi'], $item['kategori'], $item['qty'], $item['harga'], $item['subtotal'], 'Lunas']);
    }

    // 6. Redirect ke halaman Riwayat Pembayaran
    header("Location: riwayat_pembayaran.php?status=sukses");
    exit();
}
?>