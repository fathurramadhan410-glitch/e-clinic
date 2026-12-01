<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $id_kunjungan = $_GET['id_kunjungan'] ?? 0;

 $stmt = $pdo->prepare("SELECT t.*, p.nama, p.no_rm, p.nik, p.alamat, pol.nama_poli, k.jenis_bayar 
                       FROM transaksi t 
                       JOIN kunjungan k ON t.id_kunjungan = k.id 
                       JOIN pasien p ON k.id_pasien = p.id 
                       JOIN poliklinik pol ON k.id_poli = pol.id 
                       WHERE t.id_kunjungan = ?");
 $stmt->execute([$id_kunjungan]);
 $data = $stmt->fetch();

 $stmt_detail = $pdo->prepare("SELECT * FROM transaksi_detail WHERE id_kunjungan = ?");
 $stmt_detail->execute([$id_kunjungan]);
 $items = $stmt_detail->fetchAll();

 $qr_data = "RINCIAN PELAYANAN | Klinik Sultan Suriansyah | ID: {$data['id']} | Pasien: {$data['nama']} | Penjamin: {$data['jenis_bayar']} | Status: LUNAS";
 $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qr_data);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Rincian Pelayanan Pasien</title>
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
        
        table.rincian { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.rincian th { background: #f0f0f0; border: 1px solid #000; padding: 8px; text-align: left; }
        table.rincian td { border: 1px solid #000; padding: 8px; }
        
        .total-area { text-align: right; font-size: 14pt; font-weight: bold; margin-top: 10px; }
        .signature-area { margin-top: 40px; display: flex; justify-content: space-between; text-align: center; }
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

    <div class="title">RINCIAN PELAYANAN PASIEN</div>

    <table class="info">
        <tr>
            <td class="label">No. Registrasi</td><td class="dots">:</td><td>REG/<?= date('Ymd') ?>/<?= $data['id'] ?></td>
            <td class="label">Tanggal</td><td class="dots">:</td><td><?= date('d/m/Y H:i', strtotime($data['tanggal'])) ?></td>
        </tr>
        <tr>
            <td class="label">Nama Pasien</td><td class="dots">:</td><td><strong><?= strtoupper($data['nama']) ?></strong></td>
            <td class="label">No. RM</td><td class="dots">:</td><td><?= $data['no_rm'] ?></td>
        </tr>
        <tr>
            <td class="label">Unit Pelayanan</td><td class="dots">:</td><td><?= $data['nama_poli'] ?></td>
            <td class="label">Penjamin</td><td class="dots">:</td><td><strong><?= $data['jenis_bayar'] ?></strong></td>
        </tr>
    </table>

    <table class="rincian">
        <thead>
            <tr><th style="width: 5%;">No</th><th>Deskripsi Pelayanan / Obat</th><th style="width: 10%;">Qty</th><th style="width: 15%;">Tarif</th><th style="width: 15%;">Subtotal</th></tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach($items as $i): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= $i['item_deskripsi'] ?></td>
                <td style="text-align: center;"><?= $i['qty'] ?></td>
                <td style="text-align: right;">Rp <?= number_format($i['harga'],0,',','.') ?></td>
                <td style="text-align: right;">Rp <?= number_format($i['subtotal'],0,',','.') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="total-area">
        <p>TOTAL NILAI PELAYANAN: Rp <?= number_format($data['total_tagihan'],0,',','.') ?></p>
        <p style="color: green;">STATUS PEMBAYARAN: LUNAS (<?= strtoupper($data['metode_pembayaran']) ?>)</p>
    </div>

    <div class="signature-area">
        <div style="width: 45%;"><p style="font-size: 10pt; font-style: italic; text-align: left;">*Dokumen ini adalah bukti rincian pelayanan pasien yang sah dan telah disahkan secara elektronik.</p></div>
        <div class="qr-section" style="width: 45%;">
            <img src="<?= $qr_url ?>" width="90" alt="QR"><br>
            <small>Petugas Kasir</small><br>
            <b>( <?= $data['petugas'] ?> )</b>
        </div>
    </div>
</div>
<script>window.onload = function() { window.print(); }</script>
</body>
</html>