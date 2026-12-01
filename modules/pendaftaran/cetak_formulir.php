<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $id_pasien = $_GET['id'] ?? 0;
 $stmt = $pdo->prepare("SELECT * FROM pasien WHERE id = ?");
 $stmt->execute([$id_pasien]);
 $p = $stmt->fetch();

if(!$p) { die("Data tidak ditemukan."); }

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Petugas Pendaftaran';

 $qr_petugas = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode("Validasi Pendaftaran oleh: $nama_user | Tgl: " . date('d-m-Y H:i'));
 $qr_pasien = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode("Persetujuan Pasien: " . $p['nama'] . " | RM: " . $p['no_rm']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Formulir Pendaftaran - <?= htmlspecialchars($p['nama']) ?></title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; margin: 0; padding: 0; }
        .kop-surat { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-surat .logo { font-size: 30pt; color: #073b61; }
        .kop-surat .text { text-align: center; flex-grow: 1; }
        .kop-surat .text h2 { margin: 0; font-size: 18pt; text-transform: uppercase; }
        .kop-surat .text p { margin: 5px 0 0 0; font-size: 10pt; }
        .kop-surat .spacer { width: 60px; }
        
        .title { text-align: center; font-weight: bold; font-size: 14pt; margin: 20px 0; text-decoration: underline; }
        
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.info td { padding: 8px; border: 1px solid #000; vertical-align: top; }
        table.info .label { width: 25%; background: #f0f0f0; font-weight: bold; }
        
        .notes { border: 1px dashed #000; padding: 15px; border-radius: 4px; font-size: 10pt; margin-top: 20px; background: #fafafa; }
        
        .signature-area { margin-top: 50px; display: flex; justify-content: space-between; text-align: center; }
        .sig-box { width: 45%; }
        .sig-box p { margin: 0 0 5px 0; font-size: 12pt; }
        .sig-box img { width: 90px; height: 90px; margin: 10px auto; border: 1px solid #ccc; padding: 3px; background: #fff; }
        .sig-box .nama { font-weight: bold; text-decoration: underline; margin-top: 10px; font-size: 12pt; }
        
        @media screen { body { background: #ccc; padding: 50px; } .sheet { background: white; width: 210mm; min-height: 297mm; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.2); padding: 15mm; box-sizing: border-box; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="kop-surat">
        <div class="logo"><i class="fa-solid fa-hospital"></i></div>
        <div class="text">
            <h2>Klinik Sultan Suriansyah</h2>
            <p>Jl. Tembus Mantuil Basirih Ulu RT.17 NO.01 | Telp: (0511) 000-0000 | Email: info@sultansuriansyah.com</p>
        </div>
        <div class="spacer"></div>
    </div>

    <div class="title">FORMULIR PENDAFTARAN PASIEN RAWAT JALAN</div>

    <table class="info">
        <tr>
            <td class="label">No. Rekam Medis</td><td><strong><?= $p['no_rm'] ?></strong></td>
            <td class="label">Tanggal Daftar</td><td><?= date('d-m-Y', strtotime($p['created_at'])) ?></td>
        </tr>
        <tr>
            <td class="label">NIK / KTP</td><td><?= htmlspecialchars($p['nik']) ?></td>
            <td class="label">Nama Lengkap</td><td><strong><?= strtoupper(htmlspecialchars($p['nama'])) ?></strong></td>
        </tr>
        <tr>
            <td class="label">Tanggal Lahir</td><td><?= date('d-m-Y', strtotime($p['tanggal_lahir'])) ?></td>
            <td class="label">Jenis Kelamin</td><td><?= $p['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
        </tr>
        <tr>
            <td class="label">Agama</td><td><?= htmlspecialchars($p['agama'] ?? '-') ?></td>
            <td class="label">Status Pernikahan</td><td><?= htmlspecialchars($p['status_pernikahan'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="label">Pekerjaan</td><td><?= htmlspecialchars($p['pekerjaan'] ?? '-') ?></td>
            <td class="label">No. Telepon / HP</td><td><?= htmlspecialchars($p['no_telepon'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="label">Kontak Darurat</td><td colspan="3"><?= htmlspecialchars($p['kontak_darurat'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="label">Alamat Domisili</td><td colspan="3"><?= htmlspecialchars($p['alamat'] ?? '-') ?></td>
        </tr>
    </table>

    <div class="notes">
        <strong>Pernyataan:</strong><br>
        Saya, yang bertanda tangan di bawah ini, menyatakan bahwa data yang saya berikan di atas adalah benar dan dapat dipertanggungjawabkan. Saya menyetujui klinik untuk melakukan pemeriksaan, pengobatan, dan tindakan medis yang diperlukan sesuai dengan standar profesi medis.
    </div>

    <div class="signature-area">
        <div class="sig-box">
            <p>Pasien / Pengantar,</p>
            <img src="<?= $qr_pasien ?>" alt="QR Pasien">
            <div class="nama">( <?= strtoupper(htmlspecialchars($p['nama'])) ?> )</div>
        </div>
        <div class="sig-box">
            <p>Petugas Pendaftaran,</p>
            <img src="<?= $qr_petugas ?>" alt="QR Petugas">
            <div class="nama">( <?= htmlspecialchars($nama_user) ?> )</div>
        </div>
    </div>
</div>
<script>window.onload = function() { window.print(); }</script>
</body>
</html>