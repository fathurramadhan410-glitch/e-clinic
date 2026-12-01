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

// ==========================================
// 1. PROSES TAMBAH USER BARU
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_user'])) {
    $nama_lengkap = $_POST['nama_lengkap'];
    $nama_pengguna = $_POST['nama_pengguna'];
    $kata_sandi = password_hash($_POST['kata_sandi'], PASSWORD_DEFAULT);
    $peran = $_POST['peran'];
    
    // Dropdown poli wajib diisi jika perannya admin_poli atau dokter
    $butuh_poli = ($peran === 'dokter' || $peran === 'admin_poli');
    $id_poli = ($butuh_poli && !empty($_POST['id_poli'])) ? $_POST['id_poli'] : null;

    try {
        $stmt = $pdo->prepare("INSERT INTO pengguna (nama_lengkap, nama_pengguna, kata_sandi, peran, id_poli) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nama_lengkap, $nama_pengguna, $kata_sandi, $peran, $id_poli]);
        $pesan = "<div class='alert-success'><i class='fa-solid fa-circle-check'></i> Pengguna baru berhasil ditambahkan!</div>";
    } catch (PDOException $e) {
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal menambah pengguna: " . $e->getMessage() . "</div>";
    }
}

// ==========================================
// 2. PROSES UPDATE/EDIT DATA USER
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ubah_user'])) {
    $id_user = $_POST['id_user'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $nama_pengguna = $_POST['nama_pengguna'];
    $peran = $_POST['peran'];
    
    // Dropdown poli wajib diisi jika perannya admin_poli atau dokter
    $butuh_poli = ($peran === 'dokter' || $peran === 'admin_poli');
    $id_poli = ($butuh_poli && !empty($_POST['id_poli'])) ? $_POST['id_poli'] : null;

    try {
        $stmt = $pdo->prepare("UPDATE pengguna SET nama_lengkap = ?, nama_pengguna = ?, peran = ?, id_poli = ? WHERE id = ?");
        $stmt->execute([$nama_lengkap, $nama_pengguna, $peran, $id_poli, $id_user]);
        $pesan = "<div class='alert-success'><i class='fa-solid fa-user-pen'></i> Data pengguna berhasil diperbarui!</div>";
    } catch (PDOException $e) {
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal memperbarui data: " . $e->getMessage() . "</div>";
    }
}

// ==========================================
// 3. PROSES RESET PASSWORD (Default: 123456)
// ==========================================
if (isset($_GET['aksi']) && $_GET['aksi'] === 'reset' && isset($_GET['id'])) {
    $id_target = $_GET['id'];
    $password_default = password_hash('123456', PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("UPDATE pengguna SET kata_sandi = ? WHERE id = ?");
        $stmt->execute([$password_default, $id_target]);
        $pesan = "<div class='alert-success'><i class='fa-solid fa-key'></i> Password berhasil di-reset menjadi <strong>123456</strong>!</div>";
    } catch (PDOException $e) {
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal mereset password: " . $e->getMessage() . "</div>";
    }
}

// ==========================================
// 4. PROSES HAPUS USER
// ==========================================
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id'])) {
    $id_target = $_GET['id'];
    $session_id_aktif = $_SESSION['id_user'] ?? $_SESSION['id'] ?? $_SESSION['id_pengguna'] ?? null;

    if ($session_id_aktif !== null && $id_target == $session_id_aktif) {
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-triangle-exclamation'></i> Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!</div>";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM pengguna WHERE id = ?");
            $stmt->execute([$id_target]);
            $pesan = "<div class='alert-success'><i class='fa-solid fa-trash-can'></i> Akun pengguna berhasil dihapus dari sistem!</div>";
        } catch (PDOException $e) {
            $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal menghapus user: " . $e->getMessage() . "</div>";
        }
    }
}

// Ambil data poliklinik untuk dropdown form
 $list_poli = $pdo->query("SELECT id, nama_poli FROM poliklinik ORDER BY nama_poli ASC")->fetchAll();

// Ambil semua data pengguna beserta nama polikliniknya jika ada
 $stmt_users = $pdo->query("
    SELECT u.id, u.nama_lengkap, u.nama_pengguna, u.peran, u.id_poli, p.nama_poli 
    FROM pengguna u
    LEFT JOIN poliklinik p ON u.id_poli = p.id
    ORDER BY u.id DESC
");
 $data_users = $stmt_users->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User | E-Clinic System</title>
    
    <!-- Google Fonts & Font Awesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
            --radius-box: 16px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: var(--bg-workspace);
            min-height: 100vh;
            color: var(--text-body);
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
            width: 100%;
            align-items: flex-start;
        }

        /* SIDEBAR */
        .sidebar {
            width: 270px; /* LEBAR KONSISTEN */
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
            overflow-y: auto; /* JIKA MENU PANJANG, SIDEBAR BISA SCROLL SENDIRI */
        }

        .sidebar-header {
            text-align: center;
            padding-bottom: 28px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 28px;
        }

        .sidebar-header .logo-icon { font-size: 2.4rem; color: #38bdf8; margin-bottom: 10px; }
        .sidebar-header h3 { font-size: 1.25rem; font-weight: 700; color: #f8fafc; }
        .sidebar-header span { font-size: 0.75rem; color: #38bdf8; text-transform: uppercase; letter-spacing: 1.5px; display: block; margin-top: 4px; font-weight: 600; }

        .sidebar-menu { display: flex; flex-direction: column; gap: 6px; flex-grow: 1; }
        .sidebar-menu a { display: flex; align-items: center; gap: 14px; color: #cbd5e1; text-decoration: none; padding: 12px 16px; border-radius: 12px; font-size: 0.9rem; font-weight: 500; transition: all 0.25s ease; }
        .sidebar-menu a i { font-size: 1.05rem; width: 24px; text-align: center; color: #94a3b8; }
        .sidebar-menu a:hover { background: var(--sidebar-hover); color: #ffffff; }
        .sidebar-menu a.active { background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); color: #ffffff; font-weight: 600; box-shadow: 0 4px 14px rgba(2, 132, 199, 0.3); }
        .sidebar-menu a.active i { color: #ffffff; }
        .sidebar-menu a.logout-btn { margin-top: auto; background: rgba(239, 68, 68, 0.1); color: #fca5a5; }
        .sidebar-menu a.logout-btn:hover { background: #ef4444; color: #ffffff; }

        /* MAIN CONTENT */
        .main-content {  flex-grow: 1;
    padding: 30px 40px;
    overflow-x: hidden;
    width: calc(100% - 270px); /* MENYESUIKAN SISA LEBAR DARI SIDEBAR */ }

        /* NAVBAR */
        .navbar { display: flex; justify-content: space-between; align-items: center; background: var(--card-white); padding: 18px 28px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .navbar h1 { font-size: 1.4rem; color: var(--text-main); font-weight: 700; }
        .user-profile { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 42px; height: 42px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; }

        /* GRID */
        .management-grid { display: grid; grid-template-columns: 1.9fr 1.1fr; gap: 24px; }
        .form-container, .table-container { background: var(--card-white); padding: 28px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02); }
        .card-header-title { font-size: 1.15rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .card-header-title i { color: var(--primary-blue); }

        /* INPUTS */
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-body); margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; color: var(--text-main); }
        .form-control:focus { outline: none; border-color: var(--primary-blue); background: #ffffff; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15); }
        
        .btn-primary { width: 100%; padding: 12px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border: none; border-radius: 8px; color: #ffffff; font-size: 0.9rem; font-weight: 600; cursor: pointer; }
        .btn-primary-modal { padding: 10px 20px; background: var(--primary-blue); border: none; border-radius: 6px; color: white; font-weight: 600; cursor: pointer; }
        .btn-secondary-modal { padding: 10px 20px; background: #e2e8f0; border: none; border-radius: 6px; color: var(--text-body); font-weight: 600; cursor: pointer; margin-right: 8px; }

        /* NOTIFIKASI */
        .alert-success, .alert-danger { padding: 12px 16px; border-radius: 8px; font-size: 0.85rem; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        /* TABLE */
        .table-responsive { width: 100%; overflow-x: auto; }
        .custom-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem; }
        .custom-table th { background: #f8fafc; color: var(--text-muted); font-weight: 600; padding: 14px 16px; border-bottom: 2px solid var(--border-light); }
        .custom-table td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); color: var(--text-body); vertical-align: middle; }
        
        .badge-role { padding: 4px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 600; text-transform: capitalize; }
        .badge-admin { background: #fee2e2; color: #991b1b; }
        .badge-admin-poli { background: #fae8ff; color: #86198f; }
        .badge-dokter { background: #e0f2fe; color: #0369a1; }
        .badge-pendaftaran { background: #f0fdf4; color: #166534; }
        /* TAMBAHAN BADGE UNTUK KASIR & FARMASI */
        .badge-kasir { background: #fef3c7; color: #d97706; }
        .badge-farmasi { background: #dbeafe; color: #1e40af; }

        /* BUTTON ACTIONS */
        .action-buttons { display: flex; gap: 4px; }
        .btn-action { padding: 6px 10px; border-radius: 6px; font-size: 0.8rem; text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 4px; border: none; cursor: pointer; }
        .btn-edit { background-color: #e0f2fe; color: #0369a1; }
        .btn-edit:hover { background-color: #0284c7; color: white; }
        .btn-reset { background-color: #fef3c7; color: #d97706; }
        .btn-reset:hover { background-color: #f59e0b; color: white; }
        .btn-delete { background-color: #fee2e2; color: #dc2626; }
        .btn-delete:hover { background-color: #ef4444; color: white; }

        /* NATIVE CSS MODAL BOX SYSTEM */
        .custom-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 1000; align-items: center; justify-content: center; }
        .custom-modal.show { display: flex; }
        .modal-content { background: white; border-radius: 12px; width: 500px; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); border: 1px solid var(--border-light); position: relative; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--border-light); padding-bottom: 12px; }
        .modal-header h4 { font-size: 1.1rem; color: var(--text-main); font-weight: 700; }
        .modal-close-x { background: none; border: none; font-size: 1.2rem; color: var(--text-muted); cursor: pointer; }
        .modal-footer { display: flex; justify-content: flex-end; margin-top: 20px; border-top: 1px solid var(--border-light); padding-top: 16px; }

        @media (max-width: 1024px) { .management-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <!-- SIDEBAR CONTAINER -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span>Sistem Informasi Klinis</span>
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

        <!-- MAIN APP CONTENT WORKSPACE -->
        <div class="main-content">
            <!-- TOP NAVBAR -->
            <div class="navbar">
                <div>
                    <h1>Manajemen Pengguna Aplikasi</h1>
                    <p style="margin-top: 4px; color: var(--text-muted); font-size: 0.85rem;">Kelola hak otoritas admin utama, admin poliklinik, tenaga medis dokter, serta staf bagian pendaftaran, kasir, dan farmasi.</p>
                </div>
                <div class="navbar-user">
                    <div class="user-profile">
                        <span style="font-size: 0.85rem; margin-right: 4px; color: var(--text-muted);">Otoritas: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                        <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                    </div>
                </div>
            </div>

            <!-- DUA KOLOM UTAMA -->
            <div class="management-grid">
                <!-- SEBELAH KIRI: MASTER DATA USER AKTIF -->
                <div class="table-container">
                    <div class="card-header-title"><i class="fa-solid fa-users"></i> Master Data Otoritas Terdaftar</div>

                    <?= $pesan; ?>

                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Nama Lengkap</th>
                                    <th>Username</th>
                                    <th>Peran</th>
                                    <th>Unit Alokasi</th>
                                    <th style="text-align: center; width: 230px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($data_users) > 0): ?>
                                    <?php foreach ($data_users as $row): ?>
                                        <tr>
                                            <td style="font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                            <td><code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 0.85rem;"><?= htmlspecialchars($row['nama_pengguna']) ?></code></td>
                                            <td>
                                                <?php 
                                                    $badge_class = 'badge-pendaftaran';
                                                    if($row['peran'] === 'admin_user') $badge_class = 'badge-admin';
                                                    if($row['peran'] === 'admin_poli') $badge_class = 'badge-admin-poli';
                                                    if($row['peran'] === 'dokter') $badge_class = 'badge-dokter';
                                                    if($row['peran'] === 'kasir') $badge_class = 'badge-kasir';
                                                    if($row['peran'] === 'farmasi') $badge_class = 'badge-farmasi';
                                                    
                                                    // Rapikan teks tampilan peran
                                                    $display_role = str_replace('_', ' ', $row['peran']);
                                                ?>
                                                <span class="badge-role <?= $badge_class ?>"><?= htmlspecialchars($display_role) ?></span>
                                            </td>
                                            <td>
                                                <?php if ($row['peran'] === 'dokter' || $row['peran'] === 'admin_poli'): ?>
                                                    <?= htmlspecialchars($row['nama_poli'] ?? 'Belum Diplot') ?>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-style: italic;">Umum / Front Office</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <!-- Tombol Edit Data -->
                                                    <button type="button" class="btn-action btn-edit" 
                                                            onclick="openEditModal('<?= $row['id'] ?>', '<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES) ?>', '<?= htmlspecialchars($row['nama_pengguna'], ENT_QUOTES) ?>', '<?= $row['peran'] ?>', '<?= $row['id_poli'] ?>')">
                                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                                    </button>

                                                    <!-- Tombol Reset Password -->
                                                    <a href="?aksi=reset&id=<?= $row['id'] ?>" class="btn-action btn-reset" onclick="return confirm('Reset password user ini menjadi \'123456\'?')">
                                                        <i class="fa-solid fa-key"></i> Key
                                                    </a>
                                                    
                                                    <!-- Tombol Hapus -->
                                                    <a href="?aksi=hapus&id=<?= $row['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Hapus permanen akun <?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES) ?>?')">
                                                        <i class="fa-solid fa-trash-can"></i> Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" style="text-align: center; color: var(--text-muted); padding: 24px;">Belum ada data pengguna.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- SEBELAH KANAN: FORM INPUT TAMBAH USER BARU -->
                <div class="form-container">
                    <div class="card-header-title"><i class="fa-solid fa-user-plus"></i> Registrasi Akun Baru</div>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap Anggota</label>
                            <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="nama_pengguna">Username Sistem</label>
                            <input type="text" name="nama_pengguna" id="nama_pengguna" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="kata_sandi">Kata Sandi (Password)</label>
                            <input type="password" name="kata_sandi" id="kata_sandi" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="peran">Peran Otoritas (Role)</label>
                            <select name="peran" id="peran" class="form-control" onchange="togglePoliDropdown('peran', 'group_poli', 'id_poli')" required>
                                <option value="">-- Pilih Otoritas --</option>
                                <option value="admin_user">Admin Utama</option>
                                <option value="admin_poli">Admin Poli</option>
                                <option value="dokter">Dokter Spesialis</option>
                                <option value="pendaftaran">Bagian Pendaftaran</option>
                                <option value="kasir">Kasir & Keuangan</option>
                                <option value="farmasi">Farmasi & Apotek</option>
                            </select>
                        </div>
                        
                        <!-- Dropdown Poliklinik (Muncul dinamis jika Admin Poli / Dokter dipilih) -->
                        <div class="form-group" id="group_poli" style="display: none;">
                            <label for="id_poli">Alokasi Poliklinik</label>
                            <select name="id_poli" id="id_poli" class="form-control">
                                <option value="">-- Pilih Poliklinik --</option>
                                <?php foreach ($list_poli as $poli): ?>
                                    <option value="<?= $poli['id'] ?>"><?= htmlspecialchars($poli['nama_poli']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" name="tambah_user" class="btn-primary"><i class="fa-solid fa-user-check"></i> Daftarkan Pengguna Baru</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ==========================================
    MODAL POPUP EDIT DATA USER (HIDDEN BY DEFAULT)
    ========================================== -->
    <div id="editModal" class="custom-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4><i class="fa-solid fa-user-pen"></i> Ubah Otoritas Pengguna</h4>
                <button type="button" class="modal-close-x" onclick="closeEditModal()">&times;</button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="id_user" id="edit_id_user">

                <div class="form-group">
                    <label for="edit_nama_lengkap">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" id="edit_nama_lengkap" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_nama_pengguna">Username</label>
                    <input type="text" name="edit_nama_pengguna" id="edit_nama_pengguna" class="form-control" readonly style="background: #e2e8f0; cursor: not-allowed;">
                    <input type="hidden" name="nama_pengguna" id="edit_nama_pengguna_hidden">
                </div>
                <div class="form-group">
                    <label for="edit_peran">Peran Otoritas (Role)</label>
                    <select name="peran" id="edit_peran" class="form-control" onchange="togglePoliDropdown('edit_peran', 'edit_group_poli', 'edit_id_poli')" required>
                        <option value="admin_user">Admin Utama</option>
                        <option value="admin_poli">Admin Poli</option>
                        <option value="dokter">Dokter Spesialis</option>
                        <option value="pendaftaran">Pendaftaran</option>
                        <option value="kasir">Kasir & Keuangan</option>
                        <option value="farmasi">Farmasi & Apotek</option>
                    </select>
                </div>
                
                <!-- Dropdown Poliklinik Modal -->
                <div class="form-group" id="edit_group_poli" style="display: none;">
                    <label for="edit_id_poli">Alokasi Poliklinik</label>
                    <select name="id_poli" id="edit_id_poli" class="form-control">
                        <option value="">-- Pilih Poliklinik --</option>
                        <?php foreach ($list_poli as $poli): ?>
                            <option value="<?= $poli['id'] ?>"><?= htmlspecialchars($poli['nama_poli']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary-modal" onclick="closeEditModal()">Batal</button>
                    <button type="submit" name="ubah_user" class="btn-primary-modal">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- JAVASCRIPT LOGIC INTERAKTIF -->
    <script>
    // Logika menampilkan input poliklinik untuk Dokter dan Admin Poli
    function togglePoliDropdown(selectId, groupId, inputPoliId) {
        const peranSelect = document.getElementById(selectId);
        const poliGroup = document.getElementById(groupId);
        const poliSelect = document.getElementById(inputPoliId);
        
        // Muncul jika role adalah 'dokter' ATAU 'admin_poli'
        if (peranSelect.value === 'dokter' || peranSelect.value === 'admin_poli') {
            poliGroup.style.display = 'block';
            poliSelect.setAttribute('required', 'required');
        } else {
            poliGroup.style.display = 'none';
            poliSelect.removeAttribute('required');
            poliSelect.value = ''; 
        }
    }

    function openEditModal(id, nama, username, peran, idPoli) {
        document.getElementById('edit_id_user').value = id;
        document.getElementById('edit_nama_lengkap').value = nama;
        document.getElementById('edit_nama_pengguna').value = username;
        document.getElementById('edit_nama_pengguna_hidden').value = username;
        document.getElementById('edit_peran').value = peran;
        
        togglePoliDropdown('edit_peran', 'edit_group_poli', 'edit_id_poli');
        
        if(peran === 'dokter' || peran === 'admin_poli') {
            document.getElementById('edit_id_poli').value = idPoli;
        }

        document.getElementById('editModal').classList.add('show');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.remove('show');
    }

    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target == modal) {
            modal.classList.remove('show');
        }
    }
    </script>

</body>
</html>