<?php
session_start();

// Cek apakah user sudah login dan apakah role-nya admin_user
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin_user') {
    header("Location: ../../index.php");
    exit;
}

require '../../config/database.php';

// Ambil data user dari session
 $nama_user = $_SESSION['nama_lengkap'] ?? 'Admin';

// Menu khusus admin_user
 $current_menus = [
    ['link' => 'manajemen_user.php', 'text' => 'Manajemen User', 'icon' => 'fa-users-gear'],
    ['link' => 'data_tarif.php', 'text' => 'Data Tarif Layanan', 'icon' => 'fa-tags'],
    ['link' => 'data_jadwal_dokter.php', 'text' => 'Manajemen Jadwal Dokter', 'icon' => 'fa-calendar-days'],
    ['link' => 'data_informasi.php', 'text' => 'Manajemen Informasi', 'icon' => 'fa-newspaper']
];

 $pesan = '';

// Proses Hapus Jadwal
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hapus_jadwal'])) {
    $id_jadwal = $_POST['id_jadwal'];
    try {
        $stmt_del = $pdo->prepare("DELETE FROM jadwal_dokter WHERE id = ?");
        $stmt_del->execute([$id_jadwal]);
        $pesan = "<div class='alert-success'><i class='fa-solid fa-circle-check'></i> Jadwal praktek berhasil dihapus!</div>";
    } catch (PDOException $e) {
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal menghapus jadwal: " . $e->getMessage() . "</div>";
    }
}

// Proses Tambah Jadwal Baru (Mendukung Harian & Rentang Hari)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_jadwal'])) {
    $id_dokter = $_POST['id_dokter'];
    $hari_input = $_POST['hari'];
    $jam_mulai = $_POST['jam_mulai'];
    $jam_selesai = $_POST['jam_selesai'];
    $kuota = $_POST['kuota'];

    // Definisikan array hari berdasarkan input
    $daftar_hari = [];
    if ($hari_input === 'Senin-Jumat') {
        $daftar_hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
    } elseif ($hari_input === 'Senin-Sabtu') {
        $daftar_hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    } else {
        // Jika memilih hari tunggal biasa
        $daftar_hari = [$hari_input];
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO jadwal_dokter (id_dokter, hari, jam_mulai, jam_selesai, kuota) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($daftar_hari as $h) {
            $stmt->execute([$id_dokter, $h, $jam_mulai, $jam_selesai, $kuota]);
        }
        
        $pdo->commit();
        $pesan = "<div class='alert-success'><i class='fa-solid fa-circle-check'></i> Jadwal praktek (" . count($daftar_hari) . " hari) berhasil ditambahkan!</div>";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal menambahkan jadwal: " . $e->getMessage() . "</div>";
    }
}

// 1. Ambil data list dokter dari tabel 'pengguna' untuk dropdown form (PERBAIKAN ERROR)
 $stmt_dokter = $pdo->query("
    SELECT u.id, u.nama_lengkap, p.nama_poli 
    FROM pengguna u 
    LEFT JOIN poliklinik p ON u.id_poli = p.id 
    WHERE u.peran = 'dokter' 
    ORDER BY u.nama_lengkap ASC
");
 $list_dokter = $stmt_dokter->fetchAll();

// 2. Ambil data jadwal dokter untuk tabel utama
 $stmt_jadwal = $pdo->query("
    SELECT j.id, u.nama_lengkap AS nama_dokter, p.nama_poli, j.hari, j.jam_mulai, j.jam_selesai, j.kuota
    FROM jadwal_dokter j
    JOIN pengguna u ON j.id_dokter = u.id
    LEFT JOIN poliklinik p ON u.id_poli = p.id
    ORDER BY FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), j.jam_mulai ASC
");
 $data_jadwal = $stmt_jadwal->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Jadwal Dokter | E-Clinic System</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-workspace: #f4f9fd; --sidebar-bg: #073b61; --sidebar-hover: rgba(255, 255, 255, 0.08);
            --card-white: #ffffff; --text-main: #0a2540; --text-body: #475569; --text-muted: #94a3b8;
            --border-light: #e6eff7; --primary-blue: #0284c7; --primary-dark: #0369a1;
            --accent-blue: #38bdf8; --radius-box: 14px; --danger: #ef4444;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        .dashboard-container { display: flex;
    min-height: 100vh;
    width: 100%;
    align-items: flex-start; }
        .sidebar {  width: 270px; /* LEBAR KONSISTEN */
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
    overflow-y: auto; /* JIKA MENU PANJANG, SIDEBAR BISA SCROLL SENDIRI */ }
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
        
        .main-content { flex-grow: 1;
    padding: 30px 40px;
    overflow-x: hidden;
    width: calc(100% - 270px); }
        .navbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: var(--card-white); padding: 18px 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); }
        .navbar h1 { font-size: 1.4rem; color: var(--text-main); font-weight: 700; }
        .user-profile { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 40px; height: 40px; background: var(--primary-blue); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; }
        
        .management-grid { display: grid; grid-template-columns: 1.9fr 1.1fr; gap: 24px; }
        .form-container, .table-container { background: var(--card-white); padding: 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06); }
        .card-header-title { font-size: 1.1rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; }
        .btn-primary { width: 100%; padding: 12px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border: none; border-radius: 8px; color: #ffffff; font-weight: 600; cursor: pointer; }
        
        .table-responsive { width: 100%; overflow-x: auto; }
        .custom-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem; }
        .custom-table th { background: #f8fafc; color: var(--text-muted); font-weight: 600; padding: 14px 16px; border-bottom: 2px solid var(--border-light); }
        .custom-table td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); color: var(--text-body); }
        
        .btn-delete { background: #fee2e2; color: #b91c1c; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; }
        .btn-delete:hover { background: #ef4444; color: white; }
        .badge-day { background: #e0f2fe; color: #0369a1; padding: 4px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; }
        
        .alert-success, .alert-danger { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; display: flex; gap: 10px; align-items: center; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-danger { background: #fee2e2; color: #991b1b; }

        @media (max-width: 1024px) { .management-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span>Admin Utama</span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <?php foreach ($current_menus as $menu): ?>
                    <a href="<?= $menu['link'] ?>" class="<?= basename($_SERVER['PHP_SELF']) == $menu['link'] ? 'active' : '' ?>">
                        <i class="fa-solid <?= $menu['icon'] ?>"></i> <?= $menu['text'] ?>
                    </a>
                <?php endforeach; ?>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <div>
                    <h1>Manajemen Jadwal Dokter</h1>
                    <p style="margin-top: 4px; color: var(--text-muted); font-size: 0.85rem;">Atur alokasi hari operasional, jam pelayanan, dan kuota pasien dokter.</p>
                </div>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Admin: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <div class="management-grid">
                <!-- TABEL JADWAL -->
                <div class="table-container">
                    <div class="card-header-title"><i class="fa-solid fa-calendar-week"></i> Master Jadwal Praktek Dokter</div>
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Nama Dokter</th><th>Poliklinik</th><th>Hari</th><th>Jam Kerja</th><th>Kuota</th><th style="text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($data_jadwal) > 0): ?>
                                    <?php foreach ($data_jadwal as $row): ?>
                                    <tr>
                                        <td style="font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($row['nama_dokter']) ?></td>
                                        <td><?= htmlspecialchars($row['nama_poli'] ?? '-') ?></td>
                                        <td><span class="badge-day"><?= htmlspecialchars($row['hari']) ?></span></td>
                                        <td><i class="fa-regular fa-clock" style="color: var(--text-muted); margin-right: 4px;"></i> <?= date('H:i', strtotime($row['jam_mulai'])) ?> - <?= date('H:i', strtotime($row['jam_selesai'])) ?></td>
                                        <td style="font-weight: 600; color: var(--primary-dark);"><?= htmlspecialchars($row['kuota']) ?> Pasien</td>
                                        <td style="text-align: center;">
                                            <form action="" method="POST" onsubmit="return confirm('Yakin ingin menghapus jadwal ini?');" style="display:inline;">
                                                <input type="hidden" name="id_jadwal" value="<?= $row['id'] ?>">
                                                <button type="submit" name="hapus_jadwal" class="btn-delete"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="text-align: center; color: var(--text-muted); padding: 24px;">Belum ada jadwal praktek dokter yang didaftarkan.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- FORM TAMBAH JADWAL -->
                <div class="form-container">
                    <div class="card-header-title"><i class="fa-solid fa-calendar-plus"></i> Tambah Jadwal Praktek</div>
                    <?= $pesan; ?>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Pilih Dokter</label>
                            <select name="id_dokter" class="form-control" required>
                                <option value="">-- Pilih Dokter Terdaftar --</option>
                                <?php if (count($list_dokter) > 0): ?>
                                    <?php foreach ($list_dokter as $doc): ?>
                                        <option value="<?= $doc['id'] ?>"><?= htmlspecialchars($doc['nama_lengkap']) ?> (<?= $doc['nama_poli'] ? htmlspecialchars($doc['nama_poli']) : 'Umum' ?>)</option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>Belum ada dokter terdaftar</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Hari Praktek</label>
                            <select name="hari" class="form-control" required>
                                <option value="">-- Pilih Opsi Hari --</option>
                                <optgroup label="Pilihan Rentang Hari">
                                    <option value="Senin-Jumat">Senin s/d Jumat</option>
                                    <option value="Senin-Sabtu">Senin s/d Sabtu</option>
                                </optgroup>
                                <optgroup label="Pilihan Per Hari">
                                    <option value="Senin">Senin</option>
                                    <option value="Selasa">Selasa</option>
                                    <option value="Rabu">Rabu</option>
                                    <option value="Kamis">Kamis</option>
                                    <option value="Jumat">Jumat</option>
                                    <option value="Sabtu">Sabtu</option>
                                    <option value="Minggu">Minggu</option>
                                </optgroup>
                            </select>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <div class="form-group" style="flex: 1;">
                                <label>Jam Mulai</label>
                                <input type="time" name="jam_mulai" class="form-control" required>
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label>Jam Selesai</label>
                                <input type="time" name="jam_selesai" class="form-control" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Kuota Pasien / Hari</label>
                            <input type="number" name="kuota" class="form-control" placeholder="Contoh: 30" min="1" required>
                        </div>
                        <button type="submit" name="tambah_jadwal" class="btn-primary"><i class="fa-solid fa-calendar-check"></i> Rilis Jadwal Praktek</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>