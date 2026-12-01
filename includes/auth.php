<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Fungsi pengecekan hak akses (RBAC)
function checkRole($required_role) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] != $required_role) {
        // Jika belum login atau role salah, tendang ke login.php
        header("Location: " . getUrlPath('auth/login.php'));
        exit();
    }
}

// Helper untuk mendapatkan URL path dinamis
function getUrlPath($path) {
    $current_dir = basename(dirname($_SERVER['PHP_SELF']));
    $prefix = '';
    if ($current_dir == 'auth') $prefix = '../';
    elseif (in_array($current_dir, ['pendaftaran', 'dokter', 'ruangan', 'kasir', 'farmasi'])) $prefix = '../../';
    return $prefix . $path;
}
?>