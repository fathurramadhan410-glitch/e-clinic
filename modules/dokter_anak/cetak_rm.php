<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Dokter Umum';

if (!isset($_GET['id_rm'])) { die("ID Rekam Medis tidak ada!"); }
 $id_rm = (int)$_GET['id_rm'];

 $stmt = $pdo->prepare("
    SELECT rm.*, p.nama, p.no_rm, p.tanggal_lahir, p.jenis_kelamin, p.alamat, k.tanggal_kunjungan,
           tv.tekanan_darah, tv.suhu, tv.nadi, tv.berat_badan, tv.tinggi_badan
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

 $qr_data = "VERIFIKASI REKAM MEDIS\nNo RM: " . $data['no_rm'] . "\nPasien: " . $data['nama'] . "\nDokter: " . $nama_user;
 $qr_data_json = json_encode($qr_data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekam Medis - <?= $data['nama'] ?></title>
    <style>
        body { font-family: "Times New Roman", Times, serif; font-size: 11pt; background: #e2e8f0; margin: 0; padding: 20px; display: flex; justify-content: center; }
        .kertas-a4 { width: 210mm; min-height: 297mm; background: white; padding: 20mm; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .header-surat { text-align: center; border-bottom: 3px solid #0f172a; padding-bottom: 10px; margin-bottom: 20px; }
        .header-surat h2 { margin: 0; font-size: 16pt; text-transform: uppercase; }
        .header-surat p { margin: 5px 0 0 0; font-size: 10pt; }
        .judul { text-align: center; font-size: 12pt; font-weight: bold; text-decoration: underline; margin-bottom: 20px; }
        .data-pasien { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .data-pasien td { padding: 4px 0; font-size: 11pt; }
        .data-pasien .label { width: 150px; }
        .section-title { font-weight: bold; font-size: 11pt; margin-top: 15px; margin-bottom: 5px; border-bottom: 1px solid #ccc; }
        .isi { font-size: 11pt; line-height: 1.5; margin-bottom: 10px; text-align: justify; }
        .ttd-area { margin-top: 50px; display: flex; justify-content: right; }
        .ttd-box { text-align: center; width: 200px; }
        .ttd-box .qr-ttd { width: 80px; height: 80px; margin: 0 auto 5px auto; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; font-size: 11pt; }
        .btn-cetak { position: fixed; bottom: 25px; right: 25px; padding: 12px 25px; background: #0f172a; color: white; border: none; border-radius: 8px; font-size: 14pt; cursor: pointer; }
        @media print { body { background: white; padding: 0; margin: 0; } .btn-cetak { display: none; } .kertas-a4 { box-shadow: none; width: 100%; min-height: auto; padding: 0; margin: 0; } @page { size: A4 portrait; margin: 15mm; } }
    </style>
</head>
<body>
    <div class="kertas-a4">
        <div class="header-surat">
            <h2>Klinik Sultan Suriansyah</h2>
            <p>Jl. Merdeka No. 123, Jakarta Selatan - Telp: (021) 1234567</p>
        </div>

        <div class="judul">REKAM MEDIS ELEKTRONIK (RME)</div>

        <table class="data-pasien">
            <tr>
                <td class="label">Nama Pasien</td><td>: <?= $data['nama'] ?></td>
                <td class="label">No. Rekam Medis</td><td>: <?= $data['no_rm'] ?></td>
            </tr>
            <tr>
                <td class="label">Tanggal Lahir</td><td>: <?= date('d-m-Y', strtotime($data['tanggal_lahir'])) ?> (<?= $usia ?>)</td>
                <td class="label">Jenis Kelamin</td><td>: <?= $data['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
            </tr>
            <tr>
                <td class="label">Tanggal Kunjungan</td><td>: <?= date('d-m-Y', strtotime($data['tanggal_kunjungan'])) ?></td>
                <td class="label">Alamat</td><td>: <?= $data['alamat'] ?></td>
            </tr>
        </table>

        <div class="section-title">Tanda Vital</div>
        <div class="isi">
            TD: <?= $data['tekanan_darah'] ?? '-' ?> mmHg | Suhu: <?= $data['suhu'] ?? '-' ?> °C | Nadi: <?= $data['nadi'] ?? '-' ?> bpm | BB: <?= $data['berat_badan'] ?? '-' ?> kg | TB: <?= $data['tinggi_badan'] ?? '-' ?> cm
        </div>

        <div class="section-title">S (Subjective) - Keluhan</div>
        <div class="isi"><?= htmlspecialchars($data['keluhan'] ?? '-') ?></div>

        <div class="section-title">O (Objective) - Pemeriksaan Fisik</div>
        <div class="isi"><?= htmlspecialchars($data['pemeriksaan_fisik'] ?? '-') ?></div>

        <div class="section-title">A (Assessment) - Diagnosa</div>
        <div class="isi"><?= htmlspecialchars($data['diagnosa'] ?? '-') ?></div>

        <div class="section-title">P (Plan) - Tatalaksana</div>
        <div class="isi"><?= htmlspecialchars($data['tatalaksana'] ?? '-') ?></div>

        <div class="section-title">Status Pasien</div>
        <div class="isi"><?= htmlspecialchars($data['status_pasien'] ?? '-') ?></div>

        <div class="ttd-area">
            <div class="ttd-box">
                <p>Dokter Pemeriksa,</p>
                <div class="qr-ttd" id="qrcode"></div>
                <div class="nama">( <?= htmlspecialchars($nama_user) ?> )</div>
            </div>
        </div>
    </div>

    <button class="btn-cetak" onclick="window.print()">🖨️ Cetak RM</button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        var qrcode = new QRCode(document.getElementById("qrcode"), {
            text: <?= $qr_data_json ?>,
            width: 80, height: 80,
            colorDark : "#000000", colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
        window.onload = function() { setTimeout(function() { window.print(); }, 1000); }
    </script>
</body>
</html>