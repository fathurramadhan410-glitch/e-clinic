<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

if (!isset($_GET['id_kunjungan'])) { die("ID Kunjungan tidak ada!"); }
 $id_kunjungan = (int)$_GET['id_kunjungan'];

// Ambil data pasien & dokter (DPJP)
 $stmt_pasien = $pdo->prepare("
    SELECT p.nama, p.no_rm, k.tanggal_kunjungan, u.nama_lengkap as nama_dokter
    FROM kunjungan k 
    JOIN pasien p ON k.id_pasien = p.id 
    LEFT JOIN rekam_medis rm ON k.id = rm.id_kunjungan
    LEFT JOIN pengguna u ON rm.id_dokter = u.id
    WHERE k.id = ?
");
 $stmt_pasien->execute([$id_kunjungan]);
 $pasien = $stmt_pasien->fetch();

// PERBAIKAN: Tambahkan o.nama_obat di dalam SELECT
 $stmt_obat = $pdo->prepare("
    SELECT ro.*, o.nama_obat, o.tanggal_expired 
    FROM resep_obat ro 
    LEFT JOIN obat o ON ro.id_obat = o.id 
    WHERE ro.id_kunjungan = ?
");
 $stmt_obat->execute([$id_kunjungan]);
 $obat_list = $stmt_obat->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Etiket - <?= htmlspecialchars($pasien['nama']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; background: #e2e8f0; margin: 0; padding: 20px; display: flex; flex-direction: column; align-items: center; gap: 15px; }
        .etiket { width: 95mm; height: 50mm; border: 1px solid #000; padding: 15px; box-sizing: border-box; background: white; display: flex; flex-direction: column; justify-content: space-between; }
        .etiket-header { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 5px; margin-bottom: 8px; }
        .etiket-header h3 { margin: 0; font-size: 12px; text-transform: uppercase; }
        .etiket-header span { font-size: 10px; font-weight: bold; }
        .etiket-body { font-size: 14px; font-weight: bold; text-align: center; margin: 5px 0; }
        .etiket-body span { display: block; font-size: 18px; margin: 5px 0; }
        .etiket-footer { font-size: 11px; border-top: 1px dashed #000; padding-top: 5px; display: flex; justify-content: space-between; }
        .btn-cetak { position: fixed; bottom: 25px; right: 25px; padding: 12px 25px; background: #0f172a; color: white; border: none; border-radius: 8px; font-size: 14pt; cursor: pointer; }
        @media print { body { background: white; padding: 0; margin: 0; gap: 0; } .btn-cetak { display: none; } .etiket { border: 1px dashed #000; width: 100%; height: auto; min-height: 50mm; page-break-after: always; } @page { size: auto; margin: 5mm; } }
    </style>
</head>
<body>
    <?php if(count($obat_list) > 0): ?>
        <?php foreach ($obat_list as $o): ?>
            <div class="etiket">
                <div class="etiket-header">
                    <div>
                        <h3>Klinik Sultan Suriansyah</h3>
                        <span><?= date('d/m/Y', strtotime($pasien['tanggal_kunjungan'])) ?></span>
                    </div>
                    <div style="text-align: right;">
                        <span>No. RM: <?= $pasien['no_rm'] ?></span><br>
                        <span>DPJP: dr. <?= htmlspecialchars($pasien['nama_dokter'] ?? '-') ?></span>
                    </div>
                </div>
                <div class="etiket-body">
                    <span style="font-size: 12px; font-weight: normal; color: #64748b;">Untuk Pasien:</span>
                    <?= strtoupper(htmlspecialchars($pasien['nama'])) ?>
                    <div style="font-size: 14px; margin-top: 5px;">R/ <?= htmlspecialchars($o['nama_obat'] ?? 'Obat Tidak Dikenal') ?></div>
                </div>
                <div class="etiket-footer">
                    <div>
                        <strong>S <?= htmlspecialchars($o['aturan_pakai'] ?? '-') ?></strong><br>
                        <em><?= htmlspecialchars($o['catatan_farmasi'] ?? '') ?></em>
                    </div>
                    <div style="text-align: right;">
                        Exp: <?= $o['tanggal_expired'] ? date('d/m/Y', strtotime($o['tanggal_expired'])) : '-' ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="color: red; text-align: center;">Tidak ada obat yang diresepkan.</p>
    <?php endif; ?>

    <button class="btn-cetak" onclick="window.print()">🖨️ Cetak Etiket</button>
    <script>window.onload = function() { setTimeout(function() { window.print(); }, 800); }</script>
</body>
</html>