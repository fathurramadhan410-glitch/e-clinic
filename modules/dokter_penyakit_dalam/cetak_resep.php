<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $id_kunjungan = $_GET['id_kunjungan'] ?? 0;

// Ambil data kunjungan & pasien
 $stmt_kunj = $pdo->prepare("SELECT k.*, p.nama, p.no_rm, p.tanggal_lahir, p.jenis_kelamin, pol.nama_poli, u.nama_lengkap as nama_dokter
                            FROM kunjungan k 
                            JOIN pasien p ON k.id_pasien = p.id 
                            JOIN poliklinik pol ON k.id_poli = pol.id
                            JOIN pengguna u ON k.id_dokter = u.id
                            WHERE k.id = ?");
 $stmt_kunj->execute([$id_kunjungan]);
 $data = $stmt_kunj->fetch();

if(!$data) { die("Data tidak ditemukan."); }

// PERBAIKAN: JOIN ke tabel obat untuk mengambil nama_obat dan dosis
 $stmt_resep = $pdo->prepare("SELECT ro.*, o.nama_obat, o.dosis 
                             FROM resep_obat ro 
                             JOIN obat o ON ro.id_obat = o.id 
                             WHERE ro.id_kunjungan = ?");
 $stmt_resep->execute([$id_kunjungan]);
 $resep_list = $stmt_resep->fetchAll();

// Ambil catatan dokter dari rekam medis
 $stmt_rm = $pdo->prepare("SELECT catatan_resep FROM rekam_medis WHERE id_kunjungan = ?");
 $stmt_rm->execute([$id_kunjungan]);
 $rm = $stmt_rm->fetch();

 $qr_data = "Resep Elektronik | Klinik Pratama Ramadan | Dokter: {$data['nama_dokter']} | Pasien: {$data['nama']} | Tgl: ".date('d/m/Y');
 $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qr_data);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Cetak Resep Elektronik</title>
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
        
        table.resep { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.resep th { background: #f0f0f0; border: 1px solid #000; padding: 8px; text-align: center; font-size: 11pt; }
        table.resep td { border: 1px solid #000; padding: 8px; vertical-align: top; font-size: 11pt; }
        table.resep td.center { text-align: center; }
        
        .catatan-box { border: 1px dashed #000; padding: 10px; border-radius: 4px; margin-top: 15px; background: #fafafa; }
        .signature-area { margin-top: 30px; display: flex; justify-content: space-between; }
        .qr-section { text-align: center; }
        .qr-section img { border: 1px solid #ccc; padding: 3px; background: #fff; }
        
        @media screen { body { background: #ccc; padding: 50px; } .sheet { background: white; width: 210mm; min-height: 297mm; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.2); padding: 15mm;} }
    </style>
</head>
<body>
<div class="sheet">
    <div class="kop-surat">
        <h2>Klinik Sultan Suriansyah </h2>
        <p>Jalan Tembus Mantuil Basirih Hulu, RT 17, Nomor 53 | Telp: (0511) 000-0000</p>
    </div>

    <div class="title">RESEP ELEKTRONIK</div>

    <table class="info">
        <tr>
            <td class="label">Tanggal</td><td class="dots">:</td><td><?= date('d F Y') ?></td>
            <td class="label">No. RM</td><td class="dots">:</td><td><?= $data['no_rm'] ?></td>
        </tr>
        <tr>
            <td class="label">Nama Pasien</td><td class="dots">:</td><td><?= strtoupper($data['nama']) ?></td>
            <td class="label">Dokter</td><td class="dots">:</td><td><?= $data['nama_dokter'] ?></td>
        </tr>
    </table>

    <table class="resep">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th>Nama Obat & Dosis</th>
                <th style="width: 15%;">Jumlah</th>
                <th style="width: 25%;">Aturan Pakai</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($resep_list) > 0): ?>
                <?php $no = 1; foreach($resep_list as $r): ?>
                <tr>
                    <td class="center"><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($r['nama_obat']) ?></strong> (<?= htmlspecialchars($r['dosis']) ?>)</td>
                    <td class="center"><?= htmlspecialchars($r['jumlah_obat']) ?></td>
                    <td><?= htmlspecialchars($r['aturan_pakai']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" style="text-align:center;">Tidak ada obat yang diresepkan.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if(!empty($rm['catatan_resep'])): ?>
    <div class="catatan-box">
        <strong>Catatan Dokter:</strong><br>
        <?= nl2br(htmlspecialchars($rm['catatan_resep'])) ?>
    </div>
    <?php endif; ?>

    <div class="signature-area">
        <div style="width: 45%;">
            <p style="font-size: 10pt; font-style: italic;">*Resep ini sah secara hukum dan dicetak melalui sistem E-Clinic.</p>
        </div>
        <div class="qr-section" style="width: 45%;">
            <img src="<?= $qr_url ?>" width="90" alt="QR"><br>
            <small>Tanda Tangan Elektronik</small><br>
            <b>( <?= $data['nama_dokter'] ?> )</b>
        </div>
    </div>
</div>
<script>window.onload = function() { window.print(); }</script>
</body>
</html>