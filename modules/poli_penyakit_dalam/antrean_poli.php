<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

$nama_user = $_SESSION['nama_lengkap'] ?? 'Petugas';
$id_poli_aktif = $_SESSION['id_poli'] ?? 0;

// 1. AUTO HAPUS DATA DILEWATI KEMARIN
$pdo->prepare("DELETE FROM kunjungan WHERE tanggal_kunjungan < CURDATE() AND LOWER(status) = 'dilewati'")->execute([]);

// 2. LOGIKA LEWATI ANTREAN (pindah ke urutan belakang)
if (isset($_GET['lewati_id'])) {
    $id_lewati = (int)$_GET['lewati_id'];

    $stmt_max = $pdo->prepare("SELECT MAX(CAST(nomor_antrean AS UNSIGNED)) as max_q FROM kunjungan WHERE tanggal_kunjungan = CURDATE() AND id_poli = ?");
    $stmt_max->execute([$id_poli_aktif]);
    $max_q = (int)$stmt_max->fetchColumn();
    $new_q = $max_q + 1;

    $stmt = $pdo->prepare("UPDATE kunjungan SET status = 'Dilewati', nomor_antrean = ? WHERE id = ?");
    $stmt->execute([$new_q, $id_lewati]);
    header("Location: antrean_poli.php?sukses=lewati");
    exit;
}

// 3. FILTER TANGGAL
$tgl_filter = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Nama poli
$stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
$stmt_poli->execute([$id_poli_aktif]);
$data_poli = $stmt_poli->fetch();
$nama_poli_aktif = $data_poli ? $data_poli['nama_poli'] : 'Poli';

// 4. STATISTIK BULANAN
$stmt_bulanan = $pdo->prepare("SELECT COUNT(*) as total FROM kunjungan WHERE id_poli = ? AND MONTH(tanggal_kunjungan) = MONTH(CURDATE()) AND YEAR(tanggal_kunjungan) = YEAR(CURDATE()) AND LOWER(status) IN ('selesai', 'diperiksa')");
$stmt_bulanan->execute([$id_poli_aktif]);
$total_bulanan = $stmt_bulanan->fetchColumn();

// 5. EXPORT KE EXCEL
if (isset($_GET['export'])) {
    $nama_file_poli = str_replace(' ', '_', $nama_poli_aktif);
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=Laporan_Kunjungan_" . $nama_file_poli . "_" . $tgl_filter . ".xls");

    $stmt_exp = $pdo->prepare("SELECT k.nomor_antrean, p.nama, k.jenis_bayar, k.status, k.tanggal_kunjungan FROM kunjungan k JOIN pasien p ON k.id_pasien = p.id WHERE k.tanggal_kunjungan = ? AND k.id_poli = ? ORDER BY CAST(k.nomor_antrean AS UNSIGNED) ASC");
    $stmt_exp->execute([$tgl_filter, $id_poli_aktif]);
    $data_exp = $stmt_exp->fetchAll();

    echo "<table border='1'><tr><th>No Antrean</th><th>Nama Pasien</th><th>Penjamin</th><th>Status</th><th>Tanggal</th></tr>";
    foreach ($data_exp as $d) {
        echo "<tr><td>{$d['nomor_antrean']}</td><td>{$d['nama']}</td><td>{$d['jenis_bayar']}</td><td>{$d['status']}</td><td>{$d['tanggal_kunjungan']}</td></tr>";
    }
    echo "</table>";
    exit;
}

// DATA ANTREAN
$stmt = $pdo->prepare("SELECT k.id as id_kunjungan, k.nomor_antrean, k.status, k.jenis_bayar, p.nama
                       FROM kunjungan k JOIN pasien p ON k.id_pasien = p.id
                       WHERE k.tanggal_kunjungan = ? AND k.id_poli = ?
                       ORDER BY CAST(k.nomor_antrean AS UNSIGNED) ASC");
$stmt->execute([$tgl_filter, $id_poli_aktif]);
$antrean = $stmt->fetchAll();

function getStatusBadge($status) {
    switch (strtolower($status)) {
        case 'menunggu': return '<span class="badge badge-waiting">Menunggu</span>';
        case 'diperiksa': return '<span class="badge badge-active">Diperiksa</span>';
        case 'selesai': return '<span class="badge badge-success">Selesai</span>';
        case 'dilewati': return '<span class="badge badge-skipped">Dilewati</span>';
        default: return htmlspecialchars($status);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Antrean Poli | E-Clinic System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-workspace: #f8fafc; --sidebar-bg: #073b61; --card-white: #ffffff; --text-main: #0f172a; --text-body: #334155; --text-muted: #64748b; --border-light: #e2e8f0; --primary-blue: #0284c7; --primary-dark: #0369a1; --radius-box: 16px; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg-workspace); min-height: 100vh; color: var(--text-body); }
        .dashboard-container { display: flex; min-height: 100vh; width: 100%; }
        .sidebar { width: 270px; height: 100vh; position: sticky; top: 0; background: #073b61; color: #ffffff; padding: 30px 18px; display: flex; flex-direction: column; flex-shrink: 0; box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15); z-index: 10; overflow-y: auto; }
        .sidebar-header { text-align: center; padding-bottom: 28px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); margin-bottom: 28px; }
        .sidebar-header .logo-icon { font-size: 2.4rem; color: #38bdf8; margin-bottom: 10px; }
        .sidebar-header h3 { font-size: 1.25rem; font-weight: 700; color: #f8fafc; }
        .sidebar-header span { font-size: 0.75rem; color: #38bdf8; text-transform: uppercase; letter-spacing: 1.5px; display: block; margin-top: 4px; font-weight: 600; }
        .sidebar-menu { display: flex; flex-direction: column; gap: 6px; flex-grow: 1; }
        .sidebar-menu a { display: flex; align-items: center; gap: 14px; color: #cbd5e1; text-decoration: none; padding: 12px 16px; border-radius: 12px; font-size: 0.9rem; font-weight: 500; transition: all 0.25s ease; }
        .sidebar-menu a i { font-size: 1.05rem; width: 24px; text-align: center; color: #94a3b8; }
        .sidebar-menu a:hover { background: rgba(255, 255, 255, 0.08); color: #ffffff; }
        .sidebar-menu a.active { background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); color: #ffffff; font-weight: 600; box-shadow: 0 4px 14px rgba(2, 132, 199, 0.3); }
        .sidebar-menu a.active i { color: #ffffff; }
        .sidebar-menu a.logout-btn { margin-top: auto; background: rgba(239, 68, 68, 0.1); color: #fca5a5; }
        .sidebar-menu a.logout-btn:hover { background: #ef4444; color: #ffffff; }
        .main-content { flex-grow: 1; padding: 32px 40px; overflow-x: hidden; display: flex; flex-direction: column; gap: 24px; }
        .navbar { display: flex; justify-content: space-between; align-items: center; background: var(--card-white); padding: 18px 28px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .navbar h1 { font-size: 1.4rem; color: var(--text-main); font-weight: 700; }
        .user-profile { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 42px; height: 42px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; }

        .stats-row { display: flex; gap: 20px; flex-wrap: wrap; }
        .stat-box { flex: 1; min-width: 200px; background: var(--card-white); padding: 20px; border-radius: 12px; border: 1px solid var(--border-light); display: flex; align-items: center; gap: 15px; }
        .stat-box i { font-size: 2rem; color: var(--primary-blue); }
        .stat-box h3 { font-size: 1.8rem; font-weight: 800; color: var(--text-main); }
        .stat-box p { font-size: 0.85rem; color: var(--text-muted); }

        .filter-bar { display: flex; gap: 15px; align-items: center; background: var(--card-white); padding: 15px 20px; border-radius: 12px; border: 1px solid var(--border-light); }
        .filter-bar input { padding: 8px 12px; border: 1px solid var(--border-light); border-radius: 6px; font-family: 'Inter', sans-serif; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary { background: var(--primary-blue); color: white; }
        .btn-success { background: #10b981; color: white; }

        .card { background: var(--card-white); padding: 32px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02); }
        .card-header-title { font-size: 1.25rem; color: var(--text-main); font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .card-header-title i { color: var(--primary-blue); }
        .table-responsive { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; color: var(--text-muted); padding: 16px 20px; border-bottom: 2px solid var(--border-light); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; background: #f8fafc; }
        td { padding: 16px 20px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); }
        td strong { color: var(--text-main); font-size: 1rem; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
        .badge-waiting { background: #fef3c7; color: #d97706; }
        .badge-active { background: #e0f2fe; color: #0369a1; }
        .badge-success { background: #d1fae5; color: #059669; }
        .badge-skipped { background: #fee2e2; color: #b91c1c; }
        .action-group { display: flex; gap: 8px; justify-content: center; align-items: center; }
        .btn-action { padding: 8px 14px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s ease; border: none; cursor: pointer; }
        .btn-call { background: #d1fae5; color: #059669; }
        .btn-call:hover { background: #059669; color: #ffffff; }
        .btn-skip { background: #fee2e2; color: #b91c1c; }
        .btn-skip:hover { background: #b91c1c; color: #ffffff; }
        .alert-success { padding: 14px 18px; background: #d1fae5; color: #059669; border: 1px solid #6ee7b7; border-radius: 8px; font-size: 0.9rem; font-weight: 500; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
        .status-done { color: #059669; font-weight: 600; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span><?= htmlspecialchars($nama_poli_aktif) ?></span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="antrean_poli.php" class="active"><i class="fa-solid fa-list-check"></i> Antrean Poli</a>
                <a href="input_ttv.php"><i class="fa-solid fa-stethoscope"></i> Input TTV</a>
                <a href="surat_kontrol.php"><i class="fa-solid fa-file-medical"></i> Surat Kontrol</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <div><h1>Daftar Antrean - <?= htmlspecialchars($nama_poli_aktif) ?></h1></div>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Petugas: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <?php if (isset($_GET['sukses']) && $_GET['sukses'] == 'lewati'): ?>
                <div class="alert-success"><i class="fa-solid fa-circle-check" style="font-size: 1.2rem;"></i><span><strong>Berhasil!</strong> Pasien dilewati dan dipindah ke urutan belakang.</span></div>
            <?php endif; ?>

            <div class="stats-row">
                <div class="stat-box">
                    <i class="fa-solid fa-calendar-check"></i>
                    <div>
                        <h3><?= $total_bulanan ?></h3>
                        <p>Total Kunjungan Bulan Ini</p>
                    </div>
                </div>
                <div class="stat-box">
                    <i class="fa-solid fa-users"></i>
                    <div>
                        <h3><?= count($antrean) ?></h3>
                        <p>Total Antrean (<?= date('d M Y', strtotime($tgl_filter)) ?>)</p>
                    </div>
                </div>
            </div>

            <div class="filter-bar">
                <form action="" method="GET" style="display: flex; gap: 10px; align-items: center;">
                    <label><b>Tanggal:</b></label>
                    <input type="date" name="tanggal" value="<?= htmlspecialchars($tgl_filter) ?>" onchange="this.form.submit()">
                </form>
                <div style="margin-left: auto; display: flex; gap: 10px;">
                    <a href="?tanggal=<?= urlencode($tgl_filter) ?>&export=1" class="btn btn-success"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
                    <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-file-pdf"></i> Print / PDF</button>
                </div>
            </div>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-users-line"></i> Data Kunjungan <?= htmlspecialchars($nama_poli_aktif) ?></div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No. Antrean</th>
                                <th>Nama Pasien</th>
                                <th>Jenis Bayar</th>
                                <th>Status</th>
                                <th style="text-align: center; width: 250px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($antrean) > 0): ?>
                                <?php foreach ($antrean as $a): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($a['nomor_antrean']) ?></strong></td>
                                    <td><?= htmlspecialchars($a['nama']) ?></td>
                                    <td><?= htmlspecialchars($a['jenis_bayar']) ?></td>
                                    <td><?= getStatusBadge($a['status']) ?></td>
                                    <td>
                                        <div class="action-group">
                                            <?php $status = strtolower($a['status']); ?>
                                            <?php if ($status == 'menunggu'): ?>
                                                <button type="button" class="btn-action btn-call btn-panggil" data-nomor="<?= htmlspecialchars($a['nomor_antrean']) ?>" data-nama="<?= htmlspecialchars($a['nama']) ?>" data-poli="<?= htmlspecialchars($nama_poli_aktif) ?>">
                                                    <i class="fa-solid fa-volume-high"></i> Panggil
                                                </button>
                                                <a href="?lewati_id=<?= $a['id_kunjungan'] ?>" class="btn-action btn-skip" onclick="return confirm('Yakin ingin melewati antrean pasien ini? Pasien akan dipindah ke urutan belakang.')">
                                                    <i class="fa-solid fa-forward"></i> Lewati
                                                </a>
                                            <?php elseif ($status == 'dilewati'): ?>
                                                <button type="button" class="btn-action btn-call btn-panggil" data-nomor="<?= htmlspecialchars($a['nomor_antrean']) ?>" data-nama="<?= htmlspecialchars($a['nama']) ?>" data-poli="<?= htmlspecialchars($nama_poli_aktif) ?>">
                                                    <i class="fa-solid fa-volume-high"></i> Panggil Ulang
                                                </button>
                                                <span style="color: #b91c1c; font-size: 0.85rem; font-weight: 600;">Menunggu Respon</span>
                                            <?php elseif ($status == 'selesai'): ?>
                                                <span class="status-done"><i class="fa-solid fa-check-circle"></i> Pasien Sudah Selesai</span>
                                            <?php else: ?>
                                                <span style="color: #0369a1; font-size: 0.85rem; font-weight: 600;">Sedang Diperiksa</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align: center; color: #64748b; padding: 40px;"><i class="fa-solid fa-circle-info" style="margin-right: 8px;"></i> Tidak ada data kunjungan pada tanggal ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Pilih suara perempuan Indonesia (prioritas: Google, lalu Microsoft Gadis)
        function pilihSuaraCewek() {
            const semua = window.speechSynthesis.getVoices();
            const indo = semua.filter(v => v.lang === 'id-ID' || v.lang === 'id_ID' || v.lang.startsWith('id'));
            return indo.find(v => /google/i.test(v.name))
                || indo.find(v => /gadis|female|perempuan|wanita/i.test(v.name))
                || indo[0]
                || null;
        }

        // Daftar suara dimuat asinkron oleh browser, jadi dipanggil ulang saat siap
        window.speechSynthesis.onvoiceschanged = pilihSuaraCewek;

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-panggil').forEach(function(tombol) {
                tombol.addEventListener('click', function() {
                    const nomor = this.getAttribute('data-nomor');
                    const nama = this.getAttribute('data-nama');
                    const poli = this.getAttribute('data-poli');

                    window.speechSynthesis.cancel();
                    const teks = `Nomor antrean, ${nomor}, ${nama}, silakan menuju ${poli}`;
                    const pesan = new SpeechSynthesisUtterance(teks);
                    pesan.lang = 'id-ID';
                    pesan.rate = 0.9;
                    pesan.pitch = 1.1;

                    const suara = pilihSuaraCewek();
                    if (suara) pesan.voice = suara;

                    window.speechSynthesis.speak(pesan);
                });
            });
        });
    </script>
</body>
</html>