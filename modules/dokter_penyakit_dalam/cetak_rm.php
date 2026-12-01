<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $id_rm = $_GET['id_rm'] ?? 0;

 $stmt = $pdo->prepare("SELECT rm.*, p.nama, p.no_rm, p.tanggal_lahir, p.jenis_kelamin, k.tanggal_kunjungan, pol.nama_poli, u.nama_lengkap as nama_dokter
                       FROM rekam_medis rm
                       JOIN kunjungan k ON rm.id_kunjungan = k.id
                       JOIN pasien p ON k.id_pasien = p.id
                       JOIN poliklinik pol ON k.id_poli = pol.id
                       JOIN pengguna u ON rm.id_dokter = u.id
                       WHERE rm.id = ?");
 $stmt->execute([$id_rm]);
 $data = $stmt->fetch();

if(!$data) { die("Data tidak ditemukan."); }

 $qr_data = "Rekam Medis | Klinik Pratama Ramadan | Dokter: {$data['nama_dokter']} | Pasien: {$data['nama']} | RM: {$data['no_rm']}";
 $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qr_data);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Rekam Medis</title>
    <style>
        @page { size: A4; margin: 15mm; } /* Margin dikurangi agar muat 1 halaman */
        body { font-family: "Times New Roman", serif; font-size: 11pt; color: #000; margin: 0; padding: 0; }
        .kop-surat { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-surat h2 { margin: 0; font-size: 18pt; text-transform: uppercase; }
        .kop-surat p { margin: 5px 0 0 0; font-size: 10pt; }
        .title { text-align: center; font-weight: bold; font-size: 14pt; margin: 15px 0; text-decoration: underline; }
        table.info { width: 100%; margin-bottom: 15px; }
        table.info td { padding: 3px 0; vertical-align: top; }
        table.info .label { width: 20%; }
        table.info .dots { width: 3%; }
        
        .soap-box { border: 1px solid #000; padding: 10px; margin-bottom: 8px; border-radius: 4px; }
        .soap-box h4 { margin: 0 0 5px 0; font-size: 11pt; border-bottom: 1px solid #ccc; padding-bottom: 3px; }
        .soap-box p { margin: 0; font-size: 11pt; }
        
        .signature-area { margin-top: 25px; display: flex; justify-content: flex-end; text-align: center; }
        .qr-section img { border: 1px solid #ccc; padding: 3px; background: #fff; }
        
        @media screen { body { background: #ccc; padding: 50px; } .sheet { background: white; width: 210mm; min-height: 297mm; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.2); padding: 15mm;} }
    </style>
</head>
<body>
<div class="sheet">
    <div class="kop-surat">
        <h2>Klinik Sultan Suriansyah</h2>
        <p>Jalan Tembus Mantuil Basirih Hulu, RT 17, Nomor 53 | Telp: (0511) 000-0000</p>
    </div>

    <div class="title">REKAM MEDIS PASIEN (SOAP)</div>

    <table class="info">
        <tr>
            <td class="label">Nama Pasien</td><td class="dots">:</td><td><strong><?= strtoupper($data['nama']) ?></strong></td>
            <td class="label">No. RM</td><td class="dots">:</td><td><?= $data['no_rm'] ?></td>
        </tr>
        <tr>
            <td class="label">Tgl Kunjungan</td><td class="dots">:</td><td><?= date('d-m-Y', strtotime($data['tanggal_kunjungan'])) ?></td>
            <td class="label">Dokter</td><td class="dots">:</td><td><?= $data['nama_dokter'] ?></td>
        </tr>
    </table>

    <div class="soap-box">
        <h4>S (Subjective) - Keluhan</h4>
        <p><?= nl2br(htmlspecialchars($data['keluhan'] ?? '-')) ?></p>
    </div>
    <div class="soap-box">
        <h4>O (Objective) - Pemeriksaan Fisik</h4>
        <p><?= nl2br(htmlspecialchars($data['pemeriksaan_fisik'] ?? '-')) ?></p>
    </div>
    <div class="soap-box">
        <h4>A (Assessment) - Diagnosa</h4>
        <p><?= nl2br(htmlspecialchars($data['diagnosa'] ?? '-')) ?></p>
    </div>
    <div class="soap-box">
        <h4>P (Plan) - Tatalaksana</h4>
        <p><?= nl2br(htmlspecialchars($data['tatalaksana'] ?? '-')) ?></p>
    </div>

    <div class="signature-area">
        <div class="qr-section">
            <p style="margin-bottom: 5px;"><?= date('d F Y') ?></p>
            <p style="margin-bottom: 10px;">Dokter Pemeriksa,</p>
            <img src="<?= $qr_url ?>" width="90" alt="QR"><br>
            <b>( <?= $data['nama_dokter'] ?> )</b>
        </div>
    </div>
</div>
<script>window.onload = function() { window.print(); }</script>
</body>
</html>