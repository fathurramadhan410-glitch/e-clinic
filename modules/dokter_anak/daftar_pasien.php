<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Dokter';
 $tgl_hari_ini = date('Y-m-d');
 $id_poli_aktif = $_SESSION['id_poli'] ?? 0;

// Ambil nama poli dinamis
 $stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
 $stmt_poli->execute([$id_poli_aktif]);
 $nama_poli_aktif = $stmt_poli->fetchColumn() ?: 'Poli';

 $stmt = $pdo->prepare("
    SELECT k.id as id_kunjungan, k.nomor_antrean, 
           p.nama, p.no_rm, p.tanggal_lahir, p.jenis_kelamin,
           tv.tekanan_darah, tv.suhu, tv.alergi
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id
    LEFT JOIN tanda_vital tv ON k.id = tv.id_kunjungan
    WHERE k.tanggal_kunjungan = ? AND k.status = 'diperiksa' AND k.id_poli = ?
    ORDER BY k.nomor_antrean ASC
");
 $stmt->execute([$tgl_hari_ini, $id_poli_aktif]);
 $pasien_siap_periksa = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pasien | E-Clinic System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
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
        td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); }
        .btn-action { background: var(--primary-blue); color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
        .alert-alergi { color: #dc2626; font-weight: bold; }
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
                <a href="daftar_pasien.php" class="active"><i class="fa-solid fa-list-check"></i> Antrean Pasien</a>
                <a href="rekam_medis.php"><i class="fa-solid fa-file-medical"></i> Rekam Medis (SOAP)</a>
                <a href="resep_elektronik.php"><i class="fa-solid fa-prescription-bottle-medical"></i> Resep Elektronik</a>
                <a href="order_lab.php"><i class="fa-solid fa-flask-vial"></i> Order Penunjang Medis</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Daftar Pasien Siap Diperiksa</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Dokter: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-users-line"></i> Antrean Poli <?= htmlspecialchars($nama_poli_aktif) ?> Hari Ini</div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>No. Antrean</th><th>Nama Pasien</th><th>Usia</th><th>Tanda Vital</th><th>Alergi</th><th style="text-align:center;">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($pasien_siap_periksa) > 0): ?>
                                <?php foreach ($pasien_siap_periksa as $p): 
                                    $usia = !empty($p['tanggal_lahir']) ? (new DateTime())->diff(new DateTime($p['tanggal_lahir']))->y . " Th" : '-';
                                ?>
                                <tr>
                                    <td><strong><?= $p['nomor_antrean'] ?></strong></td>
                                    <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                                    <td><?= $usia ?></td>
                                    <td>TD: <?= htmlspecialchars($p['tekanan_darah'] ?? '-') ?> | Suhu: <?= htmlspecialchars($p['suhu'] ?? '-') ?></td>
                                    <td><?= (!empty($p['alergi']) && $p['alergi'] != 'Tidak ada') ? '<span class="alert-alergi">⚠️ '.htmlspecialchars($p['alergi']).'</span>' : '<span style="color:#94a3b8;">Tidak ada</span>' ?></td>
                                    <td style="text-align:center;"><a href="pemeriksaan.php?id_kunjungan=<?= $p['id_kunjungan'] ?>" class="btn-action"><i class="fa-solid fa-stethoscope"></i> Periksa Pasien</a></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align:center; padding: 30px; color:#64748b;">Tidak ada pasien yang menunggu pemeriksaan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>