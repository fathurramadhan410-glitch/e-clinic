<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $id_rm = $_GET['id_rm'] ?? 0;

 $stmt = $pdo->prepare("SELECT rm.*, p.nama, p.no_rm, p.nik, p.tanggal_lahir, p.jenis_kelamin, p.alamat, k.jenis_bayar, u.nama_lengkap as nama_dokter, pol.nama_poli as poli_asal
                       FROM rekam_medis rm
                       JOIN kunjungan k ON rm.id_kunjungan = k.id
                       JOIN pasien p ON k.id_pasien = p.id
                       JOIN poliklinik pol ON k.id_poli = pol.id
                       JOIN pengguna u ON rm.id_dokter = u.id
                       WHERE rm.id = ?");
 $stmt->execute([$id_rm]);
 $data = $stmt->fetch();

if(!$data) { die("Data tidak ditemukan."); }

// Cari nama poli tujuan jika internal
 $tujuan_display = $data['rujukan_tujuan'];
if ($data['rujukan_tipe'] == 'Internal') {
    $stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
    $stmt_poli->execute([$data['rujukan_tujuan']]);
    $tujuan_display = $stmt_poli->fetchColumn();
}

 $qr_data = "SURAT RUJUKAN | Klinik Sultan Suriansyah | Dokter: {$data['nama_dokter']} | Pasien: {$data['nama']} | Tujuan: $tujuan_display";
 $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qr_data);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Surat Rujukan - <?= htmlspecialchars($data['nama']) ?></title>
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
        
        table.info { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        table.info td { padding: 5px 0; vertical-align: top; border-bottom: 1px dotted #ccc; }
        table.info .label { width: 20%; font-weight: bold; }
        table.info .dots { width: 3%; }
        
        .diagnosa-box { border: 1px solid #000; padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .diagnosa-box h4 { margin: 0 0 10px 0; font-size: 12pt; border-bottom: 1px solid #000; padding-bottom: 5px; }
        
        .signature-area { margin-top: 50px; display: flex; justify-content: flex-end; text-align: center; }
        .qr-section img { border: 1px solid #ccc; padding: 3px; background: #fff; }
        
        @media screen { body { background: #ccc; padding: 50px; } .sheet { background: white; width: 210mm; min-height: 297mm; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.2); padding: 15mm; box-sizing: border-box; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="kop-surat">
        <div class="logo"><i class="fa-solid fa-hospital"></i></div>
        <div class="text">
            <h2>Klinik Sultan Suriansyah</h2>
            <p>Jl. Tembus Mantuil Basirih Ulu RT.17 NO.01 | Telp: (0511) 000-0000</p>
        </div>
        <div class="spacer"></div>
    </div>

    <div class="title">SURAT RUJUKAN</div>

    <table class="info">
        <tr>
            <td class="label">No. Rujukan</td><td class="dots">:</td><td>RJK/<?= date('Ymd') ?>/<?= $data['id'] ?></td>
            <td class="label">Tanggal Rujuk</td><td class="dots">:</td><td><?= date('d/m/Y H:i', strtotime($data['rujukan_tanggal'])) ?></td>
        </tr>
        <tr>
            <td class="label">Ke</td><td class="dots">:</td><td colspan="3"><strong><?= htmlspecialchars($tujuan_display) ?></strong></td>
        </tr>
    </table>

    <div class="diagnosa-box">
        <h4>Data Pasien</h4>
        <table class="info">
            <tr>
                <td class="label">Nama Pasien</td><td class="dots">:</td><td><strong><?= strtoupper(htmlspecialchars($data['nama'])) ?></strong></td>
                <td class="label">No. RM</td><td class="dots">:</td><td><?= $data['no_rm'] ?></td>
            </tr>
            <tr>
                <td class="label">NIK / KTP</td><td class="dots">:</td><td><?= htmlspecialchars($data['nik']) ?></td>
                <td class="label">Jenis Kelamin</td><td class="dots">:</td><td><?= $data['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
            </tr>
            <tr>
                <td class="label">Alamat</td><td class="dots">:</td><td colspan="3"><?= htmlspecialchars($data['alamat']) ?></td>
            </tr>
            <!-- Tampilkan penjamin HANYA jika rujukan eksternal -->
            <?php if($data['rujukan_tipe'] == 'Eksternal'): ?>
            <tr>
                <td class="label">Penjamin</td><td class="dots">:</td><td colspan="3"><strong><?= htmlspecialchars($data['jenis_bayar']) ?></strong></td>
            </tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="diagnosa-box">
        <h4>Anamnesa & Diagnosa Dokter Perujuk</h4>
        <p style="margin:0; line-height:1.5;">
            <strong>Keluhan/Diagnosa:</strong><br>
            <?= nl2br(htmlspecialchars($data['rujukan_diagnosa'])) ?>
        </p>
        <br>
        <p style="margin:0; line-height:1.5;">
            <strong>Tindakan yang sudah diberikan:</strong><br>
            <?= nl2br(htmlspecialchars($data['tatalaksana'] ?? '-')) ?>
        </p>
    </div>

    <div class="signature-area">
        <div class="qr-section" style="width: 45%;">
            <p>Dokter Perujuk (<?= htmlspecialchars($data['poli_asal']) ?>),</p>
            <img src="<?= $qr_url ?>" width="90" alt="QR" style="margin: 10px auto;"><br>
            <b>( <?= htmlspecialchars($data['nama_dokter']) ?> )</b>
        </div>
    </div>
</div>
<script>window.onload = function() { window.print(); }</script>
</body>
</html>