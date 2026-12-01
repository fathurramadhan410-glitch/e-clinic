<?php
session_start();
if (!isset($_SESSION['user_id'])) { 
    header("Location: ../../index.php"); 
    exit; 
}

require '../../config/database.php';

$nama_user = $_SESSION['nama_lengkap'];

// Pemetaan untuk filter (Key: untuk URL, Value: untuk Database/Tampilan)
$hari_list = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

// Tentukan hari default (hari ini) dalam Bahasa Indonesia
$hari_ini = date('l');
$map_indo = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];
$default_hari = $map_indo[$hari_ini];

$hari_filter = isset($_GET['hari']) ? $_GET['hari'] : $default_hari;

// Query dengan filter Hari Bahasa Indonesia
$stmt_jadwal = $pdo->prepare("
    SELECT j.id, u.nama_lengkap AS nama_dokter, p.nama_poli, j.hari, j.jam_mulai, j.jam_selesai, j.kuota
    FROM jadwal_dokter j
    JOIN pengguna u ON j.id_dokter = u.id
    LEFT JOIN poliklinik p ON u.id_poli = p.id
    WHERE j.hari = :hari
    ORDER BY j.jam_mulai ASC
");
$stmt_jadwal->execute(['hari' => $hari_filter]);
$data_jadwal = $stmt_jadwal->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal & Antrean Dokter | E-Clinic System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-workspace: #f8fafc;
            --sidebar-bg: #073b61;
            --sidebar-hover: rgba(255, 255, 255, 0.08);
            --card-white: #ffffff;
            --text-main: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
            --border-light: #e2e8f0;
            --primary-blue: #0284c7;
            --primary-dark: #0369a1;
            --accent-blue: #38bdf8;
            --radius-box: 16px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        .dashboard-container { display: flex; min-height: 100vh; width: 100%; }

        .sidebar { width: 270px; /* LEBAR KONSISTEN */
    height: 100vh; /* TINGGI SEPANJANG LAYAR */
    position: sticky; /* MENETAP SAAT SCROLL */
    top: 0;
    background: #073b61; /* Warna navy standar */
    color: #ffffff;
    padding: 30px 18px;
    display: flex;
    flex-direction: column;
    flex-shrink: 0; /* MENCEGAH SIDEBAR MENYUSUT */
    box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15);
    z-index: 10;
    overflow-y: auto;  }
        .sidebar-header { text-align: center; padding-bottom: 28px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); margin-bottom: 28px; }
        .logo-icon { font-size: 2.4rem; color: var(--accent-blue); margin-bottom: 10px; }
        .sidebar-header h3 { font-size: 1.5rem; font-weight: 700; color: #ffffff; margin: 10px 0 5px 0; }
        .sidebar-header span { display: block; font-size: 0.8rem; font-weight: 600; color: var(--accent-blue); letter-spacing: 1px; text-transform: uppercase; }
        .sidebar-menu { display: flex; flex-direction: column; gap: 6px; flex-grow: 1; }
        .sidebar-menu a { display: flex; align-items: center; gap: 14px; color: #cbd5e1; text-decoration: none; padding: 12px 16px; border-radius: 12px; font-size: 0.9rem; font-weight: 500; transition: all 0.2s; }
        .sidebar-menu a:hover { background: var(--sidebar-hover); color: #ffffff; }
        .sidebar-menu a.active { background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); color: #ffffff; }
        .logout-btn { margin-top: auto; background: rgba(239, 68, 68, 0.1); color: #fca5a5; }

        .main-content { flex-grow: 1; padding: 32px 40px; }
        .navbar { display: flex; justify-content: space-between; align-items: center; background: var(--card-white); padding: 18px 28px; border-radius: var(--radius-box); border: 1px solid var(--border-light); margin-bottom: 24px; }
        .filter-nav { margin-bottom: 20px; }
        .btn-filter { padding: 8px 16px; border-radius: 20px; border: 1px solid var(--border-light); background: white; text-decoration: none; color: var(--text-muted); font-size: 0.85rem; margin-right: 8px; transition: 0.2s; }
        .btn-filter.active { background: var(--primary-blue); color: white; border-color: var(--primary-blue); }
        .card { background: var(--card-white); padding: 24px; border-radius: var(--radius-box); border: 1px solid var(--border-light); }
        .jadwal-item { display: flex; justify-content: space-between; align-items: center; padding: 16px; border-bottom: 1px solid var(--border-light); }
        .jadwal-item:last-child { border-bottom: none; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
            <h3>E-Clinic System</h3>
            <span>SIMRS TERINTEGRASI</span>
        </div>
        <div class="sidebar-menu">
            <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="pendaftaran_baru.php"><i class="fa-solid fa-user-plus"></i> Pendaftaran Pasien</a>
            <a href="data_pasien.php"><i class="fa-solid fa-address-book"></i> Data Pasien</a>
            <a href="jadwal_dokter.php" class="active"><i class="fa-solid fa-calendar-days"></i> Jadwal Dokter</a>
            <a href="sep_bpjs.php"><i class="fa-solid fa-id-card-clip"></i> Bridging BPJS (SEP)</a>
            <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
        </div>
    </div>

    <div class="main-content">
        <div class="navbar">
            <h1 style="font-size: 1.5rem; color: var(--text-main);">Jadwal Praktik Dokter</h1>
            <div class="user-profile">
                <span style="font-size: 0.85rem; color: var(--text-muted);">Petugas: <strong><?= htmlspecialchars($nama_user) ?></strong></span>
            </div>
        </div>

        <div class="filter-nav">
            <?php foreach($hari_list as $h): ?>
                <a href="?hari=<?= $h ?>" class="btn-filter <?= ($hari_filter == $h) ? 'active' : '' ?>"><?= $h ?></a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <?php if (count($data_jadwal) > 0): ?>
                <?php foreach ($data_jadwal as $j): ?>
                    <div class="jadwal-item">
                        <div>
                            <h4 style="color: var(--text-main);"><?= htmlspecialchars($j['nama_dokter']) ?></h4>
                            <p style="font-size: 0.85rem; color: var(--text-muted);"><?= htmlspecialchars($j['nama_poli']) ?></p>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: 600; font-size: 0.9rem;">
                                <i class="fa-regular fa-clock"></i> <?= substr($j['jam_mulai'],0,5) ?> - <?= substr($j['jam_selesai'],0,5) ?>
                            </div>
                            <div style="color: var(--primary-dark); font-weight: 700;">Kuota: <?= $j['kuota'] ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-muted); padding: 20px;">Tidak ada jadwal praktik pada hari <?= $hari_filter ?>.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>