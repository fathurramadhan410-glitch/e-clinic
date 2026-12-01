<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

if (!isset($_GET['id_kunjungan'])) { die("ID Kunjungan tidak ada!"); }
 $id_kunjungan = (int)$_GET['id_kunjungan'];

// JOIN ke rekam_medis dan pengguna untuk mendapatkan NAMA DOKTER asli dan CATATAN RESEP
 $stmt_pasien = $pdo->prepare("
    SELECT p.nama, p.no_rm, p.jenis_kelamin, p.tanggal_lahir, k.tanggal_kunjungan, 
           u.nama_lengkap as nama_dokter, rm.catatan_resep
    FROM kunjungan k 
    JOIN pasien p ON k.id_pasien = p.id 
    LEFT JOIN rekam_medis rm ON k.id = rm.id_kunjungan
    LEFT JOIN pengguna u ON rm.id_dokter = u.id
    WHERE k.id = ?
");
 $stmt_pasien->execute([$id_kunjungan]);
 $pasien = $stmt_pasien->fetch();

// PERBAIKAN: JOIN ke tabel obat agar nama_obat bisa terbaca
 $stmt_obat = $pdo->prepare("SELECT ro.*, o.nama_obat, o.dosis 
                            FROM resep_obat ro 
                            LEFT JOIN obat o ON ro.id_obat = o.id 
                            WHERE ro.id_kunjungan = ?");
 $stmt_obat->execute([$id_kunjungan]);
 $obat_list = $stmt_obat->fetchAll();

 $usia = !empty($pasien['tanggal_lahir']) ? (new DateTime())->diff(new DateTime($pasien['tanggal_lahir']))->y . " Th" : '-';
 $tgl_lahir = !empty($pasien['tanggal_lahir']) ? date('d-m-Y', strtotime($pasien['tanggal_lahir'])) : '-';
 $nama_dokter = $pasien['nama_dokter'] ?? 'Dokter Tidak Diketahui';

// QR Code memakai nama dokter asli
 $qr_data = "VERIFIKASI RESEP ELEKTRONIK | No RM: " . $pasien['no_rm'] . " | Pasien: " . $pasien['nama'] . " | Dokter: " . $nama_dokter;
 $qr_data_json = json_encode($qr_data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Resep - <?= htmlspecialchars($pasien['nama']) ?></title>
    <style>
        body { font-family: "Times New Roman", Times, serif; font-size: 12pt; background: #e2e8f0; margin: 0; padding: 20px; display: flex; flex-direction: column; justify-content: center; align-items: center; min-height: 100vh; }
        
        .kertas-a5 { width: 148mm; background: white; box-sizing: border-box; box-shadow: 0 0 10px rgba(0,0,0,0.1); padding: 15mm; margin-bottom: 20px; }
        
        .header-surat { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header-surat h2 { margin: 0; font-size: 16pt; text-transform: uppercase; letter-spacing: 1px; }
        .header-surat p { margin: 5px 0 0 0; font-size: 10pt; }
        
        .info-dokter { font-size: 11pt; margin-bottom: 20px; border-bottom: 1px solid #000; padding-bottom: 10px; display: flex; justify-content: space-between; }
        .info-dokter .nama-dokter { font-weight: bold; font-size: 12pt; }
        
        .pasien-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 5px 20px; margin-bottom: 25px; font-size: 11pt; }
        .pasien-grid div { border-bottom: 1px dotted #000; padding-bottom: 2px; }
        .pasien-grid .label { font-weight: bold; }

        .garis-r { border-top: 2px solid #0094D9; margin-bottom: 20px; }

        .obat-list { font-size: 12pt; }
        .obat-item { margin-bottom: 20px; padding-left: 20px; position: relative; }
        .obat-item .r-symbol { position: absolute; left: -5px; top: -5px; font-size: 18pt; font-weight: bold; }
        .obat-nama { font-weight: bold; text-decoration: underline; margin-bottom: 5px; display: block; }
        .signa { font-size: 11pt; margin-top: 5px; }
        
        /* Box Catatan Dokter */
        .catatan-dokter { border: 1px dashed #000; padding: 10px; margin-top: 20px; font-size: 11pt; text-align: left; }
        .catatan-dokter strong { display: block; margin-bottom: 5px; font-size: 12pt; }

        .ttd-area { margin-top: 40px; display: flex; justify-content: right; }
        .ttd-box { text-align: center; width: 220px; }
        .ttd-box p { margin: 0 0 40px 0; font-size: 12pt; }
        .ttd-box .qr-ttd { width: 80px; height: 80px; margin: 0 auto 5px auto; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; font-size: 12pt; }

        .navigation-btns { display: flex; gap: 15px; }
        .btn-nav { padding: 12px 25px; border: none; border-radius: 8px; font-size: 14pt; cursor: pointer; text-decoration: none; font-family: sans-serif; }
        .btn-cetak { background: #0f172a; color: white; }
        .btn-kembali { background: #94a3b8; color: white; }

        @media print { 
            body { background: white; padding: 0; margin: 0; min-height: auto; } 
            .btn-cetak, .btn-kembali, .navigation-btns { display: none !important; } 
            .kertas-a5 { box-shadow: none; width: 100%; padding: 0; margin: 0; } 
            @page { size: A5 portrait; margin: 10mm; } 
        }
    </style>
</head>
<body>
    <div class="kertas-a5">
        <div class="header-surat">
            <h2>Klinik Sultan Suriansyah</h2>
            <p>Jalan Tembus Mantuil Basirih Hulu, RT 17, Nomor 53 | Telp: (0511) 000-0000</p>
        </div>

        <div class="info-dokter">
            <div>
                <div class="nama-dokter">dr. <?= htmlspecialchars($nama_dokter) ?></div>
                <div>SIP: 123/SIP/2023</div>
            </div>
            <div style="text-align: right;">
                Tgl: <?= date('d-m-Y', strtotime($pasien['tanggal_kunjungan'])) ?><br>
                No. RM: <?= $pasien['no_rm'] ?>
            </div>
        </div>

        <div class="pasien-grid">
            <div><span class="label">Nama</span><br><?= htmlspecialchars($pasien['nama']) ?></div>
            <div><span class="label">Usia / Tgl Lahir</span><br><?= $usia ?> / <?= $tgl_lahir ?></div>
            <div><span class="label">Jenis Kelamin</span><br><?= $pasien['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
            <div><span class="label">Alamat</span><br>-</div>
        </div>

        <div class="garis-r"></div>

        <div class="obat-list">
            <?php if(count($obat_list) > 0): ?>
                <?php $no = 1; foreach ($obat_list as $o): ?>
                    <div class="obat-item">
                        <span class="r-symbol">R/</span>
                        <span class="obat-nama"><?= htmlspecialchars($o['nama_obat'] ?? 'Obat Tidak Dikenal') ?> (<?= htmlspecialchars($o['dosis'] ?? '-') ?>)</span>
                        <div>No. <?= $no ?></div>
                        <div class="signa">S <?= htmlspecialchars($o['aturan_pakai'] ?? '-') ?></div>
                    </div>
                    <hr style="border: 0; border-top: 1px solid #000; margin: 10px 0;">
                <?php $no++; endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: #dc2626;">Tidak ada obat yang diresepkan.</p>
            <?php endif; ?>
        </div>

        <!-- BAGIAN CATATAN DOKTER (Dinamis dari Database) -->
        <?php if (!empty($pasien['catatan_resep'])): ?>
        <div class="catatan-dokter">
            <strong>Catatan Dokter:</strong>
            <?= nl2br(htmlspecialchars($pasien['catatan_resep'])) ?>
        </div>
        <?php endif; ?>

        <div class="ttd-area">
            <div class="ttd-box">
                <p>Dokter Penulis Resep,</p>
                <div class="qr-ttd" id="qrcode"></div>
                <div class="nama">( <?= htmlspecialchars($nama_dokter) ?> )</div>
            </div>
        </div>
    </div>

    <!-- TOMBOL NAVIGASI -->
    <div class="navigation-btns">
        <a href="riwayat_resep.php" class="btn-nav btn-kembali">↩️ Kembali ke Sistem</a>
        <button class="btn-nav btn-cetak" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        var qrcode = new QRCode(document.getElementById("qrcode"), {
            text: <?= $qr_data_json ?>,
            width: 80, height: 80,
            colorDark : "#000000", colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
    </script>
</body>
</html>