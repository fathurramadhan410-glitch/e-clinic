<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Farmasi';
 $obats = $pdo->query("SELECT * FROM obat ORDER BY nama_obat ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Obat | E-Clinic System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-workspace: #f4f9fd; --sidebar-bg: #073b61; --sidebar-hover: rgba(255, 255, 255, 0.08); --card-white: #ffffff; --text-main: #0a2540; --text-body: #475569; --text-muted: #94a3b8; --border-light: #e6eff7; --primary-blue: #0284c7; --primary-dark: #0369a1; --accent-blue: #38bdf8; --radius-box: 14px; --danger: #ef4444; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        
        /* PERBAIKAN: align-items: flex-start agar sidebar tidak memanjang */
        .dashboard-container { display: flex; min-height: 100vh; width: 100%; align-items: flex-start; }
        
        /* PERBAIKAN: position: sticky & height: 100vh agar sidebar tetap diam saat discroll */
        .sidebar { 
            width: 270px; 
            height: 100vh; 
            position: sticky; 
            top: 0; 
            background: var(--sidebar-bg); 
            color: #ffffff; 
            padding: 30px 18px; 
            display: flex; 
            flex-direction: column; 
            flex-shrink: 0; 
            box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15); 
            z-index: 10;
            overflow-y: auto; /* Jika menu terlalu banyak, sidebar bisa scroll sendiri */
        }
        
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
        .btn-add { background: #10b981; color: white; padding: 10px 20px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; margin-left: auto; }
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .stok-aman { background: #dcfce7; color: #166534; } .stok-menipis { background: #fef3c7; color: #92400e; } .stok-habis { background: #fee2e2; color: #991b1b; }
        .text-expired-soon { color: #ef4444; font-weight: bold; }
        .btn-edit { background: #f59e0b; color: white; padding: 6px 12px; border-radius: 6px; border: none; cursor: pointer; font-size: 0.8rem; }
        .btn-delete { background: #ef4444; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.8rem; }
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
                <span>Farmasi & Apotek</span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="antrean_resep.php"><i class="fa-solid fa-prescription-bottle-medical"></i> Antrean Resep</a>
                <a href="riwayat_resep.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Resep</a>
                <a href="data_obat.php" class="active"><i class="fa-solid fa-pills"></i> Data Obat & Harga</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Manajemen Data Obat & Harga</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Farmasi: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <?php if (isset($_GET['status']) && $_GET['status'] == 'sukses'): ?>
                <div class="alert-success"><i class="fa-solid fa-check"></i> Data obat berhasil disimpan!</div>
            <?php elseif (isset($_GET['status']) && $_GET['status'] == 'dihapus'): ?>
                <div class="alert-success" style="background:#fee2e2; color:#991b1b;"><i class="fa-solid fa-trash"></i> Data obat berhasil dihapus!</div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header-title">
                    <i class="fa-solid fa-pills"></i> Stok & Update Harga Obat
                    <button class="btn-add" onclick="openAddModal()"><i class="fa-solid fa-plus"></i> Tambah Obat</button>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Nama Obat</th><th>Dosis</th><th>Jenis</th><th>Tgl Expired</th><th>Stok</th><th style="text-align:right;">Harga (Rp)</th><th style="text-align:center;">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($obats) > 0): ?>
                                <?php foreach ($obats as $o): 
                                    $stok = $o['stok'];
                                    $badge_class = 'stok-aman';
                                    if ($stok <= 0) $badge_class = 'stok-habis';
                                    elseif ($stok <= 10) $badge_class = 'stok-menipis';
                                    $exp_date = $o['tanggal_expired'] ? date('d-m-Y', strtotime($o['tanggal_expired'])) : '-';
                                    $exp_class = '';
                                    if ($o['tanggal_expired']) {
                                        $diff = (strtotime($o['tanggal_expired']) - time()) / (60 * 60 * 24);
                                        if ($diff <= 90) $exp_class = 'text-expired-soon';
                                    }
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($o['nama_obat']) ?></strong></td>
                                    <td><?= htmlspecialchars($o['dosis'] ?? '-') ?></td>
                                    <td><?= htmlspecialchars($o['jenis_obat'] ?? '-') ?></td>
                                    <td class="<?= $exp_class ?>"><?= $exp_date ?></td>
                                    <td><span class="badge <?= $badge_class ?>"><?= $stok ?> Unit</span></td>
                                    <td style="text-align:right; font-weight: 600; color: #047857;">Rp <?= number_format($o['harga'] ?? 0, 0, ',', '.') ?></td>
                                    <td style="text-align:center; white-space: nowrap;">
                                        <button type="button" class="btn-edit btn-edit-trigger" data-id="<?= $o['id'] ?>" data-nama="<?= htmlspecialchars($o['nama_obat']) ?>" data-dosis="<?= htmlspecialchars($o['dosis'] ?? '') ?>" data-jenis="<?= htmlspecialchars($o['jenis_obat'] ?? '') ?>" data-exp="<?= $o['tanggal_expired'] ?? '' ?>" data-stok="<?= $o['stok'] ?>" data-harga="<?= $o['harga'] ?? 0 ?>"><i class="fa-solid fa-pen"></i></button>
                                        <a href="../../actions/proses_hapus_obat.php?id=<?= $o['id'] ?>" class="btn-delete" onclick="return confirm('Yakin hapus obat ini?')"><i class="fa-solid fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" style="text-align:center; padding: 30px; color:#64748b;">Belum ada data obat.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TAMBAH OBAT -->
    <div class="modal-overlay" id="modalAdd">
        <div class="modal-box">
            <div class="modal-header">
                <h2><i class="fa-solid fa-plus-circle"></i> Tambah Obat Baru</h2>
                <button type="button" class="close-btn" onclick="closeModal('modalAdd')">&times;</button>
            </div>
            <form action="../../actions/proses_obat.php" method="POST">
                <div class="form-group"><label>Nama Obat</label><input type="text" name="nama_obat" class="form-control" required placeholder="Contoh: Paracetamol"></div>
                <div class="form-group"><label>Dosis</label><input type="text" name="dosis" class="form-control" placeholder="Contoh: 500mg"></div>
                <div class="form-group"><label>Jenis Obat</label><select name="jenis_obat" class="form-control"><option>Tablet</option><option>Kapsul</option><option>Sirup</option><option>Cair</option><option>Anti Septic</option><option>Salep</option><option>Injeksi</option></select></div>
                <div class="form-group"><label>Tanggal Expired</label><input type="date" name="tanggal_expired" class="form-control"></div>
                <div class="form-group"><label>Stok Awal</label><input type="number" name="stok" class="form-control" required placeholder="Contoh: 100"></div>
                <div class="form-group"><label>Harga Jual (Rp)</label><input type="number" name="harga" class="form-control" required placeholder="Contoh: 5000"></div>
                <div style="text-align: right; margin-top: 20px;">
                    <button type="button" class="btn-secondary" onclick="closeModal('modalAdd')">Batal</button>
                    <button type="submit" class="btn-primary" style="margin-left: 10px;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT OBAT -->
    <div class="modal-overlay" id="modalEdit">
        <div class="modal-box">
            <div class="modal-header">
                <h2><i class="fa-solid fa-pen-to-square"></i> Edit Data Obat & Harga</h2>
                <button type="button" class="close-btn" onclick="closeModal('modalEdit')">&times;</button>
            </div>
            <form action="../../actions/proses_obat.php" method="POST">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group"><label>Nama Obat</label><input type="text" id="edit_nama" class="form-control" readonly style="background: #f1f5f9;"></div>
                <div class="form-group"><label>Dosis</label><input type="text" id="edit_dosis" name="dosis" class="form-control"></div>
                <div class="form-group"><label>Jenis Obat</label><select id="edit_jenis" name="jenis_obat" class="form-control"><option>Tablet</option><option>Kapsul</option><option>Sirup</option><option>Cair</option><option>Anti Septic</option><option>Salep</option><option>Injeksi</option></select></div>
                <div class="form-group"><label>Tanggal Expired</label><input type="date" id="edit_exp" name="tanggal_expired" class="form-control"></div>
                <div class="form-group"><label>Stok Baru (Tambah / Kurang)</label><input type="number" name="stok" id="edit_stok" class="form-control" required></div>
                <div class="form-group"><label>Update Harga Jual (Rp)</label><input type="number" name="harga" id="edit_harga" class="form-control" required></div>
                <div style="text-align: right; margin-top: 20px;">
                    <button type="button" class="btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
                    <button type="submit" class="btn-primary" style="margin-left: 10px;">Update Data</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() { document.getElementById('modalAdd').classList.add('active'); }
        function closeModal(modalId) { document.getElementById(modalId).classList.remove('active'); }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-edit-trigger').forEach(button => {
                button.addEventListener('click', function() {
                    document.getElementById('edit_id').value = this.getAttribute('data-id');
                    document.getElementById('edit_nama').value = this.getAttribute('data-nama');
                    document.getElementById('edit_dosis').value = this.getAttribute('data-dosis');
                    document.getElementById('edit_jenis').value = this.getAttribute('data-jenis');
                    document.getElementById('edit_exp').value = this.getAttribute('data-exp');
                    document.getElementById('edit_stok').value = this.getAttribute('data-stok');
                    document.getElementById('edit_harga').value = this.getAttribute('data-harga');
                    document.getElementById('modalEdit').classList.add('active');
                });
            });
        });
    </script>
</body>
</html>