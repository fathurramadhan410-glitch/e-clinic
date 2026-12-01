<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Petugas';
 $id_poli_aktif = $_SESSION['id_poli'] ?? 0; // OTOMATIS AMBIL DARI SESI LOGIN

// Ambil nama poli untuk ditampilkan di judul
 $stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
 $stmt_poli->execute([$id_poli_aktif]);
 $data_poli = $stmt_poli->fetch();
 $nama_poli_aktif = $data_poli ? $data_poli['nama_poli'] : 'Poli';

 $stmt = $pdo->prepare("SELECT k.id as id_kunjungan, p.nama, p.no_rm, pol.nama_poli
                       FROM kunjungan k JOIN pasien p ON k.id_pasien = p.id JOIN poliklinik pol ON k.id_poli = pol.id
                       WHERE k.tanggal_kunjungan = ? AND k.status = 'Selesai' AND k.id_poli = ?
                       ORDER BY k.id DESC");
 $stmt->execute([date('Y-m-d'), $id_poli_aktif]);
 $pasien_selesai = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Kontrol | E-Clinic System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-workspace: #f8fafc; --sidebar-bg: #073b61; --card-white: #ffffff; --text-main: #0f172a; --text-body: #334155; --text-muted: #64748b; --border-light: #e2e8f0; --primary-blue: #0284c7; --primary-dark: #0369a1; --radius-box: 16px; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        .dashboard-container { display: flex; min-height: 100vh; width: 100%; align-items: flex-start; }
        .sidebar { width: 270px; height: 100vh; position: sticky; top: 0; background: var(--sidebar-bg); color: #ffffff; padding: 30px 18px; display: flex; flex-direction: column; flex-shrink: 0; box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15); z-index: 10; overflow-y: auto; }
        .sidebar-header { text-align: center; padding-bottom: 28px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); margin-bottom: 28px; }
        .sidebar-header .logo-icon { font-size: 2.4rem; color: #38bdf8; margin-bottom: 10px; }
        .sidebar-header h3 { font-size: 1.25rem; font-weight: 700; color: #f8fafc; }
        .sidebar-header span { font-size: 0.75rem; color: #38bdf8; text-transform: uppercase; letter-spacing: 1.5px; display: block; margin-top: 4px; font-weight: 600; }
        .sidebar-menu { display: flex; flex-direction: column; gap: 6px; flex-grow: 1; }
        .sidebar-menu a { display: flex; align-items: center; gap: 14px; color: #cbd5e1; text-decoration: none; padding: 12px 16px; border-radius: 12px; font-size: 0.9rem; font-weight: 500; transition: all 0.25s ease; }
        .sidebar-menu a i { font-size: 1.05rem; width: 24px; text-align: center; color: #94a3b8; }
        .sidebar-menu a:hover { background: rgba(255, 255, 255, 0.08); color: #ffffff; }
        .sidebar-menu a.active { background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); color: #ffffff; font-weight: 600; box-shadow: 0 4px 14px rgba(2, 132, 199, 0.3); }
        .sidebar-menu a.active i { color: #ffffff; }
        .sidebar-menu a.logout-btn { margin-top: auto; background: rgba(239, 68, 68, 0.1); color: #fca5a5; }
        .sidebar-menu a.logout-btn:hover { background: #ef4444; color: #ffffff; }
        .main-content { flex-grow: 1; padding: 32px 40px; overflow-x: hidden; display: flex; flex-direction: column; gap: 24px; width: calc(100% - 270px); }
        .navbar { display: flex; justify-content: space-between; align-items: center; background: var(--card-white); padding: 18px 28px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .navbar h1 { font-size: 1.4rem; color: var(--text-main); font-weight: 700; }
        .user-profile { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 42px; height: 42px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; }
        .card { background: var(--card-white); padding: 32px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02); }
        .card-header-title { font-size: 1.25rem; color: var(--text-main); font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .card-header-title i { color: var(--primary-blue); }
        .table-responsive { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; color: var(--text-muted); padding: 16px 20px; border-bottom: 2px solid var(--border-light); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; background: #f8fafc; }
        td { padding: 16px 20px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); }
        td strong { color: var(--text-main); font-size: 1rem; }
        .btn-action { background: #f3e8ff; color: #7e22ce; padding: 8px 16px; border-radius: 20px; text-decoration: none; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s ease; border: none; cursor: pointer; }
        .btn-action:hover { background: #7e22ce; color: #ffffff; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span><?= htmlspecialchars($nama_poli_aktif) ?></span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="antrean_poli.php"><i class="fa-solid fa-list-check"></i> Antrean Poli</a>
                <a href="input_ttv.php"><i class="fa-solid fa-stethoscope"></i> Input TTV</a>
                <a href="surat_kontrol.php" class="active"><i class="fa-solid fa-file-medical"></i> Surat Kontrol</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <div><h1>Cetak Surat Kontrol - <?= htmlspecialchars($nama_poli_aktif) ?></h1></div>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Petugas: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-file-circle-check"></i> Pasien Selesai Pemeriksaan</div>
                <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 0.9rem;">Daftar pasien <?= htmlspecialchars($nama_poli_aktif) ?> yang sudah selesai diperiksa dokter dan memerlukan cetak surat kontrol:</p>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>No. RM</th><th>Nama Pasien</th><th>Poli</th><th style="text-align: center; width: 150px;">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($pasien_selesai) > 0): ?>
                                <?php foreach ($pasien_selesai as $p): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($p['no_rm']) ?></strong></td>
                                    <td><?= htmlspecialchars($p['nama']) ?></td>
                                    <td><?= htmlspecialchars($p['nama_poli']) ?></td>
                                    <td style="text-align: center;">
                                        <!-- Tombol print tanpa pindah halaman -->
                                        <button onclick="printDoc('cetak_kontrol.php?id_kunjungan=<?= $p['id_kunjungan'] ?>')" class="btn-action">
                                            <i class="fa-solid fa-print"></i> Cetak Surat
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align: center; color: #64748b; padding: 40px;"><i class="fa-solid fa-circle-info" style="margin-right: 8px;"></i> Belum ada pasien yang selesai diperiksa hari ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Iframe untuk Cetak Tanpa Pindah Halaman -->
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