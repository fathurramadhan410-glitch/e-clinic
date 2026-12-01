<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: ../../index.php"); exit; }
require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'] ?? 'Dokter';
 $id_poli_aktif = $_SESSION['id_poli'] ?? 0;

 $stmt_poli = $pdo->prepare("SELECT nama_poli FROM poliklinik WHERE id = ?");
 $stmt_poli->execute([$id_poli_aktif]);
 $nama_poli_aktif = $stmt_poli->fetchColumn() ?: 'Poli';

if (!isset($_GET['id_kunjungan'])) { die("ID Kunjungan tidak ada!"); }
 $id_kunjungan = (int)$_GET['id_kunjungan'];

 $stmt = $pdo->prepare("
    SELECT k.*, p.nama, p.no_rm, p.tanggal_lahir, p.jenis_kelamin,
           tv.tekanan_darah, tv.suhu, tv.nadi, tv.berat_badan, tv.golongan_darah, tv.keluhan as keluhan_pasien
    FROM kunjungan k
    JOIN pasien p ON k.id_pasien = p.id
    LEFT JOIN tanda_vital tv ON k.id = tv.id_kunjungan
    WHERE k.id = ?
");
 $stmt->execute([$id_kunjungan]);
 $pasien = $stmt->fetch();

if (!$pasien) { die("Data pasien tidak ditemukan."); }
 $usia = !empty($pasien['tanggal_lahir']) ? (new DateTime())->diff(new DateTime($pasien['tanggal_lahir']))->y . " Th" : '-';

 $obats = $pdo->query("SELECT * FROM obat WHERE stok > 0 ORDER BY nama_obat ASC")->fetchAll();
 $icds = $pdo->query("SELECT * FROM icd10 ORDER BY deskripsi ASC")->fetchAll();
 $polis = $pdo->query("SELECT * FROM poliklinik")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeriksaan Pasien | E-Clinic System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
        
        .patient-banner { background: var(--card-white); padding: 20px; border-radius: var(--radius-box); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; border-left: 5px solid var(--primary-blue); border-top: 1px solid var(--border-light); border-right: 1px solid var(--border-light); border-bottom: 1px solid var(--border-light); }
        .patient-banner h2 { margin: 0 0 5px 0; font-size: 1.2rem; color: var(--text-main); }
        .patient-banner p { margin: 0; color: var(--text-muted); font-size: 0.85rem; }
        
        .card { background: var(--card-white); padding: 26px; border-radius: var(--radius-box); border: 1px solid var(--border-light); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06); margin-bottom: 24px; }
        .card-header-title { font-size: 1.1rem; color: var(--text-main); font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-light); padding-bottom: 14px; }
        .card-header-title i { color: var(--primary-blue); }
        
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; color: var(--text-body); }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; color: var(--text-main); transition: all 0.2s ease; }
        .form-control:focus { outline: none; border-color: var(--primary-blue); background: #ffffff; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15); }
        textarea.form-control { resize: vertical; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .obat-row, .lab-row { display: flex; gap: 10px; margin-bottom: 15px; }
        
        .btn-add-item { background: #10b981; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; margin-top: 10px; font-size: 0.85rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
        .btn-add-lab { background: #0d9488; }
        .btn-submit-final { background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); color: white; padding: 14px 40px; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2); }
        
        .select2-container .select2-selection--single { height: 42px; padding: 6px; border-radius: 8px; border: 1px solid var(--border-light) !important; background: #f8fafc; }
        .select2-container .select2-selection--single .select2-selection__rendered { padding-left: 8px; font-size: 0.9rem; color: var(--text-main); line-height: 30px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; }
        .select2-dropdown { border: 1px solid var(--border-light) !important; border-radius: 8px !important; }
        
        .rujukan-box { display: none; background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px dashed var(--primary-blue); margin-top: 15px; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span>Dokter <?= htmlspecialchars($nama_poli_aktif) ?></span>
            </div>
            <div class="sidebar-menu">
                <a href="../../dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="daftar_pasien.php" class="active"><i class="fa-solid fa-list-check"></i> Antrean Pasien</a>
                <a href="rekam_medis.php"><i class="fa-solid fa-file-medical"></i> Rekam Medis (SOAP)</a>
                <a href="resep_elektronik.php"><i class="fa-solid fa-prescription-bottle-medical"></i> Resep Elektronik</a>
                <a href="order_lab.php"><i class="fa-solid fa-flask-vial"></i> Order Penunjang Medis</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Pemeriksaan Medis</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Dokter: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <div class="patient-banner">
                <div>
                    <h2><?= htmlspecialchars($pasien['nama']) ?> (<?= $usia ?>)</h2>
                    <p>No. RM: <?= $pasien['no_rm'] ?> | Bayar: <?= htmlspecialchars($pasien['jenis_bayar']) ?></p>
                </div>
                <div style="text-align: right; font-size: 0.85rem; color: var(--text-muted);">
                    <strong>Tanda Vital:</strong><br>
                    TD: <?= htmlspecialchars($pasien['tekanan_darah'] ?? '-') ?> | Suhu: <?= htmlspecialchars($pasien['suhu'] ?? '-') ?> | Nadi: <?= htmlspecialchars($pasien['nadi'] ?? '-') ?> | BB: <?= htmlspecialchars($pasien['berat_badan'] ?? '-') ?> kg
                </div>
            </div>

            <form action="../../actions/proses_pemeriksaan.php" method="POST">
                <input type="hidden" name="id_kunjungan" value="<?= $id_kunjungan ?>">
                
                <!-- 1. FORM SOAP -->
                <div class="card">
                    <div class="card-header-title"><i class="fa-solid fa-file-medical"></i> Rekam Medis (SOAP)</div>
                    <div class="form-group">
                        <label>S (Subjective) - Keluhan Pasien</label>
                        <textarea name="keluhan" class="form-control" rows="2"><?= htmlspecialchars($pasien['keluhan_pasien'] ?? '') ?></textarea>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>O (Objective) - Pemeriksaan Fisik</label>
                            <textarea name="pemeriksaan_fisik" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label>A (Assessment) - Diagnosa (Cari ICD-10)</label>
                            <select name="diagnosa" class="form-control js-select2-icd" required>
                                <option value="">Ketik nama penyakit atau kode...</option>
                                <?php foreach ($icds as $icd): ?>
                                    <option value="<?= $icd['kode'] ?> - <?= htmlspecialchars($icd['deskripsi']) ?>"><?= $icd['kode'] ?> - <?= htmlspecialchars($icd['deskripsi']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 16px;">
                        <label>P (Plan) - Tatalaksana / Rencana</label>
                        <textarea name="tatalaksana" class="form-control" rows="2"></textarea>
                    </div>
                </div>

                <!-- 2. FORM RESEP ELEKTRONIK -->
                <div class="card">
                    <div class="card-header-title"><i class="fa-solid fa-prescription-bottle-medical"></i> Resep Elektronik</div>
                    <div id="resepContainer">
                        <div class="obat-row">
                            <select name="id_obat[]" class="form-control js-select2-obat" required style="flex: 2;">
                                <option value="">Cari obat di Farmasi...</option>
                                <?php foreach ($obats as $obat): ?>
                                    <option value="<?= $obat['id'] ?>"><?= htmlspecialchars($obat['nama_obat']) ?> (Stok: <?= $obat['stok'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="aturan_pakai[]" class="form-control" placeholder="Aturan (cth: 3x1)" style="flex: 1;">
                        </div>
                    </div>
                    <button type="button" onclick="tambahObat()" class="btn-add-item"><i class="fa-solid fa-plus"></i> Tambah Obat</button>
                    <div class="form-group" style="margin-top: 20px; margin-bottom: 0;">
                        <label>Catatan Dokter / Anjuran</label>
                        <textarea name="catatan_resep" class="form-control" rows="2" placeholder="Contoh: Banyak minum air putih, istirahat cukup"></textarea>
                    </div>
                </div>

                <!-- 3. STATUS AKHIR & RUJUKAN -->
                <div class="card">
                    <div class="card-header-title"><i class="fa-solid fa-user-tag"></i> Status Akhir Pasien & Rujukan</div>
                    <div class="form-group">
                        <label>Status Tindakan</label>
                        <select name="status_pasien" id="status_pasien" class="form-control" required onchange="toggleRujukan()">
                            <option value="Pulang">Pulang (Selesai Pelayanan)</option>
                            <option value="Kontrol">Kontrol Kembali</option>
                            <option value="Rawat Inap">Rawat Inap / Opname</option>
                            <option value="Rujuk Internal">Rujuk ke Poli Lain (Internal)</option>
                            <option value="Rujuk Eksternal">Rujuk Keluar (RS/Klinik Lain)</option>
                        </select>
                    </div>

                    <!-- Form Rujukan Internal -->
                    <div class="rujukan-box" id="rujuk_internal">
                        <h4 style="margin-bottom:10px; color:var(--primary-dark);">Data Rujukan Internal</h4>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Poli Tujuan</label>
                                <select name="rujuk_internal_poli" class="form-control">
                                    <option value="">-- Pilih Poli --</option>
                                    <?php foreach($polis as $poli): ?>
                                        <option value="<?= $poli['id'] ?>"><?= htmlspecialchars($poli['nama_poli']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal & Jam Rujuk</label>
                                <input type="datetime-local" name="rujuk_internal_tanggal" class="form-control">
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Diagnosa Dokter Perujuk</label>
                            <textarea name="rujuk_internal_diagnosa" class="form-control" rows="2"></textarea>
                        </div>
                    </div>

                    <!-- Form Rujukan Eksternal -->
                    <div class="rujukan-box" id="rujuk_eksternal">
                        <h4 style="margin-bottom:10px; color:var(--primary-dark);">Data Rujukan Eksternal</h4>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>RS / Klinik Tujuan</label>
                                <input type="text" name="rujuk_eksternal_rs" class="form-control" placeholder="Contoh: RS Ulin Banjarmasin">
                            </div>
                            <div class="form-group">
                                <label>Tanggal & Jam Rujuk</label>
                                <input type="datetime-local" name="rujuk_eksternal_tanggal" class="form-control">
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Diagnosa Dokter Perujuk</label>
                            <textarea name="rujuk_eksternal_diagnosa" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>

                <div style="text-align: right; margin-bottom: 30px;">
                    <button type="submit" class="btn-submit-final"><i class="fa-solid fa-circle-check"></i> Simpan & Selesai Pemeriksaan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.js-select2-icd').select2({ placeholder: "Ketik nama penyakit atau kode ICD-10...", width: '100%' });
            $('.js-select2-obat').select2({ placeholder: "Ketik nama obat...", width: '100%' });
        });

        function toggleRujukan() {
            let status = document.getElementById('status_pasien').value;
            document.getElementById('rujuk_internal').style.display = (status === 'Rujuk Internal') ? 'block' : 'none';
            document.getElementById('rujuk_eksternal').style.display = (status === 'Rujuk Eksternal') ? 'block' : 'none';
        }

        function tambahObat() {
            const container = document.getElementById('resepContainer');
            const row = document.createElement('div');
            row.className = 'obat-row';
            row.style.marginBottom = '15px';
            row.innerHTML = `
                <select name="id_obat[]" class="form-control js-select2-obat" required style="flex: 2;">
                    <option value="">Cari obat di Farmasi...</option>
                    <?php foreach ($obats as $obat): ?>
                        <option value="<?= $obat['id'] ?>"><?= htmlspecialchars($obat['nama_obat']) ?> (Stok: <?= $obat['stok'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="aturan_pakai[]" class="form-control" placeholder="Aturan (cth: 3x1)" style="flex: 1;">
            `;
            container.appendChild(row);
            $(row).find('.js-select2-obat').select2({ width: '100%' });
        }
    </script>
</body>
</html>