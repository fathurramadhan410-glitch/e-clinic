<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Kasir';

 $stmt_riwayat = $pdo->query("SELECT t.*, p.nama as nama_pasien, p.no_rm, pol.nama_poli 
                              FROM transaksi t 
                              JOIN kunjungan k ON t.id_kunjungan = k.id 
                              JOIN pasien p ON k.id_pasien = p.id 
                              JOIN poliklinik pol ON k.id_poli = pol.id 
                              WHERE DATE(t.tanggal) = CURDATE() 
                              ORDER BY t.id DESC");
 $riwayat = $stmt_riwayat->fetchAll();

 $pendapatan_tunai = 0;
 $klaim_asuransi = 0;
foreach ($riwayat as $r) {
    if ($r['metode_pembayaran'] == 'Tunai' || $r['metode_pembayaran'] == 'Transfer Bank' || $r['metode_pembayaran'] == 'QRIS') {
        $pendapatan_tunai += $r['total_tagihan'];
    } else {
        $klaim_asuransi += $r['total_tagihan'];
    }
}
 $total_transaksi = count($riwayat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan | E-Clinic System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-workspace: #f4f9fd; --sidebar-bg: #073b61; --sidebar-hover: rgba(255, 255, 255, 0.08); --card-white: #ffffff; --text-main: #0a2540; --text-body: #475569; --text-muted: #94a3b8; --border-light: #e6eff7; --primary-blue: #0284c7; --primary-dark: #0369a1; --accent-blue: #38bdf8; --radius-box: 14px; --danger: #ef4444; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        .dashboard-container { display: flex; min-height: 100vh; width: 100%; align-items: flex-start; }
        .sidebar { width: 270px; height: 100vh; position: sticky; top: 0; background: var(--sidebar-bg); color: #ffffff; padding: 30px 18px; display: flex; flex-direction: column; flex-shrink: 0; box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15); z-index: 10; overflow-y: auto; }
        .sidebar-header { text-align: center; padding-bottom: 25px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); margin-bottom: 25px; }
        .sidebar-header .logo-icon { font-size: 2.2rem; color: var(--accent-blue); margin-bottom: 8px; }
        .sidebar-header h3 { font-size: 1.2rem; font-weight: 700; color: #f8fafc; }
        .sidebar-header span { font-size: 0.75rem; color: #7dd3fc; text-transform: uppercase; letter-spacing: 1px; display: block; margin-top: 2px; opacity: 0.8; }
        .sidebar-menu { display: flex; flex-direction: column; gap: 8px; flex-grow: 1; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; color: #93c5fd; text-decoration: none; padding: 12px 16px; border-radius: 10px; font-size: 0.9rem; font-weight: 500; position: relative; transition: all 0.3s ease; }
        .sidebar-menu a i { width: 24px; text-align: center; color: #94a3b8; }
        .sidebar-menu a:hover { background: var(--sidebar-hover); color: #fff; }
        .sidebar-menu a.active { background: linear-gradient(90deg, #0284c7 0%, #0369a1 100%); color: #fff; font-weight: 600; box-shadow: 0 4px 15px rgba(2, 132, 199, 0.4); }
        .sidebar-menu a.active::before { content: ''; position: absolute; left: 0; top: 25%; height: 50%; width: 4px; background: #38bdf8; border-radius: 0 4px 4px 0; }
        .logout-btn { margin-top: auto; background: rgba(239, 68, 68, 0.1); color: #fca5a5; }
        .logout-btn:hover { background: var(--danger); color: #fff; }
        
        .main-content { flex-grow: 1; padding: 30px 40px; overflow-x: hidden; width: calc(100% - 270px); }
        .navbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: var(--card-white); padding: 18px 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); }
        .navbar h1 { font-size: 1.4rem; color: var(--text-main); font-weight: 700; }
        
        .report-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .report-card { background: var(--card-white); padding: 25px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); display: flex; flex-direction: column; gap: 15px; height: 100%; }
        .report-card-header { display: flex; align-items: center; gap: 15px; }
        .report-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: white; flex-shrink: 0; }
        .bg-green { background: linear-gradient(135deg, #10b981 0%, #047857 100%); }
        .bg-blue { background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); }
        .bg-red { background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); }
        .report-title h3 { margin: 0; font-size: 1.1rem; color: var(--text-main); }
        .report-title p { margin: 5px 0 0 0; font-size: 0.85rem; color: var(--text-muted); }
        
        /* BAGIAN BAWAH KARTU (Untuk Menyejajarkan Tombol) */
        .card-footer { margin-top: auto; display: flex; flex-direction: column; gap: 10px; }
        .btn-sm { width: 100%; padding: 12px; border-radius: 8px; text-decoration: none; font-size: 0.9rem; font-weight: 600; display: flex; align-items: center; justify-content: center; gap: 8px; border: none; cursor: pointer; transition: 0.2s; color: white; box-sizing: border-box; }
        .btn-dark { background: #0f172a; }
        .btn-excel { background: #10b981; }
        .btn-red { background: var(--danger); }
        .btn-red:hover { background: #dc2626; }
        
        .form-control-sm { width: 100%; padding: 12px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); box-sizing: border-box; }
        
        .card { background: var(--card-white); padding: 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06); }
        .card-header-title { font-size: 1.1rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; color: var(--text-muted); padding: 14px 16px; border-bottom: 2px solid var(--border-light); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; background: #f8fafc; }
        td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); }
        
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .action-btns { display: flex; gap: 8px; justify-content: center; }
        .btn-print { background: #8b5cf6; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.8rem; font-weight: 600; border: none; cursor: pointer; }
        .btn-rincian { background: #0d9488; }
        .btn-bpjs { background: #2563eb; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span>Kasir & Keuangan</span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="antrean_bayar.php"><i class="fa-solid fa-cash-register"></i> Antrean Pembayaran</a>
                <a href="riwayat_pembayaran.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Pembayaran</a>
                <a href="laporan_keuangan.php" class="active"><i class="fa-solid fa-file-invoice-dollar"></i> Laporan Keuangan</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Laporan Keuangan & Klaim Hari Ini</h1>
                <p style="color: var(--text-muted);"><?= date('d F Y') ?></p>
            </div>

            <!-- KARTU TOMBOL CETAK & EXPORT -->
            <div class="report-cards">
                <!-- Kartu Tunai -->
                <div class="report-card">
                    <div class="report-card-header">
                        <div class="report-icon bg-green"><i class="fa-solid fa-money-bill-trend-up"></i></div>
                        <div class="report-title">
                            <h3>Pendapatan Tunai</h3>
                            <p>Umum, Transfer Bank, QRIS</p>
                        </div>
                    </div>
                    <div class="card-footer" style="flex-direction: row; gap: 10px;">
                        <button onclick="printDoc('cetak_laporan_tunai.php')" class="btn-sm btn-dark"><i class="fa-solid fa-print"></i> Cetak PDF</button>
                        <a href="export_excel_tunai.php" class="btn-sm btn-excel"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
                    </div>
                </div>
                
                <!-- Kartu BPJS -->
                <div class="report-card">
                    <div class="report-card-header">
                        <div class="report-icon bg-blue"><i class="fa-solid fa-shield-halved"></i></div>
                        <div class="report-title">
                            <h3>Klaim BPJS / Asuransi</h3>
                            <p>Rekap Pasien Tercover</p>
                        </div>
                    </div>
                    <div class="card-footer" style="flex-direction: row; gap: 10px;">
                        <button onclick="printDoc('cetak_laporan_bpjs.php')" class="btn-sm btn-dark"><i class="fa-solid fa-print"></i> Cetak PDF</button>
                        <a href="export_excel_bpjs.php" class="btn-sm btn-excel"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
                    </div>
                </div>
            </div>

            <!-- KARTU SURAT PENGAJUAN KLAIM -->
            <div class="report-cards">
                <!-- Surat Pengajuan BPJS -->
                <div class="report-card" style="border-left: 5px solid var(--danger);">
                    <div class="report-card-header">
                        <div class="report-icon bg-red"><i class="fa-solid fa-paper-plane"></i></div>
                        <div class="report-title">
                            <h3>Surat Pengajuan Klaim BPJS</h3>
                            <p>Generate surat formal ke BPJS Kesehatan</p>
                        </div>
                    </div>
                    <div class="card-footer">
                        <!-- Spacer agar tingginya sama dengan kartu Asuransi yang punya dropdown -->
                        <div style="height: 48px; display: none;"></div>
                        <button onclick="printDoc('cetak_surat_klaim.php?tipe=BPJS')" class="btn-sm btn-red">
                            <i class="fa-solid fa-file-signature"></i> Buat Surat BPJS
                        </button>
                    </div>
                </div>

                <!-- Surat Pengajuan Asuransi Swasta -->
                <div class="report-card" style="border-left: 5px solid var(--danger);">
                    <div class="report-card-header">
                        <div class="report-icon bg-red"><i class="fa-solid fa-paper-plane"></i></div>
                        <div class="report-title">
                            <h3>Surat Pengajuan Klaim Asuransi</h3>
                            <p>Pilih perusahaan asuransi swasta</p>
                        </div>
                    </div>
                    <div class="card-footer">
                        <select id="slc_asuransi" class="form-control-sm">
                            <option value="PT AXA Mandiri Financial Services">PT AXA Mandiri Financial Services</option>
                            <option value="PT Asuransi Jiwa Inhealth Indonesia">PT Asuransi Jiwa Inhealth Indonesia</option>
                            <option value="PT Asuransi Jiwa BNI Life Insurance">PT Asuransi Jiwa BNI Life Insurance</option>
                        </select>
                        <button onclick="printDocAsuransi()" class="btn-sm btn-red">
                            <i class="fa-solid fa-file-signature"></i> Buat Surat Asuransi
                        </button>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-list-ul"></i> Riwayat Transaksi Hari Ini</div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Waktu</th><th>Nama Pasien</th><th>Poli</th><th>Metode</th><th style="text-align:right;">Nominal</th><th>Status</th><th style="text-align:center;">Aksi Cetak</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($riwayat) > 0): ?>
                                <?php foreach ($riwayat as $r): ?>
                                    <?php 
                                        $is_bpjs = ($r['metode_pembayaran'] == 'BPJS' || $r['metode_pembayaran'] == 'Asuransi Swasta');
                                        $badge = $is_bpjs ? '<span class="badge badge-info">Tercover BPJS</span>' : '<span class="badge badge-success">Lunas</span>';
                                        $btn_kwitansi = $is_bpjs ? 
                                            '<button onclick="printDoc(\'kuitansi_bpjs.php?id_kunjungan='.$r['id_kunjungan'].'\')" class="btn-print btn-bpjs">Kuitansi BPJS</button>' : 
                                            '<button onclick="printDoc(\'kuitansi.php?id_kunjungan='.$r['id_kunjungan'].'\')" class="btn-print">Kuitansi</button>';
                                    ?>
                                <tr>
                                    <td><?= date('H:i', strtotime($r['tanggal'])) ?></td>
                                    <td><strong><?= htmlspecialchars($r['nama_pasien']) ?></strong></td>
                                    <td><?= htmlspecialchars($r['nama_poli']) ?></td>
                                    <td><?= htmlspecialchars($r['metode_pembayaran']) ?></td>
                                    <td style="text-align:right; font-weight:600;">Rp <?= number_format($r['total_tagihan'], 0, ',', '.') ?></td>
                                    <td><?= $badge ?></td>
                                    <td>
                                        <div class="action-btns">
                                            <?= $btn_kwitansi ?>
                                            <button onclick="printDoc('cetak_rincian_pelayanan.php?id_kunjungan=<?= $r['id_kunjungan'] ?>')" class="btn-print btn-rincian">Rincian</button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" style="text-align: center; padding: 30px; color: #64748b;">Belum ada transaksi hari ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <iframe id="printFrame" style="position:absolute; top:-1000px; left:-1000px; width:0; height:0; border:0;"></iframe>
    <script>
        function printDoc(url) {
            var iframe = document.getElementById('printFrame');
            iframe.src = url;
            iframe.onload = function() {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            };
        }
        function printDocAsuransi() {
            var perusahaan = document.getElementById('slc_asuransi').value;
            var iframe = document.getElementById('printFrame');
            iframe.src = 'cetak_surat_klaim.php?tipe=Asuransi&perusahaan=' + encodeURIComponent(perusahaan);
            iframe.onload = function() {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            };
        }
    </script>
</body>
</html>