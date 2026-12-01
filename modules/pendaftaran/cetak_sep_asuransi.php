<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $id_kunjungan = $_GET['id_kunjungan'] ?? 0;

 $stmt = $pdo->prepare("SELECT k.*, p.nama, p.no_rm, p.nik, p.tanggal_lahir, p.jenis_kelamin, p.alamat, pol.nama_poli,
                       (SELECT rm.diagnosa FROM rekam_medis rm WHERE rm.id_kunjungan IN (SELECT k2.id FROM kunjungan k2 WHERE k2.id_pasien = p.id) ORDER BY rm.id DESC LIMIT 1) as diagnosa_awal
                       FROM kunjungan k 
                       JOIN pasien p ON k.id_pasien = p.id 
                       JOIN poliklinik pol ON k.id_poli = pol.id 
                       WHERE k.id = ?");
 $stmt->execute([$id_kunjungan]);
 $data = $stmt->fetch();

if(!$data) { die("Data tidak ditemukan."); }

// PERBAIKAN: Ekstrak nama perusahaan dari data jenis_bayar
 $nama_perusahaan = $data['jenis_bayar'];
if (preg_match('~\((.*?)\)~', $nama_perusahaan, $match)) {
    // Jika formatnya "Asuransi (PT AXA Mandiri)", ambil teks di dalam kurung
    $nama_perusahaan = $match[1];
} else if ($nama_perusahaan == 'Asuransi') {
    // Jika hanya tertulis "Asuransi"
    $nama_perusahaan = 'Asuransi Swasta (Nama Perusahaan Belum Diinput)';
}

 $diagnosa = !empty($data['diagnosa_awal']) ? $data['diagnosa_awal'] : 'Kunjungan Umum (Z00.0)';

 $nama_petugas = $_SESSION['nama_lengkap'] ?? 'Petugas Pendaftaran';
 $nama_kabag = "Ir. Fathur Ramadhan. M.Kom., M.Kes., M.M.";
 $jabatan_kabag = "Kabag Penjaminan & Asuransi";

 $qr_petugas = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode("Divalidasi oleh Petugas: $nama_petugas pada " . date('d-m-Y H:i'));
 $qr_kabag = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode("Disetujui oleh: $nama_kabag");
 $qr_pasien = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode("Persetujuan Pasien: " . $data['nama'] . " RM: " . $data['no_rm']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak SEP Asuransi - <?= htmlspecialchars($data['nama']) ?></title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; margin: 0; padding: 0; }
        .kop-surat { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-surat .logo { font-size: 30pt; color: #073b61; }
        .kop-surat .text { text-align: center; flex-grow: 1; }
        .kop-surat .text h2 { margin: 0; font-size: 18pt; text-transform: uppercase; }
        .kop-surat .text p { margin: 5px 0 0 0; font-size: 10pt; }
        .kop-surat .spacer { width: 60px; }
        
        .title-area { text-align: center; margin-bottom: 20px; }
        .title-area h3 { margin: 0; font-size: 14pt; text-decoration: underline; }
        .title-area p { margin: 5px 0 0 0; font-size: 11pt; font-weight: bold; text-transform: uppercase; color: #1d4ed8; }
        
        table.info { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        table.info td { padding: 5px 0; vertical-align: top; border-bottom: 1px dotted #ccc; }
        table.info .label { width: 25%; font-weight: bold; }
        table.info .dots { width: 3%; }
        
        .rincian-box { border: 1px solid #000; padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .rincian-box h4 { margin: 0 0 10px 0; font-size: 12pt; border-bottom: 1px solid #000; padding-bottom: 5px; }
        
        .signature-area { margin-top: 40px; display: flex; justify-content: space-between; text-align: center; }
        .sig-box { width: 30%; }
        .sig-box p { margin: 0 0 5px 0; font-size: 11pt; }
        .sig-box img { width: 80px; height: 80px; margin: 5px auto; border: 1px solid #ccc; padding: 3px; background: #fff; }
        .sig-box .nama { font-weight: bold; text-decoration: underline; margin-top: 5px; font-size: 11pt; }
        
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

    <div class="title-area">
        <h3>SURAT ELIGIBILITAS PESERTA (SEP)</h3>
        <p>ASURANSI SWASTA</p>
    </div>

    <table class="info">
        <tr>
            <td class="label">No. SEP</td><td class="dots">:</td><td>ASN/<?= date('Ymd') ?>/<?= $data['id'] ?></td>
            <td class="label">Tanggal SEP</td><td class="dots">:</td><td><?= date('d/m/Y') ?></td>
        </tr>
        <tr>
            <td class="label">Perusahaan</td><td class="dots">:</td><td colspan="4"><strong><?= htmlspecialchars($nama_perusahaan) ?></strong></td>
        </tr>
    </table>

    <div class="rincian-box">
        <h4>Data Peserta</h4>
        <table class="info">
            <tr>
                <td class="label">Nama Peserta</td><td class="dots">:</td><td><strong><?= strtoupper(htmlspecialchars($data['nama'])) ?></strong></td>
                <td class="label">No. RM</td><td class="dots">:</td><td><?= $data['no_rm'] ?></td>
            </tr>
            <tr>
                <td class="label">NIK / KTP</td><td class="dots">:</td><td><?= htmlspecialchars($data['nik']) ?></td>
                <td class="label">Tgl Lahir</td><td class="dots">:</td><td><?= date('d-m-Y', strtotime($data['tanggal_lahir'])) ?></td>
            </tr>
            <tr>
                <td class="label">Jenis Kelamin</td><td class="dots">:</td><td><?= $data['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                <td class="label">Poli Tujuan</td><td class="dots">:</td><td><?= htmlspecialchars($data['nama_poli']) ?></td>
            </tr>
        </table>
    </div>

    <div class="rincian-box">
        <h4>Data Pelayanan</h4>
        <table class="info">
            <tr>
                <td class="label">Diagnosa Awal</td><td class="dots">:</td><td><strong><?= htmlspecialchars($diagnosa) ?></strong></td>
            </tr>
            <tr>
                <td class="label">Jaminan Pelayanan</td><td class="dots">:</td><td>Rawat Jalan (Tercover Asuransi)</td>
            </tr>
            <tr>
                <td class="label">Catatan</td><td class="dots">:</td><td>Pasien tidak dikenakan biaya tambahan di luar cakupan asuransi tanpa persetujuan tertulis.</td>
            </tr>
        </table>
    </div>

    <div class="signature-area">
        <div class="sig-box">
            <p>Persetujuan Pasien,</p>
            <img src="<?= $qr_pasien ?>" alt="QR Pasien">
            <div class="nama">( <?= strtoupper(htmlspecialchars($data['nama'])) ?> )</div>
        </div>
        <div class="sig-box">
            <p>Petugas Pendaftaran,</p>
            <img src="<?= $qr_petugas ?>" alt="QR Petugas">
            <div class="nama">( <?= htmlspecialchars($nama_petugas) ?> )</div>
        </div>
        <div class="sig-box">
            <p><?= $jabatan_kabag ?>,</p>
            <img src="<?= $qr_kabag ?>" alt="QR Kabag">
            <div class="nama">( <?= $nama_kabag ?> )</div>
        </div>
    </div>
</div>
<script>window.onload = function() { window.print(); }</script>
</body>
</html>