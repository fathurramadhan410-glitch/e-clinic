<?php
// Ubah 'dokter' sesuai dengan nama folder/role modulnya (misal: 'kasir', 'farmasi')
require '../../includes/auth.php';
checkRole('dokter'); 
require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Dashboard <?php echo ucfirst($_SESSION['role']); ?></h2>
    </div>
    <p style="color:#6b7280; line-height: 1.6;">Selamat datang, <b><?php echo $_SESSION['nama']; ?></b>. 
    Modul ini sedang dalam tahap pengembangan. Silakan kembali ke menu ini nanti untuk mengakses fitur-fitur profesional yang telah disesuaikan untuk peran Anda.</p>
</div>
<?php require '../../includes/footer.php'; ?>