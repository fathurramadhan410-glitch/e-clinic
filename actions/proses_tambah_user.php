<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../index.php"); exit; }
require '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = $_POST['nama_lengkap'];
    $nama_pengguna = $_POST['nama_pengguna'];
    $kata_sandi = password_hash($_POST['kata_sandi'], PASSWORD_DEFAULT); // Enkripsi password
    $peran = $_POST['peran'];
    
    // Cek apakah id_poli dikirim (khusus dokter/admin poli)
    $id_poli = !empty($_POST['id_poli']) ? (int)$_POST['id_poli'] : NULL;

    try {
        $stmt = $pdo->prepare("INSERT INTO pengguna (nama_lengkap, nama_pengguna, kata_sandi, peran, id_poli) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nama_lengkap, $nama_pengguna, $kata_sandi, $peran, $id_poli]);

        header("Location: ../modules/admin_user/manajemen_user.php?status=sukses");
        exit;
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            // Error jika username sudah dipakai
            header("Location: ../modules/admin_user/manajemen_user.php?status=ganda");
        } else {
            die("Error: " . $e->getMessage());
        }
    }
} else {
    header("Location: ../modules/admin_user/manajemen_user.php");
    exit;
}
?>