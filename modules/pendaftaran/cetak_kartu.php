<?php
require '../../config/database.php';
require '../../includes/function.php';
session_start();

 $id = $_GET['id'];
 $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
 $stmt->execute([$id]);
 $p = $stmt->fetch();

if(!$p) { die("Data tidak ditemukan"); }

 $qr_data = "http://localhost/e-clinic/verify.php?rm=" . urlencode($p['no_rm']);
 $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qr_data);
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        @page { size: A4; margin: 25mm; }
        body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; }
        .header-print { text-align: center; border-bottom: 3px double black; padding-bottom: 15px; margin-bottom: 30px; }
        .header-print h2 { margin: 0; font-size: 18pt; }
        .header-print p { margin: 5px 0 0 0; font-size: 11pt; }
        .title { font-weight: bold; text-align: center; font-size: 14pt; margin: 30px 0; text-decoration: underline; }
        .tgl { text-align: right; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px 0; vertical-align: top; }
        td:first-child { width: 35%; font-weight: bold; }
        .signature-area { margin-top: 60px; display: flex; justify-content: flex-end; text-align: center; }
        .qr-section img { border: 1px solid #ccc; padding: 5px; background: #fff; }
        @media screen { body { background: #ccc; padding: 50px; } .sheet { background: white; width: 210mm; min-height: 297mm; padding: 25mm; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.2);} }
    </style>
</head>
<body>
<div class="sheet">
    <div class="header-print">
        <h2>KLINIK PRATAMA RAMADAN</h2>
        <p>Jalan Tembus Mantuil Basirih Hulu, RT 17, Nomor 53</p>
    </div>

    <div class="tgl">Banjarmasin, <?php echo formatTanggal(date('Y-m-d')); ?></div>

    <div class="title">KARTU PENDAFTARAN PASIEN & SEP</div>

    <table>
        <tr><td>Nomor Rekam Medis</td><td>: <?php echo $p['no_rm']; ?></td></tr>
        <tr><td>NIK</td><td>: <?php echo $p['nik']; ?></td></tr>
        <tr><td>Nama Lengkap</td><td>: <?php echo $p['nama']; ?></td></tr>
        <tr><td>Alamat</td><td>: <?php echo $p['alamat']; ?></td></tr>
        <tr><td>Penjamin</td><td>: <?php echo $p['penjamin']; ?></td></tr>
    </table>

    <div class="signature-area">
        <div class="qr-section">
            <img src="<?php echo $qr_url; ?>" alt="QR Code" width="100"><br>
            <small>Tanda Tangan Elektronik</small><br>
            <b><?php echo $_SESSION['nama']; ?></b><br>
            <small>(<?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?>)</small>
        </div>
    </div>
</div>
<script>
    window.onload = function() { window.print(); }
</script>
</body>
</html>