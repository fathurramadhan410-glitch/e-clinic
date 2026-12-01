<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Dokter';
 $tgl_hari_ini = date('Y-m-d');
 $id_poli_aktif = $_SESSION['id_poli'] ?? 0;

 $stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
 $stmt_poli->execute([$id_poli_aktif]);
 $nama_poli_aktif = $stmt_poli->fetchColumn() ?: 'Poli';

 $stmt = $pdo->prepare("
    SELECT k.id as id_kunjungan, p.nama as nama_pasien, p.no_rm
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id
    WHERE k.tanggal_kunjungan = ? AND k.id_poli = ? AND k.status IN ('diperiksa', 'selesai')
    ORDER BY k.nomor_antrean ASC
");
 $stmt->execute([$tgl_hari_ini, $id_poli_aktif]);
 $pasien_list = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Penunjang | E-Clinic System</title>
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
        .btn-order { background: #0d9488; color: white; padding: 8px 14px; border-radius: 8px; border: none; cursor: pointer; font-size: 0.85rem; font-weight: 600; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); justify-content: center; align-items: flex-start; z-index: 1000; overflow-y: auto; padding: 40px 0; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: white; padding: 32px; border-radius: var(--radius-box); width: 90%; max-width: 500px; box-shadow: 0 20px 25px rgba(0,0,0,0.2); margin: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--border-light); padding-bottom: 15px; }
        .modal-header h2 { font-size: 1.2rem; color: var(--text-main); }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; }
        .btn-primary { padding: 10px 24px; background: var(--primary-blue); color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .btn-secondary { padding: 10px 20px; background: #e2e8f0; color: var(--text-body); border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .alert-success { background: #dcfce7; color: #166534; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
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
                <a href="rekam_medis.php"><i class="fa-solid fa-file-medical"></i> Rekam Medis (SOAP)</a>
                <a href="resep_elektronik.php"><i class="fa-solid fa-prescription-bottle-medical"></i> Resep Elektronik</a>
                <a href="order_lab.php" class="active"><i class="fa-solid fa-flask-vial"></i> Order Penunjang Medis</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Order Penunjang Medis (Lab/Rad)</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Dokter: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <?php if (isset($_GET['status']) && $_GET['status'] == 'order_sukses'): ?>
                <div class="alert-success"><i class="fa-solid fa-check"></i> Order penunjang medis berhasil dikirim!</div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-flask-vial"></i> Buat Order Lab/Radiologi</div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>No. RM</th><th>Nama Pasien</th><th style="text-align:center;">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($pasien_list) > 0): ?>
                                <?php foreach ($pasien_list as $p): ?>
                                <tr>
                                    <td><strong><?= $p['no_rm'] ?></strong></td>
                                    <td><?= htmlspecialchars($p['nama_pasien']) ?></td>
                                    <td style="text-align:center;">
                                        <button type="button" class="btn-order btn-order-trigger" data-id="<?= $p['id_kunjungan'] ?>" data-nama="<?= htmlspecialchars($p['nama_pasien']) ?>">
                                            <i class="fa-solid fa-plus"></i> Buat Order
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" style="text-align:center; padding: 30px; color:#64748b;">Belum ada pasien yang bisa di-order hari ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalOrder">
        <div class="modal-box">
            <div class="modal-header">
                <h2><i class="fa-solid fa-flask-vial"></i> Buat Order Penunjang</h2>
                <button type="button" class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <form action="../../actions/proses_order.php" method="POST">
                <input type="hidden" name="id_kunjungan" id="order_id">
                <div class="form-group"><label>Nama Pasien</label><input type="text" id="order_nama" class="form-control" readonly style="background: #f1f5f9;"></div>
                <div class="form-group"><label>Jenis Pemeriksaan</label><select name="jenis_order" class="form-control" required><option value="Laboratorium">Laboratorium</option><option value="Radiologi">Radiologi</option></select></div>
                <div class="form-group"><label>Item Pemeriksaan / Diagnosa Banding</label><input type="text"