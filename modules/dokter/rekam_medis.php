<?php
require '../../includes/auth.php';
checkRole('dokter');
require '../../includes/header.php';
?>
<div class="card">
    <div class="card-header"><h2>Input Rekam Medis & Diagnosa ICD</h2></div>
    <p>Halaman ini akan berisi form pengisian keluhan, diagnosa kode ICD dari WHO, dan pemberian resep oleh dokter.</p>
</div>
<?php require '../../includes/footer.php'; ?>