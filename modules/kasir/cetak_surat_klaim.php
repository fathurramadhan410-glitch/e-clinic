<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $tipe = $_GET['tipe'] ?? 'BPJS';
 $perusahaan = $_GET['perusahaan'] ?? '';

// Tentukan target query dan teks surat
if ($tipe == 'BPJS') {
    $query_condition = "t.metode_pembayaran = 'BPJS'";
    $tujuan_surat = "PT ASPIDI (BPJS Kesehatan)";
    $alamat_tujuan = "Jl. Letjen Suprapto No.20, Jakarta Pusat";
} else {
    $query_condition = "t.metode_pembayaran LIKE ?";
    $tujuan_surat = $perusahaan;
    $alamat_tujuan = "Jakarta"; // Alamat bisa disesuaikan
}

// Ambil data transaksi + rekam medis
 $sql = "SELECT t.*, p.nama as nama_pasien, p.no_rm, k.jenis_bayar, u.nama_lengkap as nama_dokter, rm.diagnosa
        FROM transaksi t 
        JOIN kunjungan k ON t.id_kunjungan = k.id 
        JOIN pasien p ON k.id_pasien = p.id 
        LEFT JOIN rekam_medis rm ON k.id = rm.id_kunjungan 
        LEFT JOIN pengguna u ON rm.id_dokter = u.id 
        WHERE DATE(t.tanggal) = CURDATE() AND $query_condition 
        ORDER BY t.id ASC";

 $stmt = $pdo->prepare($sql);
if ($tipe == 'Asuransi') {
    $stmt->execute(["Asuransi (" . $perusahaan . ")%"]);
} else {
    $stmt->execute();
}
 $data = $stmt->fetchAll();

 $total_klaim = 0;
foreach($data as $d) { $total_klaim += $d['total_tagihan']; }

 $nama_klinik = "Klinik Sultan Suriansyah";
 $nama_petugas = $_SESSION['nama_lengkap'] ?? 'Manajer Keuangan';
 $no_surat = "KSR/KLAIM/" . date('Ym') . "/" . count($data);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Surat Pengajuan Klaim <?= strtoupper($tipe) ?></title>
    <style>
        @page { size: A4; margin: 20mm 20mm 15mm 20mm; }
        body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; margin: 0; padding: 0; line-height: 1.5; }
        .kop { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px double #000; padding-bottom: 15px; margin-bottom: 20px; }
        .kop .logo { font-size: 36pt; color: #073b61; }
        .kop .text { text-align: center; flex-grow: 1; }
        .kop .text h2 { margin: 0; font-size: 20pt; text-transform: uppercase; line-height: 1.2; }
        .kop .text p { margin: 5px 0 0 0; font-size: 10pt; }
        .kop .spacer { width: 80px; }
        
        .surat-header { width: 100%; margin-bottom: 25px; }
        .surat-header table { width: 100%; }
        .surat-header td { padding: 2px 0; vertical-align: top; }
        .surat-header .label { width: 80px; }
        
        .judul { text-align: center; font-weight: bold; font-size: 14pt; text-decoration: underline; margin: 30px 0 20px 0; }
        .isi-surat { text-align: justify; }
        .isi-surat p { margin-bottom: 15px; }
        
        table.lampiran { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table.lampiran th { background: #073b61; color: #fff; border: 1px solid #000; padding: 8px; font-size: 11pt; text-align: center; }
        table.lampiran td { border: 1px solid #000; padding: 8px; font-size: 11pt; vertical-align: top; }
        table.lampiran td.center { text-align: center; }
        table.lampiran td.right { text-align: right; }
        .total-lampiran { font-weight: bold; background: #f0f0f0; }
        
        .ttd-area { margin-top: 40px; display: flex; justify-content: space-between; text-align: center; }
        .ttd-box { width: 45%; }
        .ttd-box p { margin: 0 0 50px 0; font-size: 12pt; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; font-size: 12pt; }
        
        .page-break { page-break-before: always; }
        
        @media screen { body { background: #ccc; padding: 50px; } .sheet { background: white; width: 210mm; min-height: 297mm; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.2); padding: 20mm; box-sizing: border-box; } }
    </style>
</head>
<body>
<div class="sheet">
    <!-- KOP SURAT -->
    <div class="kop">
        <div class="logo"><i class="fa-solid fa-hospital"></i></div>
        <div class="text">
            <h2>Klinik Sultan Suriansyah</h2>
            <p>Jl. Tembus Mantuil Basirih Ulu RT.17 NO.01 Banjarmasin<br>Telp: (0511) 000-0000 | Email: info@sultansuriansyah.com</p>
        </div>
        <div class="spacer"></div>
    </div>

    <!-- KEPALA SURAT -->
    <div class="surat-header">
        <table>
            <tr><td class="label">Nomor</td><td>: <?= $no_surat ?></td><td style="text-align: right; width: 30%;">Banjarmasin, <?= date('d F Y') ?></td></tr>
            <tr><td class="label">Lampiran</td><td>: 1 (Satu) Berkas Daftar Ketetapan Biaya</td><td></td></tr>
            <tr><td class="label">Perihal</td><td>: <strong>Pengajuan Klaim Biaya Pelayanan Kesehatan</strong></td><td></td></tr>
        </table>
    </div>

    <p>Kepada Yth.,<br>
    <strong><?= $tujuan_surat ?></strong><br>
    <?= $alamat_tujuan ?>
    </p>

    <div class="judul">SURAT PENGAJUAN KLAIM BIAYA PELAYANAN KESEHATAN</div>

    <div class="isi-surat">
        <p>Dengan hormat,</p>
        <p>Bersama surat ini, kami sampaikan rincian biaya pelayanan kesehatan bagi peserta <?= $tipe ?> yang mendapatkan pelayanan medis di <?= $nama_klinik ?> pada tanggal <?= date('d F Y') ?>. Terdapat <strong><?= count($data) ?> (<?= terbilang(count($data)) ?>)</strong> pasien yang terdaftar dalam daftar klaim dengan total nilai sebesar <strong>Rp <?= number_format($total_klaim, 0, ',', '.') ?> (<?= terbilang($total_klaim) ?> Rupiah)</strong>.</p>
        
        <p>Sebagai bahan verifikasi, kami lampirkan daftar nama pasien beserta rincian biaya, diagnosa, dan Dokter Penanggung Jawab Pelayanan Pasien (DPJP). Demi kelancaran proses pencairan klaim, kami mohon kiranya dapat dilakukan verifikasi dan pembayaran secepatnya.</p>
        
        <p>Atas perhatian dan kerja sama yang baik, kami ucapkan terima kasih.</p>
    </div>

    <div class="ttd-area">
        <div class="ttd-box">
            <p>Hormat Kami,<br><?= $nama_klinik ?></p>
            <div class="nama">( <?= $nama_petugas ?> )</div>
            <p style="font-size: 10pt; margin-top: 5px;">Manajer Keuangan</p>
        </div>
        <div class="ttd-box">
            <!-- Disetujui Pihak Asuransi (Kosong untuk ditanda tangani manual) -->
            <p>Disetujui,<br><?= $tujuan_surat ?></p>
            <div class="nama">( ......................... )</div>
        </div>
    </div>

    <!-- HALAMAN 2: LAMPIRAN -->
    <div class="page-break"></div>
    <div class="kop">
        <div class="logo"><i class="fa-solid fa-hospital"></i></div>
        <div class="text">
            <h2>Klinik Sultan Suriansyah</h2>
            <p>Jl. Tembus Mantuil Basirih Ulu RT.17 NO.01 Banjarmasin<br>Telp: (0511) 000-0000 | Email: info@sultansuriansyah.com</p>
        </div>
        <div class="spacer"></div>
    </div>

    <div class="judul">LAMPIRAN DAFTAR KETETAPAN BIAYA PASIEN</div>
    <p style="margin-bottom: 15px;">Penjamin: <strong><?= $tujuan_surat ?></strong> | Tanggal Pelayanan: <strong><?= date('d F Y') ?></strong></p>

    <table class="lampiran">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th>Nama Pasien</th>
                <th>No. RM</th>
                <th>DPJP</th>
                <th>Diagnosa</th>
                <th style="width: 15%;">Biaya (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($data) > 0): $no = 1; foreach($data as $d): ?>
            <tr>
                <td class="center"><?= $no++ ?></td>
                <td><?= htmlspecialchars($d['nama_pasien']) ?></td>
                <td class="center"><?= $d['no_rm'] ?></td>
                <td><?= htmlspecialchars($d['nama_dokter'] ?? '-') ?></td>
                <td><?= htmlspecialchars($d['diagnosa'] ?? '-') ?></td>
                <td class="right"><?= number_format($d['total_tagihan'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="6" style="text-align:center;">Tidak ada data pasien untuk klaim ini.</td></tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="total-lampiran">
                <td colspan="5" style="text-align: right;">TOTAL KLAIM</td>
                <td class="right">Rp <?= number_format($total_klaim, 0, ',', '.') ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="ttd-area" style="margin-top: 60px;">
        <div class="ttd-box">
            <p>Mengetahui,<br>Directur <?= $nama_klinik ?></p>
            <div class="nama">( dr. H. Sultan Suriansyah, Sp.PD )</div>
        </div>
        <div class="ttd-box">
            <p>Dibuat Oleh,<br>Manajer Keuangan</p>
            <div class="nama">( <?= $nama_petugas ?> )</div>
        </div>
    </div>
</div>
<script>window.onload = function() { window.print(); }</script>
</body>
</html>
<?php
// Fungsi Terbilang sederhana untuk format surat
function terbilang($x) {
    $abil = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
    if ($x < 12) return " " . $abil[$x];
    elseif ($x < 20) return terbilang($x - 10) . " belas";
    elseif ($x < 100) return terbilang($x / 10) . " puluh" . terbilang($x % 10);
    elseif ($x < 200) return " seratus" . terbilang($x - 100);
    elseif ($x < 1000) return terbilang($x / 100) . " ratus" . terbilang($x % 100);
    elseif ($x < 2000) return " seribu" . terbilang($x - 1000);
    elseif ($x < 1000000) return terbilang($x / 1000) . " ribu" . terbilang($x % 1000);
    elseif ($x < 1000000000) return terbilang($x / 1000000) . " juta" . terbilang($x % 1000000);
}
?>