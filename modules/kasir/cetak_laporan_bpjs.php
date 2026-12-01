<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $tgl_hari_ini = date('Y-m-d');
 $stmt = $pdo->prepare("SELECT t.*, p.nama as nama_pasien, p.no_rm, pol.nama_poli 
                       FROM transaksi t 
                       JOIN kunjungan k ON t.id_kunjungan = k.id 
                       JOIN pasien p ON k.id_pasien = p.id 
                       JOIN poliklinik pol ON k.id_poli = pol.id 
                       WHERE DATE(t.tanggal) = ? AND t.metode_pembayaran NOT IN ('Tunai', 'Transfer Bank', 'QRIS') 
                       ORDER BY t.id ASC");
 $stmt->execute([$tgl_hari_ini]);
 $data = $stmt->fetchAll();

 $total = 0;
foreach($data as $d) { $total += $d['total_tagihan']; }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Laporan Klaim BPJS</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { font-family: "Times New Roman", serif; font-size: 11pt; color: #000; margin: 0; padding: 20px; background: #e2e8f0; }
        .sheet { background: white; width: 210mm; min-height: 297mm; margin: auto; padding: 20mm; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop h2 { margin: 0; font-size: 18pt; text-transform: uppercase; }
        .kop p { margin: 5px 0 0 0; font-size: 10pt; }
        .title { text-align: center; margin-bottom: 20px; }
        .title h3 { margin: 0; font-size: 14pt; text-decoration: underline; }
        .title p { margin: 5px 0 0 0; font-size: 11pt; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #000; padding: 8px; font-size: 11pt; }
        th { background: #f0f0f0; text-align: center; }
        .total-area { text-align: right; font-weight: bold; font-size: 13pt; margin-top: 10px; }
        .signature { margin-top: 60px; display: flex; justify-content: space-between; text-align: center; }
        .nav-btns { text-align: center; margin-top: 20px; }
        .nav-btns button { padding: 10px 20px; margin: 0 10px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-pdf { background: #0f172a; color: white; }
        .btn-excel { background: #10b981; color: white; }
        @media print { .nav-btns { display: none; } body { background: white; padding: 0; } .sheet { box-shadow: none; width: 100%; padding: 0; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="kop">
        <h2>Klinik Sultan Surianyah</h2>
        <p>Jalan Tembus Mantuil Basirih Hulu, RT 17, Nomor 53 | Telp: (0511) 000-0000</p>
    </div>
    <div class="title">
        <h3>LAPORAN KLAIM BPJS / ASURANSI HARIAN</h3>
        <p>Tanggal: <?= date('d F Y') ?></p>
    </div>
    <table id="report-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th>Waktu</th>
                <th>No. RM</th>
                <th>Nama Pasien</th>
                <th>Poli</th>
                <th>Penjamin</th>
                <th style="text-align: right;">Nominal Klaim (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($data) > 0): $no = 1; foreach($data as $d): ?>
            <tr>
                <td style="text-align: center;"><?= $no++ ?></td>
                <td style="text-align: center;"><?= date('H:i', strtotime($d['tanggal'])) ?></td>
                <td style="text-align: center;"><?= $d['no_rm'] ?></td>
                <td><?= htmlspecialchars($d['nama_pasien']) ?></td>
                <td><?= htmlspecialchars($d['nama_poli']) ?></td>
                <td style="text-align: center;"><?= $d['metode_pembayaran'] ?></td>
                <td style="text-align: right;"><?= number_format($d['total_tagihan'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="7" style="text-align:center;">Tidak ada data klaim BPJS hari ini.</td></tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" style="text-align: right;">TOTAL NILAI KLAIM</th>
                <th style="text-align: right;">Rp <?= number_format($total, 0, ',', '.') ?></th>
            </tr>
        </tfoot>
    </table>

    <div class="signature">
        <div></div>
        <div>
            <p>Banjarmasin, <?= date('d F Y') ?></p>
            <p>Petugas Kasir / Verifikator,</p>
            <br><br><br>
            <p><strong>( <?= htmlspecialchars($_SESSION['nama_lengkap']) ?> )</strong></p>
        </div>
    </div>
</div>

<div class="nav-btns">
    <button class="btn-pdf" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    <button class="btn-excel" onclick="exportToExcel()">📊 Export ke Excel</button>
</div>

<script>
function exportToExcel() {
    var htmls = "";
    var uri = 'data:application/vnd.ms-excel;base64,';
    var template = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>{worksheet}</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head><body><table>{table}</table></body></html>';
    var base64 = function(s) { return window.btoa(unescape(encodeURIComponent(s))) };
    var format = function(s, c) { return s.replace(/{(\w+)}/g, function(m, p) { return c[p]; }) };
    var table = document.getElementById("report-table");
    var ctx = { worksheet: 'Laporan BPJS', table: table.innerHTML };
    var link = document.createElement("a");
    link.download = 'Laporan_Klaim_BPJS_<?= date('d-m-Y') ?>.xls';
    link.href = uri + base64(format(template, ctx));
    link.click();
}
</script>
</body>
</html>