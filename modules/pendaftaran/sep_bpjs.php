<?php
session_start();
if (!isset($_SESSION['user_id'])) { 
    header("Location: ../../index.php"); 
    exit; 
}

require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Petugas';
 $search = isset($_GET['search']) ? $_GET['search'] : '';
 $filter = isset($_GET['filter']) ? $_GET['filter'] : '';

// SQL Ambil pasien BPJS / Asuransi yang datang HARI INI (tanpa peduli status antreannya)
 $sql = "SELECT k.id as id_kunjungan, p.nama AS nama_pasien, p.nik, p.no_rm, p.tanggal_lahir, p.jenis_kelamin, 
               k.jenis_bayar AS jenis_asuransi, k.status as status_antrean, pol.nama_poli,
               (
                   SELECT rm.diagnosa 
                   FROM rekam_medis rm 
                   WHERE rm.id_kunjungan IN (SELECT k2.id FROM kunjungan k2 WHERE k2.id_pasien = p.id) 
                   ORDER BY rm.id DESC LIMIT 1
               ) AS diagnosa_awal
        FROM kunjungan k
        JOIN pasien p ON k.id_pasien = p.id
        JOIN poliklinik pol ON k.id_poli = pol.id
        WHERE k.tanggal_kunjungan = CURDATE() 
        AND (k.jenis_bayar = 'BPJS' OR k.jenis_bayar LIKE 'Asuransi%')";

if (!empty($search)) { $sql .= " AND (p.nama LIKE :search OR p.nik LIKE :search OR p.no_rm LIKE :search)"; }

// PERBAIKAN FILTER ASURANSI
 $filter_val = $filter;
if (!empty($filter)) { 
    if ($filter == 'Asuransi') {
        $sql .= " AND k.jenis_bayar LIKE :filter";
        $filter_val = "Asuransi%"; // Cari semua yang berawalan Asuransi
    } else {
        $sql .= " AND k.jenis_bayar = :filter";
    }
}

try {
    $stmt = $pdo->prepare($sql);
    if (!empty($search)) $stmt->bindValue(':search', "%$search%");
    if (!empty($filter)) $stmt->bindValue(':filter', $filter_val);
    $stmt->execute();
    $pasien_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error Query Database: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bridging BPJS & Asuransi | E-Clinic System</title>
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
        
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .badge-bpjs { background: #dcfce7; color: #166534; } 
        .badge-asuransi { background: #dbeafe; color: #1e40af; }
        .badge-waiting { background: #fef3c7; color: #d97706; }
        .badge-active { background: #e0f2fe; color: #0369a1; }
        .badge-success { background: #dcfce7; color: #166534; }
        
        .action-btns { display: flex; gap: 8px; justify-content: center; }
        .btn-print { background: #f3e8ff; color: #7e22ce; border: none; padding: 8px 14px; border-radius: 8px; cursor: pointer; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
        .btn-bpjs { background: #dcfce7; color: #166534; }
        
        .filter-section { display: flex; gap: 12px; margin-bottom: 24px; }
        .form-control { width: 100%; padding: 11px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; color: var(--text-main); }
        .btn-search { padding: 11px 24px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border: none; border-radius: 8px; color: #ffffff; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px; }
        
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; color: var(--text-muted); padding: 14px 16px; border-bottom: 2px solid var(--border-light); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; background: #f8fafc; }
        td { padding: 14px 16px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
            <h3>E-Clinic System</h3>
            <span>Admin Pendaftaran</span>
        </div>
        <div class="sidebar-menu">
            <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="pendaftaran_baru.php"><i class="fa-solid fa-user-plus"></i> Pendaftaran Pasien</a>
            <a href="data_pasien.php"><i class="fa-solid fa-address-book"></i> Data Pasien</a>
            <a href="jadwal_dokter.php"><i class="fa-solid fa-calendar-days"></i> Jadwal Dokter</a>
            <a href="sep_bpjs.php" class="active"><i class="fa-solid fa-id-card-clip"></i> Bridging BPJS & Asuransi</a>
            <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
        </div>
    </div>

    <div class="main-content">
        <div class="navbar">
            <h1>Manajemen SEP & Asuransi</h1>
            <div class="user-profile">
                <span style="font-size: 0.85rem; color: var(--text-muted);">Petugas: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header-title"><i class="fa-solid fa-id-card-clip"></i> Cetak Surat Eligibilitas Peserta (SEP)</div>
            
            <form method="GET" class="filter-section">
                <input type="text" name="search" class="form-control" placeholder="Cari Nama / NIK / No RM..." value="<?= htmlspecialchars($search) ?>" style="flex: 1;">
                <select name="filter" class="form-control">
                    <option value="">Semua Penjamin</option>
                    <option value="BPJS" <?= $filter == 'BPJS' ? 'selected' : '' ?>>BPJS</option>
                    <option value="Asuransi" <?= $filter == 'Asuransi' ? 'selected' : '' ?>>Asuransi Swasta</option>
                </select>
                <button type="submit" class="btn-search"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
            </form>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Pasien</th><th>Penjamin</th><th>Poli Tujuan</th><th>Status Antrean</th><th>Diagnosa Awal</th><th style="text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($pasien_list)): ?>
                            <?php foreach ($pasien_list as $p): 
                                $is_bpjs = ($p['jenis_asuransi'] == 'BPJS');
                                $diagnosa_awal = !empty($p['diagnosa_awal']) ? $p['diagnosa_awal'] : 'Kunjungan Umum (Z00.0)';
                                
                                // Logika Badge Status Antrean
                                $status_badge = '<span class="badge badge-waiting">Menunggu</span>';
                                if ($p['status_antrean'] == 'diperiksa') $status_badge = '<span class="badge badge-active">Diperiksa</span>';
                                if ($p['status_antrean'] == 'selesai') $status_badge = '<span class="badge badge-success">Selesai</span>';
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($p['nama_pasien']) ?></strong><br>
                                    <small style="color: var(--text-muted);">RM: <?= htmlspecialchars($p['no_rm']) ?> | NIK: <?= htmlspecialchars($p['nik']) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= $is_bpjs ? 'badge-bpjs' : 'badge-asuransi' ?>">
                                        <?= htmlspecialchars($p['jenis_asuransi']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($p['nama_poli']) ?></td>
                                <td><?= $status_badge ?></td>
                                <td style="font-weight: 600;"><?= htmlspecialchars($diagnosa_awal) ?></td>
                                <td style="text-align:center;">
                                    <div class="action-btns">
                                        <?php if($is_bpjs): ?>
                                            <button onclick="printDoc('cetak_sep_bpjs.php?id_kunjungan=<?= $p['id_kunjungan'] ?>')" class="btn-print btn-bpjs">
                                                <i class="fa-solid fa-print"></i> SEP BPJS
                                            </button>
                                        <?php else: ?>
                                            <button onclick="printDoc('cetak_sep_asuransi.php?id_kunjungan=<?= $p['id_kunjungan'] ?>')" class="btn-print">
                                                <i class="fa-solid fa-print"></i> SEP Asuransi
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center; color: #64748b; padding: 40px;">Belum ada pasien BPJS/Asuransi yang terdaftar hari ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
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
</script>
</body>
</html>