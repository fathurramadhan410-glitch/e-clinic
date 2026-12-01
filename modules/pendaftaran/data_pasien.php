<?php
session_start();
if (!isset($_SESSION['user_id'])) { 
    header("Location: ../../index.php"); 
    exit; 
}

require '../../config/database.php';
 $nama_user = $_SESSION['nama_lengkap'];

// Variabel untuk Notifikasi Pop-up
 $notif_type = '';
 $notif_title = '';
 $notif_text = '';

// PROSES DAFTAR ULANG (Kunjungan Baru)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aksi_daftar_ulang'])) {
    $id_pasien = (int)$_POST['id_pasien'];
    $id_poli = (int)$_POST['id_poli'];
    $jenis_bayar = $_POST['jenis_bayar'];
    $tgl_hari_ini = date('Y-m-d');
    
    // Hitung antrean
    $stmt_antre = $pdo->prepare("SELECT COUNT(id) as total FROM kunjungan WHERE id_poli = ? AND tanggal_kunjungan = ?");
    $stmt_antre->execute([$id_poli, $tgl_hari_ini]);
    $nomor_antrean = $stmt_antre->fetch()['total'] + 1;
    
    // Simpan kunjungan baru
    $stmt = $pdo->prepare("INSERT INTO kunjungan (id_pasien, id_poli, tanggal_kunjungan, nomor_antrean, jenis_bayar, status) VALUES (?, ?, ?, ?, ?, 'Menunggu')");
    if ($stmt->execute([$id_pasien, $id_poli, $tgl_hari_ini, $nomor_antrean, $jenis_bayar])) {
        $notif_type = 'success';
        $notif_title = 'Berhasil!';
        $notif_text = 'Pasien telah terdaftar ulang dan masuk antrean.';
    } else {
        $notif_type = 'error';
        $notif_title = 'Gagal!';
        $notif_text = 'Terjadi kesalahan saat mendaftar ulang.';
    }
}

// Ambil data poli untuk dropdown di modal
 $polis = $pdo->query("SELECT * FROM poliklinik ORDER BY nama_poli ASC")->fetchAll();

 $keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
 $data_pasien = [];

if (!empty($keyword)) {
    $stmt = $pdo->prepare("SELECT * FROM pasien WHERE no_rm LIKE ? OR nik LIKE ? OR nama LIKE ? ORDER BY created_at DESC");
    $param = "%" . $keyword . "%";
    $stmt->execute([$param, $param, $param]);
    $data_pasien = $stmt->fetchAll();
} else {
    $stmt = $pdo->query("SELECT * FROM pasien ORDER BY created_at DESC");
    $data_pasien = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Pasien | E-Clinic System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Library SweetAlert2 untuk Notifikasi Pop-up -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        .sidebar-menu a.active { background: linear-gradient(90deg, #0284c7 0%, #0369a1 100%); color: #fff; font-weight: 600; box-shadow: 0 4px 15 rgba(2, 132, 199, 0.4); }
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
        .rm-badge { background: #e0f2fe; color: #0369a1; padding: 4px 8px; border-radius: 6px; font-weight: 600; }
        .actions-group { display: flex; gap: 6px; justify-content: center; }
        .btn-action { padding: 8px 14px; border-radius: 8px; font-size: 0.85rem; font-weight: 600; color: white; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
        .btn-detail { background: #0284c7; }
        .btn-kartu { background: #8b5cf6; }
        .btn-ulang { background: #10b981; }
        .search-container { display: flex; gap: 12px; margin-bottom: 24px; }
        .form-control { width: 100%; padding: 11px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; color: var(--text-main); }
        .btn-primary { padding: 11px 24px; background: var(--primary-blue); border: none; border-radius: 8px; color: #ffffff; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; }
        
        /* MODAL POPUP DAFTAR ULANG */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); justify-content: center; align-items: flex-start; z-index: 1000; overflow-y: auto; padding: 40px 0; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: white; padding: 32px; border-radius: var(--radius-box); width: 90%; max-width: 450px; box-shadow: 0 20px 25px rgba(0,0,0,0.2); margin: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; border-bottom: 1px solid var(--border-light); padding-bottom: 16px; }
        .modal-header h2 { font-size: 1.2rem; color: var(--text-main); font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
        .modal-footer { margin-top: 24px; display: flex; justify-content: flex-end; gap: 12px; }
        .btn-submit { background: var(--primary-blue); color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .btn-secondary { background: #cbd5e1; color: var(--text-body); padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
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
                <h1>Database Pasien</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Petugas: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-users"></i> Daftar Pasien Terdaftar</div>
                
                <form action="data_pasien.php" method="GET" class="search-container">
                    <input type="text" name="keyword" class="form-control" placeholder="Cari Nama, NIK, atau No. RM Pasien..." value="<?= htmlspecialchars($keyword) ?>">
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                </form>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>No. RM</th><th>NIK</th><th>Nama Pasien</th><th>Tgl Lahir</th><th>J. Kelamin</th><th style="text-align: center;">Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php if (count($data_pasien) > 0): ?>
                                <?php foreach ($data_pasien as $p): ?>
                                    <tr>
                                        <td><span class="rm-badge"><?= htmlspecialchars($p['no_rm']) ?></span></td>
                                        <td><?= htmlspecialchars($p['nik']) ?></td>
                                        <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                                        <td><?= date('d-m-Y', strtotime($p['tanggal_lahir'])) ?></td>
                                        <td><?= $p['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                                        <td align="center">
                                            <div class="actions-group">
                                                <a href="detail_pasien.php?id=<?= $p['id'] ?>" class="btn-action btn-detail">
                                                    <i class="fa-solid fa-eye"></i> Detail
                                                </a>
                                                <!-- TOMBOL DAFTAR ULANG -->
                                                <button onclick="openDaftarUlang(<?= $p['id'] ?>, '<?= htmlspecialchars($p['nama']) ?>', '<?= htmlspecialchars($p['no_rm'] ?? '') ?>')" class="btn-action btn-ulang">
                                                    <i class="fa-solid fa-rotate-right"></i> Daftar Ulang
                                                </button>
                                                <button onclick="printDoc('cetak_formulir.php?id=<?= $p['id'] ?>')" class="btn-action btn-kartu">
                                                    <i class="fa-solid fa-print"></i> Cetak Formulir
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align:center; color:#ef4444; padding: 30px;">Data pasien tidak ditemukan!</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL DAFTAR ULANG -->
    <div class="modal-overlay" id="modalDaftarUlang">
        <div class="modal-box">
            <div class="modal-header">
                <h2><i class="fa-solid fa-hospital-user"></i> Daftar Ulang Kunjungan</h2>
                <button type="button" class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <form action="data_pasien.php" method="POST">
                <input type="hidden" name="aksi_daftar_ulang" value="1">
                <input type="hidden" name="id_pasien" id="ulang_id">
                <div class="form-group">
                    <label>Nama Pasien</label>
                    <input type="text" id="ulang_nama" class="form-control" readonly style="background: #f1f5f9; font-weight: 600;">
                </div>
                <div class="form-group">
                    <label>Poliklinik Tujuan</label>
                    <select name="id_poli" class="form-control" required>
                        <option value="">-- Pilih Poli --</option>
                        <?php foreach ($polis as $poli): ?>
                            <option value="<?= $poli['id'] ?>"><?= htmlspecialchars($poli['nama_poli']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jenis Pembayaran / Penjamin</label>
                    <select name="jenis_bayar" class="form-control" required>
                        <option value="Umum">Umum / Mandiri</option>
                        <option value="BPJS">BPJS Kesehatan</option>
                        <option value="Asuransi">Asuransi Swasta</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn-submit">Buat Antrean</button>
                </div>
            </form>
        </div>
    </div>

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

        function openDaftarUlang(id, nama, rm) {
            document.getElementById('ulang_id').value = id;
            document.getElementById('ulang_nama').value = nama + " (RM: " + rm + ")";
            document.getElementById('modalDaftarUlang').classList.add('active');
        }

        function closeModal() {
            document.getElementById('modalDaftarUlang').classList.remove('active');
        }

        window.onclick = function(event) {
            const modal = document.getElementById('modalDaftarUlang');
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