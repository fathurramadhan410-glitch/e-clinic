<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Petugas';
 $id_pasien = $_GET['id'] ?? 0;

// PROSES EDIT DATA PASIEN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_pasien_edit'])) {
    $id = (int)$_POST['id_pasien_edit'];
    $stmt = $pdo->prepare("UPDATE pasien SET nik=?, nama=?, tanggal_lahir=?, jenis_kelamin=?, no_telepon=?, kontak_darurat=?, alamat=? WHERE id=?");
    $stmt->execute([$_POST['nik'], $_POST['nama'], $_POST['tanggal_lahir'], $_POST['jenis_kelamin'], $_POST['no_telepon'], $_POST['kontak_darurat'], $_POST['alamat'], $id]);
    header("Location: detail_pasien.php?id=$id&status=updated");
    exit;
}

// AMBIL DATA PASIEN
 $stmt_pasien = $pdo->prepare("SELECT * FROM pasien WHERE id = ?");
 $stmt_pasien->execute([$id_pasien]);
 $pasien = $stmt_pasien->fetch();

if (!$pasien) { die("Data pasien tidak ditemukan."); }

// AMBIL RIWAYAT REKAM MEDIS (TANPA DATA TRANSAKSI/KASIR)
 $stmt_rm = $pdo->prepare("SELECT rm.*, u.nama_lengkap as nama_dokter, pol.nama_poli, k.tanggal_kunjungan 
                          FROM rekam_medis rm 
                          JOIN kunjungan k ON rm.id_kunjungan = k.id 
                          JOIN poliklinik pol ON k.id_poli = pol.id 
                          LEFT JOIN pengguna u ON rm.id_dokter = u.id 
                          WHERE k.id_pasien = ? 
                          ORDER BY rm.id DESC");
 $stmt_rm->execute([$id_pasien]);
 $riwayat_rm = $stmt_rm->fetchAll();

// Tentukan Avatar berdasarkan Jenis Kelamin
 $avatar_icon = ($pasien['jenis_kelamin'] == 'L') ? 'fa-person' : 'fa-person-dress';
 $avatar_color = ($pasien['jenis_kelamin'] == 'L') ? '#0284c7' : '#db2777';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pasien - <?= htmlspecialchars($pasien['nama']) ?></title>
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
        
        .profile-header { display: flex; align-items: center; gap: 20px; background: var(--card-white); padding: 24px; border-radius: var(--radius-box); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); margin-bottom: 24px; border: 1px solid var(--border-light); }
        .profile-pic { width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 2.5rem; flex-shrink: 0; }
        .profile-info h2 { margin: 0; font-size: 1.5rem; color: var(--text-main); }
        .profile-info p { margin: 5px 0 0 0; color: var(--text-muted); font-size: 0.9rem; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1.5fr; gap: 24px; }
        .card { background: var(--card-white); padding: 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06); margin-bottom: 24px; }
        .card-header-title { font-size: 1.1rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; color: var(--text-body); }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; color: var(--text-main); }
        .btn-primary { width: 100%; padding: 12px; background: var(--primary-blue); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; margin-top: 10px; }
        .btn-back { background: #e2e8f0; color: var(--text-body); padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; border: none; cursor: pointer; }
        
        .timeline { position: relative; padding-left: 20px; border-left: 2px solid var(--border-light); }
        .timeline-item { margin-bottom: 25px; position: relative; }
        .timeline-item::before { content: ''; position: absolute; left: -26px; top: 5px; width: 10px; height: 10px; border-radius: 50%; background: var(--primary-blue); border: 2px solid #fff; }
        .timeline-date { font-size: 0.8rem; color: var(--text-muted); margin-bottom: 5px; }
        .timeline-content { background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid var(--border-light); }
        .timeline-content h4 { margin: 0 0 10px 0; color: var(--text-main); font-size: 1rem; }
        .timeline-content p { margin: 0; font-size: 0.85rem; line-height: 1.5; color: var(--text-body); }
        .badge-doctor { display: inline-block; background: #e0f2fe; color: #0369a1; padding: 3px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; margin-bottom: 8px; }
        .alert-success { padding: 14px 18px; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span>SIMRS Terintegrasi</span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="pendaftaran_baru.php"><i class="fa-solid fa-user-plus"></i> Pendaftaran Pasien</a>
                <a href="data_pasien.php" class="active"><i class="fa-solid fa-address-book"></i> Data Pasien</a>
                <a href="jadwal_dokter.php"><i class="fa-solid fa-calendar-days"></i> Jadwal Dokter</a>
                <a href="sep_bpjs.php"><i class="fa-solid fa-id-card-clip"></i> Bridging BPJS (SEP)</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <a href="data_pasien.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                    <h1>Detail Pasien</h1>
                </div>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Petugas: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <?php if (isset($_GET['status']) && $_GET['status'] == 'updated'): ?>
                <div class="alert-success"><i class="fa-solid fa-check-circle"></i> Data pasien berhasil diperbarui!</div>
            <?php endif; ?>

            <!-- HEADER PROFIL PASIEN -->
            <div class="profile-header">
                <div class="profile-pic" style="background: <?= $avatar_color ?>;">
                    <i class="fa-solid <?= $avatar_icon ?>"></i>
                </div>
                <div class="profile-info">
                    <h2><?= strtoupper(htmlspecialchars($pasien['nama'])) ?></h2>
                    <p>No. RM: <strong><?= $pasien['no_rm'] ?></strong> | NIK: <?= $pasien['nik'] ?> | Tgl Lahir: <?= date('d-m-Y', strtotime($pasien['tanggal_lahir'])) ?></p>
                </div>
            </div>

            <div class="grid-2">
                <!-- FORM EDIT DATA -->
                <div class="card">
                    <div class="card-header-title"><i class="fa-solid fa-user-pen"></i> Edit Data Demografi</div>
                    <form action="detail_pasien.php" method="POST">
                        <input type="hidden" name="id_pasien_edit" value="<?= $pasien['id'] ?>">
                        <div class="form-group"><label>NIK</label><input type="text" name="nik" class="form-control" value="<?= htmlspecialchars($pasien['nik']) ?>" required></div>
                        <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($pasien['nama']) ?>" required></div>
                        <div class="form-group"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control" value="<?= $pasien['tanggal_lahir'] ?>" required></div>
                        <div class="form-group"><label>Jenis Kelamin</label><select name="jenis_kelamin" class="form-control"><option value="L" <?= $pasien['jenis_kelamin']=='L'?'selected':'' ?>>Laki-laki</option><option value="P" <?= $pasien['jenis_kelamin']=='P'?'selected':'' ?>>Perempuan</option></select></div>
                        <div class="form-group"><label>No. Telepon</label><input type="text" name="no_telepon" class="form-control" value="<?= htmlspecialchars($pasien['no_telepon']) ?>"></div>
                        <div class="form-group"><label>Kontak Darurat</label><input type="text" name="kontak_darurat" class="form-control" value="<?= htmlspecialchars($pasien['kontak_darurat']) ?>"></div>
                        <div class="form-group"><label>Alamat</label><textarea name="alamat" class="form-control" rows="3"><?= htmlspecialchars($pasien['alamat']) ?></textarea></div>
                        <button type="submit" class="btn-primary"><i class="fa-solid fa-save"></i> Simpan Perubahan</button>
                    </form>
                </div>

                <!-- RIWAYAT REKAM MEDIS -->
                <div class="card">
                    <div class="card-header-title"><i class="fa-solid fa-file-medical"></i> Riwayat Pelayanan Medis (Rekam Medis)</div>
                    <?php if(count($riwayat_rm) > 0): ?>
                        <div class="timeline">
                            <?php foreach($riwayat_rm as $rm): ?>
                                <div class="timeline-item">
                                    <div class="timeline-date"><?= date('d F Y', strtotime($rm['tanggal_kunjungan'])) ?> - <?= htmlspecialchars($rm['nama_poli']) ?></div>
                                    <div class="timeline-content">
                                        <span class="badge-doctor"><i class="fa-solid fa-user-doctor"></i> DPJP: <?= htmlspecialchars($rm['nama_dokter'] ?? 'Dokter Belum Diplot') ?></span>
                                        <h4>Diagnosa: <?= htmlspecialchars($rm['diagnosa'] ?? '-') ?></h4>
                                        <p><strong>Keluhan:</strong> <?= htmlspecialchars($rm['keluhan'] ?? '-') ?></p>
                                        <p><strong>Tatalaksana:</strong> <?= htmlspecialchars($rm['tatalaksana'] ?? '-') ?></p>
                                        <p><strong>Status Pasien:</strong> <?= htmlspecialchars($rm['status_pasien'] ?? '-') ?></p>
                                        
                                        <!-- Resep Obat -->
                                        <?php 
                                        $stmt_obat = $pdo->prepare("SELECT o.nama_obat, o.dosis, ro.aturan_pakai FROM resep_obat ro JOIN obat o ON ro.id_obat = o.id WHERE ro.id_kunjungan = ?");
                                        $stmt_obat->execute([$rm['id_kunjungan']]);
                                        $obats = $stmt_obat->fetchAll();
                                        ?>
                                        <?php if(count($obats) > 0): ?>
                                            <p style="margin-top:10px;"><strong>Resep Obat:</strong></p>
                                            <ul style="margin-left: 20px; font-size: 0.85rem;">
                                                <?php foreach($obats as $o): ?>
                                                    <li><?= htmlspecialchars($o['nama_obat']) ?> (<?= htmlspecialchars($o['dosis']) ?>) - S <?= htmlspecialchars($o['aturan_pakai']) ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--text-muted); padding: 30px;">Belum ada riwayat rekam medis untuk pasien ini.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>