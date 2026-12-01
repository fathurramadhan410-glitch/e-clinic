<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Dokter';
 $id_poli_aktif = $_SESSION['id_poli'] ?? 0;

 $stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
 $stmt_poli->execute([$id_poli_aktif]);
 $nama_poli_aktif = $stmt_poli->fetchColumn() ?: 'Poli';

// Ambil rekam medis berdasarkan poli dokter yang login
 $stmt = $pdo->prepare("
    SELECT rm.*, p.nama as nama_pasien, p.no_rm, k.tanggal_kunjungan
    FROM rekam_medis rm
    JOIN kunjungan k ON rm.id_kunjungan = k.id
    JOIN pasien p ON k.id_pasien = p.id
    WHERE k.id_poli = ?
    ORDER BY rm.id DESC
");
 $stmt->execute([$id_poli_aktif]);
 $rekam_medis = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekam Medis | E-Clinic System</title>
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
        .user-profile { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 40px; height: 40px; background: var(--primary-blue); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; }
        
        .card { background: var(--card-white); padding: 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06); }
        .card-header-title { font-size: 1.1rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; color: var(--text-muted); padding: 14px 16px; border-bottom: 2px solid var(--border-light); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; background: #f8fafc; }
        td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); vertical-align: top; }
        
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; background: #dcfce7; color: #166534; }
        .badge-rujuk { background: #fee2e2; color: #991b1b; }
        
        .action-btns { display: flex; gap: 8px; justify-content: center; }
        .btn-print { background: #8b5cf6; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.8rem; font-weight: 600; border: none; cursor: pointer; }
        .btn-rujuk { background: #ef4444; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span>Dokter <?= htmlspecialchars($nama_poli_aktif) ?></span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="daftar_pasien.php"><i class="fa-solid fa-list-check"></i> Antrean Pasien</a>
                <a href="rekam_medis.php" class="active"><i class="fa-solid fa-file-medical"></i> Rekam Medis (SOAP)</a>
                <a href="resep_elektronik.php"><i class="fa-solid fa-prescription-bottle-medical"></i> Resep Elektronik</a>
                <a href="order_lab.php"><i class="fa-solid fa-flask-vial"></i> Order Penunjang Medis</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Riwayat Rekam Medis (SOAP)</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Dokter: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-file-medical"></i> Data Rekam Medis Poli <?= htmlspecialchars($nama_poli_aktif) ?></div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Nama Pasien</th><th>No. RM</th><th>Diagnosa</th><th>Status</th><th style="text-align:center;">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($rekam_medis) > 0): ?>
                                <?php foreach ($rekam_medis as $rm): ?>
                                <tr>
                                    <td><?= date('d-m-Y', strtotime($rm['tanggal_kunjungan'])) ?></td>
                                    <td><strong><?= htmlspecialchars($rm['nama_pasien']) ?></strong></td>
                                    <td><?= $rm['no_rm'] ?></td>
                                    <td><?= htmlspecialchars($rm['diagnosa']) ?></td>
                                    <td>
                                        <span class="badge"><?= $rm['status_pasien'] ?></span>
                                        <?php if(!empty($rm['rujukan_tipe'])): ?>
                                            <span class="badge badge-rujuk" style="margin-left:5px;">Rujukan <?= $rm['rujukan_tipe'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:center;">
                                        <div class="action-btns">
                                            <button onclick="printDoc('cetak_rm.php?id_rm=<?= $rm['id'] ?>')" class="btn-print"><i class="fa-solid fa-print"></i> Cetak RM</button>
                                            <?php if(!empty($rm['rujukan_tipe'])): ?>
                                                <button onclick="printDoc('cetak_rujukan.php?id_rm=<?= $rm['id'] ?>')" class="btn-print btn-rujuk"><i class="fa-solid fa-file-medical"></i> Cetak Rujukan</button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align:center; padding: 30px; color:#64748b;">Belum ada catatan rekam medis.</td></tr>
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
    </script>
</body>
</html>