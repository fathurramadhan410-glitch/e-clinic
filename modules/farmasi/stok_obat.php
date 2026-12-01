<?php
require '../../includes/auth.php';
checkRole('farmasi');
require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header"><h2>Manajemen Stok Obat</h2></div>
    <p>Fitur untuk melihat daftar obat yang tersedia di gudang farmasi.</p>
</div>
<?php require '../../includes/footer.php'; ?>