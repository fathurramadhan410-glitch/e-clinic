<?php
require '../../includes/auth.php';
checkRole('farmasi');
require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header"><h2>Antrian Resep Obat</h2></div>
    <p>Selamat datang, <b><?php echo $_SESSION['nama']; ?></b>. Modul farmasi dan penyerahan obat sedang dalam pengembangan.</p>
</div>
<?php require '../../includes/footer.php'; ?>