<?php
require 'config/database.php';
 $baru = password_hash('admin123', PASSWORD_DEFAULT);
 $pdo->query("UPDATE pengguna SET kata_sandi = '$baru' WHERE nama_pengguna = 'admin'");
echo "Password admin berhasil direset menjadi: admin123";
?>