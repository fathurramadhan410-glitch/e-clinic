<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $id_kunjungan = $_GET['id_kunjungan'] ?? 0;

 $stmt = $pdo->prepare("SELECT t.*, p.nama, p.no_rm, p.nik, p.alamat, pol.nama_poli 
                       FROM transaksi t JOIN kunjungan k ON t.id_kunjungan = k.id 
                       JOIN pasien p ON k.id_pasien = p.id JOIN poliklinik pol ON k.id_poli = pol.id 
                       WHERE t.id_kunjungan = ?");
 $stmt->execute([$id_kunjungan]);
 $data = $stmt->fetch();

 $stmt_detail = $pdo->prepare("SELECT * FROM transaksi_detail WHERE id_kunjungan = ?");
 $stmt_detail->execute([$id_kunjungan]);
 $items = $stmt_detail->fetchAll();

 $qr_data = "KUITANSI | Klinik Pratama Ramadan | ID: {$data['id']} | Pasien: {$data['nama']} | Total: {$data['total_tagihan']} | Status: {$data['status']}";
 $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($qr_data);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kuitansi Pembayaran</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; margin: 0; padding: 0; }
        .kop-surat { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-surat h2 { margin: 0; font-size: 18pt; text-transform: uppercase; }
        .kop-surat p { margin: 5px 0 0 0; font-size: 11pt; }
        .title { text-align: center; font-weight: bold; font-size: 14pt; margin: 20px 0; text-decoration: underline; }
        table.info { width: 100%; margin-bottom: 20px; }
        table.info td { padding: 4px 0; vertical-align: top; }
        table.info .label { width: 20%; }
        table.info .dots { width: 3%; }
        table.rincian { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.rincian th { background: #f0f0f0; border: 1px solid #000; padding: 8px; text-align: left; }
        table.rincian td { border: 1px solid #000; padding: 8px; }
        .total-area { text-align: right; font-size: 14pt; font-weight: bold; margin-top: 10px; }
        .signature-area { margin-top: 40px; display: flex; justify-content: space-between; }
        .qr-section { text-align: center; }
        .qr-section img { border: 1px solid #ccc; padding: 3px; }
        @media screen { body { background: #ccc; padding: 50px; } .sheet { background: white; width: 210mm; min-height: 297mm; margin: auto; box-shadow: 0 0 10px rgba(0,0,0,0.2); padding: 15mm;} }
    </style>
</head>
<body>
<div class="sheet">
    <div class="kop-surat">
        <h2>KLINIK PRATAMA RAMADAN</h2>
        <p>Jalan Tembus Mantuil Basirih Hulu, RT 17, Nomor 53 | Telp: (0511) 000-0000</p>
    </div>

    <div class="title">KUITANSI PEMBAYARAN</div>

    <table class="info">
        <tr>
            <td class="label">No. Kuitansi</td><td class="dots">:</td><td>INV/<?= date('Ymd') ?>/<?= $data['id'] ?></td>
            <td class="label">Tanggal</td><td class="dots">:</td><td><?= date('d/m/Y H:i', strtotime($data['tanggal'])) ?></td>
        </tr>
        <tr>
            <td class="label">Nama Pasien</td><td class="dots">:</td><td><?= strtoupper($data['nama']) ?></td>
            <td class="label">No. RM / NIK</td><td class="dots">:</td><td><?= $data['no_rm'] ?> / <?= $data['nik'] ?></td>
        </tr>
        <tr>
            <td class="label">Alamat</td><td class="dots">:</td><td colspan="4"><?= htmlspecialchars($data['alamat']) ?></td>
        </tr>
        <tr>
            <td class="label">Unit Pelayanan</td><td class="dots">:</td><td><?= $data['nama_poli'] ?></td>
            <td class="label">Petugas</td><td class="dots">:</td><td><?= $data['petugas'] ?></td>
        </tr>
    </table>

    <table class="rincian">
        <thead>
            <tr><th style="width: 5%;">No</th><th>Deskripsi Pelayanan / Obat</th><th style="width: 10%;">Qty</th><th style="width: 15%;">Harga</th><th style="width: 15%;">Subtotal</th></tr>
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
        <p>METODE: <?= strtoupper($data['metode_pembayaran']) ?></p>
        <p>TOTAL TAGIHAN: Rp <?= number_format($data['total_tagihan'],0,',','.') ?></p>
        <p style="color: green;">STATUS: <?= strtoupper($data['status']) ?></p>
    </div>

    <div class="signature-area">
        <div style="width: 45%;"><p style="font-size: 10pt; font-style: italic;">*Kuitansi ini sah sebagai bukti pembayaran. Simpan dengan baik.</p></div>
        <div class="qr-section" style="width: 45%;">
            <img src="<?= $qr_url ?>" width="90" alt="QR"><br>
            <small>Tanda Tangan Elektronik</small><br>
            <b>( <?= $data['petugas'] ?> )</b>
        </div>
    </div>
</div>
<script>window.onload = function() { window.print(); }</script>
</body>
</html>