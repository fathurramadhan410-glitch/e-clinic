<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Farmasi';
 $tgl_hari_ini = date('Y-m-d');

 $stmt = $pdo->prepare("
    SELECT k.id as id_kunjungan, k.tanggal_kunjungan, k.jenis_bayar, p.nama as nama_pasien, p.no_rm, p.tanggal_lahir, p.status_khusus, pol.nama_poli, tv.alergi,
           CASE
               WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) >= 60 THEN 1
               WHEN p.status_khusus = 'Ibu Hamil' THEN 2
               WHEN TIMESTAMPDIFF(YEAR, p.tanggal_lahir, CURDATE()) <= 5 THEN 3
               ELSE 4
           END as prioritas_urut
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id
    JOIN poliklinik pol ON k.id_poli = pol.id
    LEFT JOIN tanda_vital tv ON k.id = tv.id_kunjungan
    WHERE k.tanggal_kunjungan = ? AND k.status = 'selesai' AND k.status_farmasi = 'antre'
    ORDER BY prioritas_urut ASC, k.id ASC
");
 $stmt->execute([$tgl_hari_ini]);
 $antrean_resep = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Antrean Resep Farmasi | E-Clinic System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-workspace: #f4f9fd; --sidebar-bg: #073b61; --sidebar-hover: rgba(255, 255, 255, 0.08); --card-white: #ffffff; --text-main: #0a2540; --text-body: #475569; --text-muted: #94a3b8; --border-light: #e6eff7; --primary-blue: #0284c7; --primary-dark: #0369a1; --accent-blue: #38bdf8; --radius-box: 14px; --danger: #ef4444; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        .dashboard-container { display: flex; min-height: 100vh; width: 100%; }
        .sidebar { width: 270px; background: var(--sidebar-bg); color: #ffffff; padding: 30px 18px; display: flex; flex-direction: column; flex-shrink: 0; box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15); z-index: 10; }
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
        .main-content { flex-grow: 1; padding: 30px 40px; overflow-x: hidden; }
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
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .prio-lansia { background: #fee2e2; color: #991b1b; } .prio-hamil { background: #fef3c7; color: #92400e; } .prio-anak { background: #dbeafe; color: #1e40af; } .prio-normal { background: #f1f5f9; color: #64748b; }
        .badge-bpjs { background: #dcfce7; color: #166534; } .badge-umum { background: #e0e7ff; color: #3730a3; }
        .btn-telaah { background: #0d9488; color: white; padding: 8px 15px; border-radius: 8px; border: none; cursor: pointer; font-size: 0.85rem; font-weight: 600; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); justify-content: center; align-items: flex-start; z-index: 1000; overflow-y: auto; padding: 40px 0; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: white; padding: 32px; border-radius: var(--radius-box); width: 90%; max-width: 700px; box-shadow: 0 20px 25px rgba(0,0,0,0.2); margin: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--border-light); padding-bottom: 15px; }
        .modal-header h2 { font-size: 1.2rem; color: var(--text-main); }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
        .form-group { margin-bottom: 15px; }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; }
        .alert-alergi { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-weight: 600; text-align: center; border: 1px solid #fca5a5; }
        .btn-primary { padding: 10px 24px; background: var(--primary-blue); color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .btn-secondary { padding: 10px 20px; background: #e2e8f0; color: var(--text-body); border: none; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; }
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
                <a href="antrean_resep.php" class="active"><i class="fa-solid fa-prescription-bottle-medical"></i> Antrean Resep</a>
                <a href="riwayat_resep.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Resep</a>
                <a href="data_obat.php"><i class="fa-solid fa-pills"></i> Data Obat & Harga</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Antrean Resep Elektronik</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Farmasi: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <?php if (isset($_GET['status']) && $_GET['status'] == 'selesai'): ?>
                <div class="alert-success"><i class="fa-solid fa-check"></i> Resep telah ditelaah dan obat telah diserahkan!</div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-list-check"></i> Daftar Antrean Resep Hari Ini</div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Prioritas</th><th>No. RM</th><th>Nama Pasien</th><th>Poli</th><th>Penjamin</th><th>Alergi</th><th style="text-align:center;">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($antrean_resep) > 0): ?>
                                <?php foreach ($antrean_resep as $a): 
                                    $usia = (new DateTime())->diff(new DateTime($a['tanggal_lahir']))->y;
                                    $prio_badge = '<span class="badge prio-normal">Normal</span>';
                                    if ($usia >= 60) $prio_badge = '<span class="badge prio-lansia">Lansia</span>';
                                    elseif ($a['status_khusus'] == 'Ibu Hamil') $prio_badge = '<span class="badge prio-hamil">Ibu Hamil</span>';
                                    elseif ($usia <= 5) $prio_badge = '<span class="badge prio-anak">Anak-anak</span>';
                                    $penjamin_badge = ($a['jenis_bayar'] == 'BPJS') ? '<span class="badge badge-bpjs">BPJS</span>' : '<span class="badge badge-umum">'.htmlspecialchars($a['jenis_bayar']).'</span>';
                                ?>
                                <tr>
                                    <td><?= $prio_badge ?></td>
                                    <td><?= $a['no_rm'] ?></td>
                                    <td><strong><?= htmlspecialchars($a['nama_pasien']) ?></strong> (<?= $usia ?> Th)</td>
                                    <td><?= htmlspecialchars($a['nama_poli']) ?></td>
                                    <td><?= $penjamin_badge ?></td>
                                    <td><?= (!empty($a['alergi']) && $a['alergi'] != 'Tidak ada') ? '<span style="color:#dc2626; font-weight:bold;">⚠️ '.htmlspecialchars($a['alergi']).'</span>' : '<span style="color:#94a3b8;">Tidak ada</span>' ?></td>
                                    <td style="text-align:center;">
                                        <button type="button" class="btn-telaah btn-telaah-trigger" data-id="<?= $a['id_kunjungan'] ?>" data-nama="<?= htmlspecialchars($a['nama_pasien']) ?>" data-alergi="<?= htmlspecialchars($a['alergi'] ?? 'Tidak ada') ?>">
                                            <i class="fa-solid fa-magnifying-glass"></i> Telaah Resep
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" style="text-align:center; padding: 30px; color:#64748b;">Tidak ada antrean resep saat ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalTelaah">
        <div class="modal-box">
            <div class="modal-header">
                <h2><i class="fa-solid fa-prescription-bottle-medical"></i> Telaah Resep Elektronik</h2>
                <button type="button" class="close-btn" id="closeTelaahBtn">&times;</button>
            </div>
            <div class="form-group">
                <label>Nama Pasien</label>
                <input type="text" id="telaah_nama" class="form-control" readonly style="background: #f1f5f9; font-weight: bold;">
            </div>
            <div class="alert-alergi" id="alergi_warning">⚠️ PERINGATAN ALERGI: <span id="telaah_alergi"></span></div>
            <h3 style="font-size: 1rem; margin: 15px 0; color: var(--text-main);">Daftar Obat (Edit Etiket/Catatan):</h3>
            <form action="../../actions/proses_farmasi.php" method="POST">
                <input type="hidden" name="id_kunjungan" id="telaah_id">
                <div id="list_obat_container"></div>
                <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
                    <a href="#" id="link_cetak_etiket" target="_blank" class="btn-secondary"><i class="fa-solid fa-print"></i> Cetak Etiket</a>
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-check"></i> Selesaikan & Serahkan Obat</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('modalTelaah');
            const alergiWarning = document.getElementById('alergi_warning');

            document.querySelectorAll('.btn-telaah-trigger').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    const nama = this.getAttribute('data-nama');
                    const alergi = this.getAttribute('data-alergi');

                    document.getElementById('telaah_id').value = id;
                    document.getElementById('telaah_nama').value = nama;
                    document.getElementById('telaah_alergi').textContent = alergi;
                    
                    if (alergi === 'Tidak ada' || alergi === '') alergiWarning.style.display = 'none';
                    else alergiWarning.style.display = 'block';

                    document.getElementById('link_cetak_etiket').href = 'cetak_etiket.php?id_kunjungan=' + id;

                    fetch('get_obat.php?id_kunjungan=' + id)
                        .then(response => response.text())
                        .then(html => { document.getElementById('list_obat_container').innerHTML = html; });

                    modal.classList.add('active');
                });
            });
            document.getElementById('closeTelaahBtn').addEventListener('click', function() { modal.classList.remove('active'); });
        });
    </script>
</body>
</html>