<?php
require '../../includes/auth.php';
checkRole('kasir');
require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header"><h2>Tagihan & Pembayaran Pasien</h2></div>
    <p>Selamat datang, <b><?php echo $_SESSION['nama']; ?></b>. Modul kasir dan pencetakan kuitansi sedang dalam pengembangan.</p>
</div>
<?php require '../../includes/footer.php'; ?>