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

// Header untuk Export ke Excel
 $filename = "Laporan_Klaim_BPJS_" . date('d-m-Y') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Struktur HTML untuk Excel
echo '<h3>LAPORAN KLAIM BPJS / ASURANSI HARIAN</h3>';
echo '<p>Klinik Sultan Suriansyah</p>';
echo '<p>Tanggal: ' . date('d F Y') . '</p><br>';

echo '<table border="1">';
echo '<thead>';
echo '<tr style="background-color:#ccc; font-weight:bold; text-align:center;">';
echo '<th>No</th>';
echo '<th>Waktu</th>';
echo '<th>No. RM</th>';
echo '<th>Nama Pasien</th>';
echo '<th>Poli</th>';
echo '<th>Penjamin</th>';
echo '<th>Nominal Klaim (Rp)</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

if(count($data) > 0):
    $no = 1;
    foreach($data as $d):
        echo '<tr>';
        echo '<td style="text-align:center;">' . $no++ . '</td>';
        echo '<td style="text-align:center;">' . date('H:i', strtotime($d['tanggal'])) . '</td>';
        echo '<td style="text-align:center;">' . $d['no_rm'] . '</td>';
        echo '<td>' . htmlspecialchars($d['nama_pasien']) . '</td>';
        echo '<td>' . htmlspecialchars($d['nama_poli']) . '</td>';
        echo '<td style="text-align:center;">' . $d['metode_pembayaran'] . '</td>';
        echo '<td style="text-align:right;">' . number_format($d['total_tagihan'], 0, ',', '.') . '</td>';
        echo '</tr>';
    endforeach;
else:
    echo '<tr><td colspan="7" style="text-align:center;">Tidak ada data klaim BPJS hari ini.</td></tr>';
endif;

echo '</tbody>';
echo '<tfoot>';
echo '<tr style="font-weight:bold; background-color:#e2e8f0;">';
echo '<td colspan="6" style="text-align:right;">TOTAL NILAI KLAIM</td>';
echo '<td style="text-align:right;">Rp ' . number_format($total, 0, ',', '.') . '</td>';
echo '</tr>';
echo '</tfoot>';
echo '</table>';

echo '<br><br>';
echo '<table>';
echo '<tr><td colspan="3"></td><td style="text-align:center;">Banjarmasin, ' . date('d F Y') . '</td></tr>';
echo '<tr><td colspan="3"></td><td style="text-align:center;">Petugas Kasir / Verifikator,</td></tr>';
echo '<tr><td colspan="3"></td><td style="text-align:center; height:50px;"></td></tr>';
echo '<tr><td colspan="3"></td><td style="text-align:center; font-weight:bold;">( ' . htmlspecialchars($_SESSION['nama_lengkap']) . ' )</td></tr>';
echo '</table>';
?>