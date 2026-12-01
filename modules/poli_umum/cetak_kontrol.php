<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Petugas Poliklinik';

if (!isset($_GET['id_kunjungan'])) { die("ID Kunjungan tidak ada!"); }
 $id_kunjungan = (int)$_GET['id_kunjungan'];

 $stmt = $pdo->prepare("
    SELECT k.*, p.nama, p.no_rm, p.jenis_kelamin, p.tanggal_lahir, pol.nama_poli 
    FROM kunjungan k 
    JOIN pasien p ON k.id_pasien = p.id 
    JOIN poliklinik pol ON k.id_poli = pol.id 
    WHERE k.id = ?
");
 $stmt->execute([$id_kunjungan]);
 $data = $stmt->fetch();

if (!$data) { die("Data tidak ditemukan."); }

 $tgl_kontrol = date('Y-m-d', strtotime('+7 days'));
 $qr_data = "VERIFIKASI SURAT KONTROL\nNo RM: " . $data['no_rm'] . "\nPasien: " . $data['nama'] . "\nKontrol: " . date('d-m-Y', strtotime($tgl_kontrol));
 $qr_data_json = json_encode($qr_data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Kontrol - <?= $data['nama'] ?></title>
    <style>
        body { font-family: "Times New Roman", Times, serif; font-size: 11pt; background: #e2e8f0; margin: 0; padding: 20px; display: flex; justify-content: center; }
        .kertas-a5 { width: 148mm; min-height: 210mm; background: white; padding: 15mm; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .header-surat { text-align: center; border-bottom: 3px solid #0f172a; padding-bottom: 10px; margin-bottom: 30px; }
        .header-surat h2 { margin: 0; font-size: 16pt; text-transform: uppercase; }
        .header-surat h3 { margin: 0; font-size: 14pt; font-weight: normal; }
        .header-surat p { margin: 5px 0 0 0; font-size: 10pt; }
        .judul { text-align: center; font-size: 12pt; font-weight: bold; text-decoration: underline; margin-bottom: 25px; }
        .isi-surat { font-size: 11pt; line-height: 1.6; text-align: justify; }
        .isi-surat table { width: 100%; }
        .isi-surat td { padding: 2px 0; vertical-align: top; }
        .isi-surat .label { width: 150px; }
        .ttd-area { margin-top: 50px; display: flex; justify-content: space-between; }
        .ttd-box { text-align: center; width: 45%; }
        .ttd-box .qr-ttd { width: 80px; height: 80px; margin: 0 auto 5px auto; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; font-size: 11pt; }
        .btn-cetak { position: fixed; bottom: 25px; right: 25px; padding: 12px 25px; background: #0f172a; color: white; border: none; border-radius: 8px; font-size: 14pt; cursor: pointer; }
        @media print { body { background: white; padding: 0; margin: 0; } .btn-cetak { display: none; } .kertas-a5 { box-shadow: none; width: 100%; min-height: auto; padding: 0; margin: 0; } @page { size: A5 portrait; margin: 10mm; } }
    </style>
</head>
<body>
    <div class="kertas-a5">
        <div class="header-surat">
            <h2>Klinik Sultan Suriansyah</h2>
            <h3>Surat Rencana Kontrol</h3>
            <p>Jl. Tembus Mantuil, Bairih Ulu - Telp: (021) 1234567</p>
        </div>

        <div class="isi-surat">
            <p>Membuktikan bahwa pasien di bawah ini:</p>
            <table style="margin: 10px 0 20px 0;">
                <tr><td class="label">Nama Pasien</td><td>: <?= $data['nama'] ?></td></tr>
                <tr><td class="label">No. Rekam Medis</td><td>: <?= $data['no_rm'] ?></td></tr>
                <tr><td class="label">Jenis Kelamin</td><td>: <?= $data['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
                <tr><td class="label">Poli Tujuan</td><td>: <?= $data['nama_poli'] ?></td></tr>
            </table>
            <p>
                Telah diperiksa dan menjalani pengobatan di Klinik Sehat Sentosa. Atas pertimbangan medis, pasien disarankan untuk melakukan pemeriksaan kontrol kembali pada:
            </p>
            <p style="text-align: center; font-size: 13pt; font-weight: bold; margin: 20px 0;">
                <?= date('d F Y', strtotime($tgl_kontrol)) ?>
            </p>
            <p>
                Demi kelancaran pelayanan, mohon pasien membawa kartu identitas, kartu berobat (BPJS/Asuransi), serta surat kontrol ini pada saat kunjungan kontrol.
            </p>
        </div>

        <div class="ttd-area">
            <div class="ttd-box">
                <p>Tanggal Cetak</p>
                <p>Jakarta, <?= date('d F Y') ?></p>
            </div>
            <div class="ttd-box">
                <p>Petugas Poliklinik Umum</p>
                <div class="qr-ttd" id="qrcode"></div>
                <div class="nama">( <?= htmlspecialchars($nama_user) ?> )</div>
            </div>
        </div>
    </div>

    <button class="btn-cetak" onclick="window.print()">🖨️ Cetak Surat</button>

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