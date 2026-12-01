<?php
require '../../includes/auth.php';
checkRole('dokter');
require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header"><h2>Antrian Pasien Dokter</h2></div>
    <p>Selamat datang, <b><?php echo $_SESSION['nama']; ?></b>. Modul antrian pasien dan pemeriksaan sedang dalam pengembangan.</p>
</div>
<?php require '../../includes/footer.php'; ?>