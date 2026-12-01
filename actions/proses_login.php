<?php
session_start();
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        header("Location: ../login.php?error=empty");
        exit();
    }

    // Ambil data user berdasarkan nama_pengguna
    $stmt = $pdo->prepare("SELECT * FROM pengguna WHERE nama_pengguna = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Verifikasi kata_sandi
    if ($user && password_verify($password, $user['kata_sandi'])) {
        
        // Simpan data penting ke session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['peran'];
        $_SESSION['id_poli'] = $user['id_poli'];

        // Tentukan tujuan dashboard (relative path dari login.php)
        $redirect_url = 'dashboard.php'; // Default
        
        if ($user['peran'] == 'admin_pendaftaran') {
            $redirect_url = 'modules/pendaftaran/pendaftaran_baru.php';
        } elseif ($user['peran'] == 'dokter') {
            $folder_dokter = 'dokter_umum';
            if ($user['id_poli'] == 2) $folder_dokter = 'dokter_gigi';
            elseif ($user['id_poli'] == 3) $folder_dokter = 'dokter_anak';
            elseif ($user['id_poli'] == 4) $folder_dokter = 'dokter_penyakit_dalam';
            $redirect_url = "modules/$folder_dokter/daftar_pasien.php";
        } elseif ($user['peran'] == 'kasir') {
            $redirect_url = 'modules/kasir/antrean_bayar.php';
        } elseif ($user['peran'] == 'farmasi') {
            $redirect_url = 'modules/farmasi/antrean_resep.php';
        } elseif ($user['peran'] == 'admin_poli') {
            $folder_poli = 'poli_umum';
            if ($user['id_poli'] == 2) $folder_poli = 'poli_gigi';
            elseif ($user['id_poli'] == 3) $folder_poli = 'poli_anak';
            elseif ($user['id_poli'] == 4) $folder_poli = 'poli_penyakit_dalam';
            $redirect_url = "modules/$folder_poli/antrean_poli.php";
        } elseif ($user['peran'] == 'admin_user') {
            $redirect_url = 'modules/admin_user/manajemen_user.php';
        }

        // Kembalikan ke login.php dengan status sukses dan URL tujuan
        header("Location: ../login.php?status=success&redirect=" . urlencode($redirect_url));
        exit();

    } else {
        // Jika password salah atau user tidak ditemukan
        header("Location: ../login.php?error=invalid");
        exit();
    }
} else {
    header("Location: ../login.php");
    exit();
}
?>