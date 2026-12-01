<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin_user') { 
    header("Location: ../../index.php"); 
    exit; 
}
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Admin';
 $current_menus = [
    ['link' => 'manajemen_user.php', 'text' => 'Manajemen User', 'icon' => 'fa-users-gear'],
    ['link' => 'data_tarif.php', 'text' => 'Data Tarif Layanan', 'icon' => 'fa-tags'],
    ['link' => 'data_jadwal_dokter.php', 'text' => 'Manajemen Jadwal Dokter', 'icon' => 'fa-calendar-days'],
    ['link' => 'data_informasi.php', 'text' => 'Manajemen Informasi', 'icon' => 'fa-newspaper']
];

 $pesan = '';

// ==========================================
// 1. PROSES TAMBAH TARIF
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_tarif'])) {
    $nama_layanan = trim($_POST['nama_layanan']);
    $kategori = $_POST['kategori'];
    $harga = $_POST['harga'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO tarif_layanan (nama_layanan, kategori, harga) VALUES (?, ?, ?)");
        $stmt->execute([$nama_layanan, $kategori, $harga]);
        $pesan = "<div class='alert-success'><i class='fa-solid fa-circle-check'></i> Tarif layanan baru berhasil ditambahkan!</div>";
    } catch (PDOException $e) {
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal menambah tarif: " . $e->getMessage() . "</div>";
    }
}

// ==========================================
// 2. PROSES UPDATE TARIF
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_tarif'])) {
    $id_tarif = $_POST['id_tarif'];
    $nama_layanan = trim($_POST['nama_layanan']);
    $kategori = $_POST['kategori'];
    $harga = $_POST['harga'];
    
    try {
        $stmt = $pdo->prepare("UPDATE tarif_layanan SET nama_layanan = ?, kategori = ?, harga = ? WHERE id = ?");
        $stmt->execute([$nama_layanan, $kategori, $harga, $id_tarif]);
        $pesan = "<div class='alert-success'><i class='fa-solid fa-user-pen'></i> Data tarif berhasil diperbarui!</div>";
    } catch (PDOException $e) {
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal memperbarui tarif: " . $e->getMessage() . "</div>";
    }
}

// ==========================================
// 3. PROSES HAPUS TARIF
// ==========================================
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id'])) {
    $id_target = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM tarif_layanan WHERE id = ?");
        $stmt->execute([$id_target]);
        $pesan = "<div class='alert-success'><i class='fa-solid fa-trash-can'></i> Tarif layanan berhasil dihapus!</div>";
    } catch (PDOException $e) {
        $pesan = "<div class='alert-danger'><i class='fa-solid fa-circle-xmark'></i> Gagal menghapus tarif: " . $e->getMessage() . "</div>";
    }
}

// Ambil semua data tarif
 $tarif_list = $pdo->query("SELECT * FROM tarif_layanan ORDER BY kategori ASC, nama_layanan ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Tarif Layanan | E-Clinic System</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-workspace: #f4f9fd;
            --sidebar-bg: #073b61;
            --sidebar-hover: rgba(255, 255, 255, 0.08);
            --card-white: #ffffff;
            --text-main: #0a2540;
            --text-body: #475569;
            --text-muted: #94a3b8;
            --border-light: #e6eff7;
            --primary-blue: #0284c7;
            --primary-dark: #0369a1;
            --accent-blue: #38bdf8;
            --radius-box: 14px;
            --danger: #ef4444;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        .dashboard-container { display: flex; min-height: 100vh; width: 100%; }

        /* SIDEBAR */
        .sidebar { width: 270px; background: var(--sidebar-bg); color: #ffffff; padding: 30px 18px; display: flex; flex-direction: column; flex-shrink: 0; box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15); z-index: 10; }
        .sidebar-header { text-align: center; padding-bottom: 25px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); margin-bottom: 25px; }
        .sidebar-header .logo-icon { font-size: 2.2rem; color: var(--accent-blue); margin-bottom: 8px; }
        .sidebar-header h3 { font-size: 1.2rem; font-weight: 700; color: #f8fafc; }
        .sidebar-header span { font-size: 0.75rem; color: #7dd3fc; text-transform: uppercase; letter-spacing: 1px; display: block; margin-top: 2px; opacity: 0.8; }
        .sidebar-menu { display: flex; flex-direction: column; gap: 8px; flex-grow: 1; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; color: #93c5fd; text-decoration: none; padding: 12px 16px; border-radius: 10px; font-size: 0.9rem; font-weight: 500; position: relative; overflow: hidden; transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1); }
        .sidebar-menu a i { font-size: 1.05rem; width: 24px; text-align: center; color: #94a3b8; }
        .sidebar-menu a:hover i { transform: translateX(4px); color: #ffffff; }
        .sidebar-menu a:hover { background: var(--sidebar-hover); color: #ffffff; padding-left: 22px; }
        .sidebar-menu a.active { background: linear-gradient(90deg, #0284c7 0%, #0369a1 100%); color: #ffffff; font-weight: 600; box-shadow: 0 4px 15px rgba(2, 132, 199, 0.4); }
        .sidebar-menu a.active i { color: #ffffff; }
        .sidebar-menu a.active::before { content: ''; position: absolute; left: 0; top: 25%; height: 50%; width: 4px; background: #38bdf8; border-radius: 0 4px 4px 0; }
        .logout-btn { margin-top: auto; background: rgba(239, 68, 68, 0.1); color: #fca5a5; }
        .logout-btn:hover { background: var(--danger); color: #ffffff; padding-left: 16px; }

        /* MAIN CONTENT */
        .main-content { flex-grow: 1; padding: 30px 40px; overflow-x: hidden; }
        .navbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: var(--card-white); padding: 18px 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); }
        .navbar h1 { font-size: 1.4rem; color: var(--text-main); font-weight: 700; }
        .user-profile { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 40px; height: 40px; background: var(--primary-blue); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; }

        /* CARDS & TABLE */
        .card { background: var(--card-white); padding: 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06); margin-bottom: 24px; }
        .card-header-title { font-size: 1.1rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .card-header-title i { color: var(--primary-blue); }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; color: var(--text-muted); padding: 14px 16px; border-bottom: 2px solid var(--border-light); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; background: #f8fafc; }
        td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); }
        
        /* FORM ELEMENTS */
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; color: var(--text-main); transition: all 0.2s ease; }
        .form-control:focus { outline: none; border-color: var(--primary-blue); background: #ffffff; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15); }
        .btn-primary { padding: 12px 24px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border: none; border-radius: 8px; color: #ffffff; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2); }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(2, 132, 199, 0.3); }
        .btn-secondary { padding: 10px 20px; background: #e2e8f0; color: var(--text-body); border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .btn-primary-modal { padding: 10px 24px; background: var(--primary-blue); border: none; border-radius: 6px; color: white; font-weight: 600; cursor: pointer; }

        /* BADGE & ACTIONS */
        .badge-kategori { padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; text-transform: capitalize; }
        .bg-admin { background: #fee2e2; color: #991b1b; }
        .bg-konsul { background: #e0f2fe; color: #0369a1; }
        .bg-penunjang { background: #fae8ff; color: #86198f; }
        .bg-tindakan { background: #fef3c7; color: #92400e; }

        .action-buttons { display: flex; gap: 6px; }
        .btn-action { padding: 6px 10px; border-radius: 6px; font-size: 0.8rem; text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 4px; border: none; cursor: pointer; color: white; }
        .btn-edit { background: #f59e0b; }
        .btn-edit:hover { background: #d97706; }
        .btn-delete { background: #ef4444; }
        .btn-delete:hover { background: #dc2626; }

        /* MODAL */
        .custom-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 1000; align-items: center; justify-content: center; }
        .custom-modal.show { display: flex; }
        .modal-content { background: white; border-radius: 12px; width: 500px; padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); border: 1px solid var(--border-light); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--border-light); padding-bottom: 12px; }
        .modal-header h4 { font-size: 1.1rem; color: var(--text-main); font-weight: 700; }
        .modal-close-x { background: none; border: none; font-size: 1.2rem; color: var(--text-muted); cursor: pointer; }
        .modal-footer { display: flex; justify-content: flex-end; margin-top: 20px; border-top: 1px solid var(--border-light); padding-top: 16px; gap: 10px; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-body); margin-bottom: 6px; }

        /* ALERTS */
        .alert-success, .alert-danger { padding: 12px 16px; border-radius: 8px; font-size: 0.85rem; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <!-- SIDEBAR -->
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

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <div class="navbar">
                <h1>Manajemen Tarif Layanan Klinik</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Admin: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <?= $pesan; ?>

            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px;">
                    <h2 style="font-size: 1.1rem; color: var(--text-main); font-weight: 700; display: flex; align-items: center; gap: 10px;">
                        <i class="fa-solid fa-tags" style="color: var(--primary-blue);"></i> Daftar Tarif Layanan
                    </h2>
                    <button class="btn-primary" onclick="openAddModal()">
                        <i class="fa-solid fa-plus"></i> Tambah Tarif
                    </button>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Layanan</th>
                                <th>Kategori</th>
                                <th style="text-align: right;">Harga (Rp)</th>
                                <th style="text-align: center; width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($tarif_list) > 0): ?>
                                <?php foreach ($tarif_list as $t): 
                                    $badge_class = 'bg-admin';
                                    if($t['kategori'] == 'Konsultasi') $badge_class = 'bg-konsul';
                                    if($t['kategori'] == 'Penunjang Medis') $badge_class = 'bg-penunjang';
                                    if($t['kategori'] == 'Tindakan') $badge_class = 'bg-tindakan';
                                ?>
                                <tr>
                                    <td style="font-weight: 600; color: var(--text-main);"><?= htmlspecialchars($t['nama_layanan']) ?></td>
                                    <td><span class="badge-kategori <?= $badge_class ?>"><?= htmlspecialchars($t['kategori']) ?></span></td>
                                    <td style="text-align: right; font-weight: 600; color: #047857;">Rp <?= number_format($t['harga'], 0, ',', '.') ?></td>
                                    <td style="text-align: center;">
                                        <div class="action-buttons" style="justify-content: center;">
                                            <button type="button" class="btn-action btn-edit" onclick="openEditModal('<?= $t['id'] ?>', '<?= htmlspecialchars($t['nama_layanan'], ENT_QUOTES) ?>', '<?= $t['kategori'] ?>', '<?= $t['harga'] ?>')">
                                                <i class="fa-solid fa-pen-to-square"></i> Edit
                                            </button>
                                            <a href="?aksi=hapus&id=<?= $t['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Yakin ingin menghapus tarif ini?')">
                                                <i class="fa-solid fa-trash"></i> Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align: center; color: var(--text-muted); padding: 30px;">Belum ada data tarif layanan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH TARIF -->
    <div id="modalAdd" class="custom-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4><i class="fa-solid fa-plus-circle"></i> Tambah Tarif Layanan</h4>
                <button type="button" class="modal-close-x" onclick="closeModal('modalAdd')">&times;</button>
            </div>
            <form action="" method="POST">
                <div class="form-group">
                    <label>Nama Layanan</label>
                    <input type="text" name="nama_layanan" class="form-control" required placeholder="Contoh: Konsultasi Dokter Umum">
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori" class="form-control" required>
                        <option value="Administrasi">Administrasi</option>
                        <option value="Konsultasi">Konsultasi</option>
                        <option value="Penunjang Medis">Penunjang Medis</option>
                        <option value="Tindakan">Tindakan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" name="harga" class="form-control" required placeholder="Contoh: 50000">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('modalAdd')">Batal</button>
                    <button type="submit" name="tambah_tarif" class="btn-primary-modal">Simpan Tarif</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT TARIF -->
    <div id="modalEdit" class="custom-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4><i class="fa-solid fa-pen-to-square"></i> Edit Tarif Layanan</h4>
                <button type="button" class="modal-close-x" onclick="closeModal('modalEdit')">&times;</button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="id_tarif" id="edit_id">
                <div class="form-group">
                    <label>Nama Layanan</label>
                    <input type="text" name="nama_layanan" id="edit_nama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori" id="edit_kategori" class="form-control" required>
                        <option value="Administrasi">Administrasi</option>
                        <option value="Konsultasi">Konsultasi</option>
                        <option value="Penunjang Medis">Penunjang Medis</option>
                        <option value="Tindakan">Tindakan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" name="harga" id="edit_harga" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
                    <button type="submit" name="edit_tarif" class="btn-primary-modal">Update Tarif</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalAdd').classList.add('show');
        }

        function openEditModal(id, nama, kategori, harga) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_kategori').value = kategori;
            document.getElementById('edit_harga').value = harga;
            document.getElementById('modalEdit').classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('custom-modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
</body>
</html>