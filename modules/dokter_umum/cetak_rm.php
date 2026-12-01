<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Dokter Umum';

if (!isset($_GET['id_rm'])) { die("ID Rekam Medis tidak ada!"); }
 $id_rm = (int)$_GET['id_rm'];

 $stmt = $pdo->prepare("
    SELECT rm.*, p.nama, p.no_rm, p.tanggal_lahir, p.jenis_kelamin, p.alamat, p.no_telepon, k.tanggal_kunjungan,
           tv.tekanan_darah, tv.suhu, tv.nadi, tv.respirasi, tv.berat_badan, tv.tinggi_badan, tv.alergi
    FROM rekam_medis rm
    JOIN kunjungan k ON rm.id_kunjungan = k.id
    JOIN pasien p ON k.id_pasien = p.id
    LEFT JOIN tanda_vital tv ON k.id = tv.id_kunjungan
    WHERE rm.id = ?
");
 $stmt->execute([$id_rm]);
 $data = $stmt->fetch();

if (!$data) { die("Data tidak ditemukan."); }
 $usia = !empty($data['tanggal_lahir']) ? (new DateTime())->diff(new DateTime($data['tanggal_lahir']))->y . " Th" : '-';
 $tgl_lahir = !empty($data['tanggal_lahir']) ? date('d-m-Y', strtotime($data['tanggal_lahir'])) : '-';

 $qr_data = "VERIFIKASI REKAM MEDIS ELEKTRONIK\nNo RM: " . $data['no_rm'] . "\nPasien: " . $data['nama'] . "\nTanggal: " . date('d-m-Y', strtotime($data['tanggal_kunjungan'])) . "\nDokter: " . $nama_user;
 $qr_data_json = json_encode($qr_data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekam Medis - <?= $data['nama'] ?></title>
    <style>
        body { font-family: "Times New Roman", Times, serif; font-size: 12pt; background: #e2e8f0; margin: 0; padding: 20px; display: flex; justify-content: center; }
        .kertas-a4 { width: 210mm; min-height: 297mm; background: white; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.1); padding: 20mm 25mm; }
        
        .header-surat { display: flex; justify-content: space-between; border-bottom: 3px solid #0f172a; padding-bottom: 15px; margin-bottom: 20px; }
        .header-left h2 { margin: 0; font-size: 18pt; text-transform: uppercase; }
        .header-left p { margin: 5px 0 0 0; font-size: 11pt; }
        .header-right { text-align: right; font-size: 11pt; border-left: 2px solid #0f172a; padding-left: 15px; }
        .header-right h3 { margin: 0 0 5px 0; font-size: 14pt; text-transform: uppercase; }

        .judul-rm { text-align: center; font-size: 13pt; font-weight: bold; text-decoration: underline; margin-bottom: 25px; text-transform: uppercase; }

        table.data-pasien { width: 100%; border-collapse: collapse; margin-bottom: 25px; border: 1px solid #000; }
        table.data-pasien td { padding: 8px 10px; border: 1px solid #000; font-size: 11pt; }
        table.data-pasien .label { background: #f1f5f9; font-weight: bold; width: 15%; }
        
        .section-title { font-weight: bold; font-size: 12pt; margin-top: 15px; margin-bottom: 5px; border-bottom: 1px solid #000; padding-bottom: 3px; text-transform: uppercase; }
        .isi-text { font-size: 12pt; line-height: 1.6; margin-bottom: 15px; text-align: justify; padding: 0 5px; }
        
        .ttd-area { margin-top: 60px; display: flex; justify-content: right; }
        .ttd-box { text-align: center; width: 250px; }
        .ttd-box p { margin: 0 0 60px 0; font-size: 12pt; }
        .ttd-box .qr-ttd { width: 90px; height: 90px; margin: 0 auto 5px auto; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; font-size: 12pt; }
        .ttd-box .sip { font-size: 10pt; }

        .btn-cetak { position: fixed; bottom: 25px; right: 25px; padding: 12px 25px; background: #0f172a; color: white; border: none; border-radius: 8px; font-size: 14pt; cursor: pointer; font-family: sans-serif; }
        @media print { body { background: white; padding: 0; margin: 0; } .btn-cetak { display: none; } .kertas-a4 { box-shadow: none; width: 100%; min-height: auto; padding: 0; margin: 0; } @page { size: A4 portrait; margin: 20mm 25mm; } }
    </style>
</head>
<body>
    <div class="kertas-a4">
        <div class="header-surat">
            <div class="header-left">
                <h2>Klinik Sultan Suriansyah</h2>
                <p>Jl. Merdeka No. 123, Jakarta Selatan - Telp: (021) 1234567</p>
                <p>Email: info@kliniksehatsentosa.com</p>
            </div>
            <div class="header-right">
                <h3>Rekam Medis<br>Elektronik</h3>
                <p>No. RM: <?= $data['no_rm'] ?><br>Tgl Kunjungan: <?= date('d-m-Y', strtotime($data['tanggal_kunjungan'])) ?></p>
            </div>
        </div>

        <div class="judul-rm">Catatan Perkembangan Pasien (SOAP)</div>

        <table class="data-pasien">
            <tr>
                <td class="label">Nama Pasien</td><td>: <?= $data['nama'] ?></td>
                <td class="label">Tgl Lahir / Usia</td><td>: <?= $tgl_lahir ?> / <?= $usia ?></td>
            </tr>
            <tr>
                <td class="label">Jenis Kelamin</td><td>: <?= $data['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                <td class="label">Gol. Darah</td><td>: -</td>
            </tr>
            <tr>
                <td class="label">Alamat</td><td colspan="3">: <?= htmlspecialchars($data['alamat'] ?? '-') ?></td>
            </tr>
        </table>

        <div class="section-title">Anamnesa & Tanda Vital (Subjective & Objective)</div>
        <div class="isi-text">
            <strong>Keluhan Utama:</strong> <?= htmlspecialchars($data['keluhan'] ?? '-') ?><br><br>
            <strong>Tanda Vital:</strong><br>
            Tekanan Darah: <?= $data['tekanan_darah'] ?? '-' ?> mmHg | Nadi: <?= $data['nadi'] ?? '-' ?> x/menit<br>
            Suhu Tubuh: <?= $data['suhu'] ?? '-' ?> °C | Respirasi: <?= $data['respirasi'] ?? '-' ?> x/menit<br>
            Berat Badan: <?= $data['berat_badan'] ?? '-' ?> kg | Tinggi Badan: <?= $data['tinggi_badan'] ?? '-' ?> cm<br>
            <span style="color: #dc2626; font-weight: bold;">Alergi: <?= htmlspecialchars($data['alergi'] ?? 'Tidak ada') ?></span>
        </div>

        <div class="section-title">Pemeriksaan Fisik (Objective)</div>
        <div class="isi-text">
            <?= htmlspecialchars($data['pemeriksaan_fisik'] ?? '-') ?>
        </div>

        <div class="section-title">Diagnosa (Assessment)</div>
        <div class="isi-text">
            <?= htmlspecialchars($data['diagnosa'] ?? '-') ?>
        </div>

        <div class="section-title">Tatalaksana & Rencana (Plan)</div>
        <div class="isi-text">
            <?= htmlspecialchars($data['tatalaksana'] ?? '-') ?>
        </div>

        <div class="section-title">Status Akhir Pasien</div>
        <div class="isi-text">
            Pasien dinyatakan: <strong><?= htmlspecialchars($data['status_pasien'] ?? '-') ?></strong>
        </div>

        <div class="ttd-area">
            <div class="ttd-box">
                <p>Dokter Pemeriksa,</p>
                <div class="qr-ttd" id="qrcode"></div>
                <div class="nama">( <?= htmlspecialchars($nama_user) ?> )</div>
                <div class="sip">Dokter Umum</div>
            </div>
        </div>
    </div>

    <button class="btn-cetak" onclick="window.print()">🖨️ Cetak RM</button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        var qrcode = new QRCode(document.getElementById("qrcode"), {
            text: <?= $qr_data_json ?>,
            width: 90, height: 90,
            colorDark : "#000000", colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
        window.onload = function() { setTimeout(function() { window.print(); }, 1000); }
    </script>
</body>
</html>