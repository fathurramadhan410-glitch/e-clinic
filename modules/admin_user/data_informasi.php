<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin_user') { 
    header("Location: ../../index.php"); 
    exit; 
}
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Admin';
 $id_user_login = $_SESSION['user_id'];

// Variabel untuk Notifikasi Pop-up
 $notif_type = '';
 $notif_title = '';
 $notif_text = '';

// PROSES HAPUS
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus' && isset($_GET['id'])) {
    $id_hapus = (int)$_GET['id'];
    $stmt_gambar = $pdo->prepare("SELECT gambar FROM informasi WHERE id=?");
    $stmt_gambar->execute([$id_hapus]);
    $gbr = $stmt_gambar->fetchColumn();
    if ($gbr && file_exists('../../assets/uploads/' . $gbr)) {
        unlink('../../assets/uploads/' . $gbr);
    }
    
    $stmt = $pdo->prepare("DELETE FROM informasi WHERE id=?");
    $stmt->execute([$id_hapus]);
    $notif_type = 'success';
    $notif_title = 'Terhapus!';
    $notif_text = 'Informasi berhasil dihapus.';
}

// PROSES TAMBAH / EDIT INFORMASI
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = trim($_POST['judul']);
    $isi = trim($_POST['isi']);
    $id_edit = $_POST['id_edit'] ?? 0;
    
    // Buat folder uploads jika belum ada
    if (!is_dir('../../assets/uploads')) {
        mkdir('../../assets/uploads', 0777, true);
    }

    $gambar_name = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $gambar_name = 'info_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], '../../assets/uploads/' . $gambar_name);
    }

    try {
        if ($id_edit > 0) {
            // EDIT
            if ($gambar_name) {
                $stmt = $pdo->prepare("UPDATE informasi SET judul=?, isi=?, gambar=? WHERE id=?");
                $stmt->execute([$judul, $isi, $gambar_name, $id_edit]);
            } else {
                $stmt = $pdo->prepare("UPDATE informasi SET judul=?, isi=? WHERE id=?");
                $stmt->execute([$judul, $isi, $id_edit]);
            }
            $notif_type = 'success';
            $notif_title = 'Diperbarui!';
            $notif_text = 'Informasi berhasil diperbarui.';
        } else {
            // TAMBAH
            $stmt = $pdo->prepare("INSERT INTO informasi (judul, isi, gambar, id_user) VALUES (?, ?, ?, ?)");
            $stmt->execute([$judul, $isi, $gambar_name, $id_user_login]);
            $notif_type = 'success';
            $notif_title = 'Terposting!';
            $notif_text = 'Informasi baru berhasil diposting.';
        }
    } catch (PDOException $e) {
        $notif_type = 'error';
        $notif_title = 'Gagal!';
        $notif_text = 'Terjadi kesalahan: ' . $e->getMessage();
    }
}

 $stmt_info = $pdo->query("SELECT i.*, u.nama_lengkap FROM informasi i JOIN pengguna u ON i.id_user = u.id ORDER BY i.id DESC");
 $data_informasi = $stmt_info->fetchAll();

 $current_menus = [
    ['link' => 'manajemen_user.php', 'text' => 'Manajemen User', 'icon' => 'fa-users-gear'],
    ['link' => 'data_tarif.php', 'text' => 'Data Tarif Layanan', 'icon' => 'fa-tags'],
    ['link' => 'data_jadwal_dokter.php', 'text' => 'Manajemen Jadwal Dokter', 'icon' => 'fa-calendar-days'],
    ['link' => 'data_informasi.php', 'text' => 'Manajemen Informasi', 'icon' => 'fa-newspaper']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Informasi | E-Clinic System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Library SweetAlert2 untuk Notifikasi Pop-up -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-workspace: #f4f9fd; --sidebar-bg: #073b61; --sidebar-hover: rgba(255, 255, 255, 0.08);
            --card-white: #ffffff; --text-main: #0a2540; --text-body: #475569; --text-muted: #94a3b8;
            --border-light: #e6eff7; --primary-blue: #0284c7; --primary-dark: #0369a1; --accent-blue: #38bdf8;
            --radius-box: 14px; --danger: #ef4444;
        }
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

        .table-container { background: var(--card-white); padding: 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); }
        .card-header-title { font-size: 1.1rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; justify-content: space-between; }
        .btn-add { background: var(--primary-blue); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.9rem; }
        
        .info-card { display: flex; gap: 15px; padding: 15px; border: 1px solid var(--border-light); border-radius: 10px; margin-bottom: 15px; align-items: center; }
        .info-card img { width: 80px; height: 80px; object-fit: cover; border-radius: 8px; flex-shrink: 0; }
        .info-card h4 { margin: 0 0 5px 0; color: var(--text-main); }
        .info-card small { color: var(--text-muted); }
        .action-buttons { display: flex; gap: 5px; margin-top: 10px; }
        .btn-action { padding: 5px 10px; font-size: 0.8rem; border-radius: 5px; text-decoration: none; color: white; border: none; cursor: pointer; }
        .btn-edit { background: #f59e0b; } .btn-delete { background: #ef4444; }

        /* MODAL POPUP FORM */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); justify-content: center; align-items: flex-start; z-index: 1000; overflow-y: auto; padding: 40px 0; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: white; padding: 32px; border-radius: var(--radius-box); width: 90%; max-width: 550px; box-shadow: 0 20px 25px rgba(0,0,0,0.2); margin: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; border-bottom: 1px solid var(--border-light); padding-bottom: 16px; }
        .modal-header h2 { font-size: 1.2rem; color: var(--text-main); font-weight: 700; }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; }
        .btn-primary { width: 100%; padding: 12px; background: var(--primary-blue); border: none; border-radius: 8px; color: #fff; font-weight: 600; cursor: pointer; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- SIDEBAR MANUAL -->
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
                <h1>Manajemen Informasi Publik</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Admin: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <!-- DAFTAR INFORMASI -->
            <div class="table-container">
                <div class="card-header-title">
                    <span><i class="fa-solid fa-newspaper"></i> Daftar Informasi</span>
                    <button class="btn-add" onclick="openModal()"><i class="fa-solid fa-plus"></i> Posting Baru</button>
                </div>
                <div style="max-height: 600px; overflow-y: auto;">
                    <?php if(count($data_informasi) > 0): ?>
                        <?php foreach($data_informasi as $d): ?>
                        <div class="info-card">
                            <?php if($d['gambar']): ?>
                                <img src="../../assets/uploads/<?= htmlspecialchars($d['gambar']) ?>" alt="Foto">
                            <?php else: ?>
                                <div style="width:80px;height:80px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#94a3b8;flex-shrink:0;"><i class="fa-solid fa-image fa-2x"></i></div>
                            <?php endif; ?>
                            <div style="flex:1;">
                                <h4><?= htmlspecialchars($d['judul']) ?></h4>
                                <small>Diposting oleh: <strong><?= htmlspecialchars($d['nama_lengkap']) ?></strong> pada <?= date('d M Y', strtotime($d['created_at'])) ?></small>
                                <div class="action-buttons">
                                    <button class="btn-action btn-edit" onclick='editInfo(<?= json_encode($d['id']) ?>, <?= json_encode($d['judul']) ?>, <?= json_encode($d['isi']) ?>)'><i class="fa-solid fa-pen"></i> Edit</button>
                                    <a href="?aksi=hapus&id=<?= $d['id'] ?>" class="btn-action btn-delete" onclick="return confirm('Hapus informasi ini?')"><i class="fa-solid fa-trash"></i> Hapus</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align:center; color:var(--text-muted); padding:30px;">Belum ada informasi.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL FORM TAMBAH/EDIT -->
    <div class="modal-overlay" id="infoModal">
        <div class="modal-box">
            <div class="modal-header">
                <h2 id="modalTitle">Posting Informasi Baru</h2>
                <button type="button" class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id_edit" id="id_edit">
                <div class="form-group">
                    <label>Judul Informasi</label>
                    <input type="text" name="judul" id="judul" class="form-control" required placeholder="Judul berita/informasi">
                </div>
                <div class="form-group">
                    <label>Isi Informasi</label>
                    <textarea name="isi" id="isi" class="form-control" rows="5" required placeholder="Tuliskan isi informasi..."></textarea>
                </div>
                <div class="form-group">
                    <label>Foto/Gambar (Kosongkan jika tidak ingin mengubah)</label>
                    <input type="file" name="gambar" class="form-control" accept="image/*">
                </div>
                <button type="submit" class="btn-primary"><i class="fa-solid fa-save"></i> Simpan Informasi</button>
            </form>
        </div>
    </div>

    <script>
        // Fungsi Modal
        function openModal() {
            document.getElementById('modalTitle').innerText = "Posting Informasi Baru";
            document.getElementById('id_edit').value = '';
            document.getElementById('judul').value = '';
            document.getElementById('isi').value = '';
            document.getElementById('infoModal').classList.add('active');
        }

        function editInfo(id, judul, isi) {
            document.getElementById('modalTitle').innerText = "Edit Informasi";
            document.getElementById('id_edit').value = id;
            document.getElementById('judul').value = judul;
            document.getElementById('isi').value = isi;
            document.getElementById('infoModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('infoModal').classList.remove('active');
        }

        // Tutup modal jika klik di luar kotak
        window.onclick = function(event) {
            const modal = document.getElementById('infoModal');
            if (event.target == modal) {
                modal.classList.remove('active');
            }
        }

        // Notifikasi Pop-up (SweetAlert2)
        <?php if(!empty($notif_type)): ?>
        Swal.fire({
            icon: '<?= $notif_type ?>',
            title: '<?= $notif_title ?>',
            text: '<?= $notif_text ?>',
            showConfirmButton: false,
            timer: 2500
        });
        <?php endif; ?>
    </script>
</body>
</html>