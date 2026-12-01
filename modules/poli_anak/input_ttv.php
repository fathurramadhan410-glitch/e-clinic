<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Perawat';
 $id_poli_aktif = $_SESSION['id_poli'] ?? 0; // OTOMATIS AMBIL DARI SESI LOGIN

// Ambil nama poli untuk ditampilkan di judul
 $stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
 $stmt_poli->execute([$id_poli_aktif]);
 $data_poli = $stmt_poli->fetch();
 $nama_poli_aktif = $data_poli ? $data_poli['nama_poli'] : 'Poli';

 $stmt = $pdo->prepare("SELECT k.id as id_kunjungan, k.nomor_antrean, k.jenis_bayar, p.nama, p.no_rm, p.tanggal_lahir
                       FROM kunjungan k JOIN pasien p ON k.id_pasien = p.id
                       WHERE k.tanggal_kunjungan = ? AND k.id_poli = ? AND k.status = 'Menunggu'
                       ORDER BY k.nomor_antrean ASC");
 $stmt->execute([date('Y-m-d'), $id_poli_aktif]);
 $pasien_butuh_ttv = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input TTV | E-Clinic System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-workspace: #f8fafc; --sidebar-bg: #073b61; --card-white: #ffffff; --text-main: #0f172a; --text-body: #334155; --text-muted: #64748b; --border-light: #e2e8f0; --primary-blue: #0284c7; --primary-dark: #0369a1; --radius-box: 16px; }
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
    overflow-y: auto; }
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
        .card { background: var(--card-white); padding: 32px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02); }
        .card-header-title { font-size: 1.25rem; color: var(--text-main); font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .card-header-title i { color: var(--primary-blue); }
        .table-responsive { overflow-x: auto; width: 100%; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; color: var(--text-muted); padding: 16px 20px; border-bottom: 2px solid var(--border-light); font-weight: 600; text-transform: uppercase; font-size: 0.75rem; background: #f8fafc; }
        td { padding: 16px 20px; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; color: var(--text-body); }
        td strong { color: var(--text-main); font-size: 1rem; }
        .btn-ttv { background: #10b981; color: white; padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s ease; }
        .btn-ttv:hover { background: #059669; }
        .btn-primary { padding: 12px 32px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border: none; border-radius: 8px; color: #ffffff; font-size: 0.9rem; font-weight: 600; cursor: pointer; }
        .btn-secondary { background: #cbd5e1; color: var(--text-body); padding: 12px 24px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 0.9rem; }
        .form-group { margin-bottom: 4px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-body); margin-bottom: 8px; }
        .form-control { width: 100%; padding: 11px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; color: var(--text-main); }
        .alert-success { padding: 14px 18px; background: #d1fae5; color: #059669; border: 1px solid #6ee7b7; border-radius: 8px; font-size: 0.9rem; font-weight: 500; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); justify-content: center; align-items: flex-start; z-index: 1000; overflow-y: auto; padding: 20px 0; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: white; padding: 32px; border-radius: var(--radius-box); width: 90%; max-width: 650px; box-shadow: 0 20px 25px rgba(0,0,0,0.2); margin: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; border-bottom: 1px solid var(--border-light); padding-bottom: 16px; }
        .modal-header h2 { font-size: 1.25rem; color: var(--text-main); font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .close-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); }
        .modal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .modal-footer { margin-top: 28px; display: flex; justify-content: flex-end; gap: 12px; }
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
                <a href="antrean_poli.php"><i class="fa-solid fa-list-check"></i> Antrean Poli</a>
                <a href="input_ttv.php" class="active"><i class="fa-solid fa-stethoscope"></i> Input TTV</a>
                <a href="surat_kontrol.php"><i class="fa-solid fa-file-medical"></i> Surat Kontrol</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <div><h1>Input TTV - <?= htmlspecialchars($nama_poli_aktif) ?></h1></div>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Petugas: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <?php if (isset($_GET['status']) && $_GET['status'] == 'ttv_sukses'): ?>
                <div class="alert-success"><i class="fa-solid fa-circle-check" style="font-size: 1.2rem;"></i><span>Data TTV berhasil disimpan! Pasien siap diperiksa dokter.</span></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-temperature-half"></i> Pasien Menunggu Input TTV</div>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>No. Antrean</th><th>Nama Pasien</th><th>Usia</th><th>Jenis Bayar</th><th style="text-align: center;">Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($pasien_butuh_ttv) > 0): ?>
                                <?php foreach ($pasien_butuh_ttv as $a): 
                                    $usia = !empty($a['tanggal_lahir']) ? (new DateTime())->diff(new DateTime($a['tanggal_lahir']))->y . " Th" : '-';
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($a['nomor_antrean']) ?></strong></td>
                                    <td><?= htmlspecialchars($a['nama']) ?></td>
                                    <td><?= $usia ?></td>
                                    <td><?= htmlspecialchars($a['jenis_bayar']) ?></td>
                                    <td style="text-align: center;">
                                        <button type="button" class="btn-ttv btn-ttv-trigger" data-id="<?= $a['id_kunjungan'] ?>" data-nama="<?= htmlspecialchars($a['nama']) ?>">
                                            <i class="fa-solid fa-pen-to-square"></i> Input TTV
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align: center; color: #64748b; padding: 40px;"><i class="fa-solid fa-circle-info" style="margin-right: 8px;"></i> Tidak ada pasien yang menunggu TTV.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-overlay" id="modalTTV">
        <div class="modal-box">
            <div class="modal-header">
                <h2><i class="fa-solid fa-clipboard-list"></i> Input Tanda Vital & Triase</h2>
                <button type="button" class="close-btn" id="closeTtvBtn">&times;</button>
            </div>
            <form action="../../actions/proses_ttv.php" method="POST">
                <input type="hidden" name="id_kunjungan" id="ttv_id">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>Nama Pasien</label>
                    <input type="text" id="ttv_nama" class="form-control" readonly style="background: #f1f5f9;">
                </div>
                <div class="modal-grid">
                    <div class="form-group"><label>Tekanan Darah (mmHg)</label><input type="text" name="tekanan_darah" class="form-control" placeholder="120/80"></div>
                    <div class="form-group"><label>Suhu Tubuh (°C)</label><input type="number" step="0.1" name="suhu" class="form-control" placeholder="36.5"></div>
                    <div class="form-group"><label>Denyut Nadi (bpm)</label><input type="number" name="nadi" class="form-control" placeholder="80"></div>
                    <div class="form-group"><label>Respirasi (x/menit)</label><input type="number" name="respirasi" class="form-control" placeholder="20"></div>
                    <div class="form-group"><label>Berat Badan (kg)</label><input type="number" step="0.1" name="berat_badan" class="form-control" placeholder="60"></div>
                    <div class="form-group"><label>Tinggi Badan (cm)</label><input type="number" name="tinggi_badan" class="form-control" placeholder="170"></div>
                    <div class="form-group">
                        <label>Golongan Darah</label>
                        <select name="golongan_darah" class="form-control">
                            <option value="-">Tidak Tahu</option><option value="A">A</option><option value="B">B</option><option value="AB">AB</option><option value="O">O</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label>Keluhan Utama</label>
                    <textarea name="keluhan" class="form-control" rows="2" placeholder="Demam tinggi selama 3 hari"></textarea>
                </div>
                <div class="form-group" style="margin-top: 15px;">
                    <label>Riwayat Alergi (Obat/Makanan)</label>
                    <input type="text" name="alergi" class="form-control" placeholder="Tulis 'Tidak ada' jika bersih" style="border-color: #fca5a5;">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="cancelTtvBtn">Batal</button>
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk" style="margin-right: 6px;"></i> Simpan & Lanjut ke Dokter</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('modalTTV');
            const ttvId = document.getElementById('ttv_id');
            const ttvNama = document.getElementById('ttv_nama');

            document.querySelectorAll('.btn-ttv-trigger').forEach(button => {
                button.addEventListener('click', function() {
                    ttvId.value = this.getAttribute('data-id');
                    ttvNama.value = this.getAttribute('data-nama');
                    modal.classList.add('active');
                });
            });

            document.getElementById('closeTtvBtn').addEventListener('click', function() { modal.classList.remove('active'); });
            document.getElementById('cancelTtvBtn').addEventListener('click', function() { modal.classList.remove('active'); });
            window.addEventListener('click', function(e) { if (e.target === modal) { modal.classList.remove('active'); } });
        });
    </script>
</body>
</html>