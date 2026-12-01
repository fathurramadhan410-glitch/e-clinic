<?php
// Fungsi untuk menghitung usia pasien
function hitungUsia($tanggal_lahir) {
    if (empty($tanggal_lahir)) return '-';
    $birthDate = new DateTime($tanggal_lahir);
    $today = new DateTime();
    return $today->diff($birthDate)->y . " Th";
}

// Fungsi untuk format tanggal Indonesia
function formatTanggal($tanggal) {
    if (empty($tanggal)) return '-';
    $bulan = array (1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $pecahkan = explode('-', $tanggal);
    return $pecahkan[2] . ' ' . $bulan[(int)$pecahkan[1]] . ' ' . $pecahkan[0];
}

// Fungsi cek login (bisa dipakai di semua halaman)
function cekLogin() {
    if (session_status() == PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../../index.php"); // Path ini disesuaikan nanti
        exit;
    }
}
?>