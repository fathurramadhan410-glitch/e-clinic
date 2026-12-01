<?php
require '../../includes/auth.php';
checkRole('dokter');
require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header"><h2>Buat Surat Keterangan Dokter</h2></div>
    <p>Fitur untuk membuat Surat Sakit, Surat Sehat, atau Surat Rujukan yang dilengkapi tanda tangan digital QR Code.</p>
</div>
<?php require '../../includes/footer.php'; ?>