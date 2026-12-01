<?php
session_start();
if (!isset($_SESSION['user_id'])) { 
    header("Location: ../../index.php"); 
    exit; 
}

require '../../config/database.php';

 $nama_user = $_SESSION['nama_lengkap'];
 $pesan_sukses = '';
if (isset($_GET['sukses'])) {
    $pesan_sukses = $_GET['sukses'];
}

 $polis = $pdo->query("SELECT * FROM poliklinik")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Pasien Baru | E-Clinic System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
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
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 4px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-body); margin-bottom: 8px; }
        .form-control { width: 100%; padding: 10px 14px; font-size: 0.9rem; border-radius: 8px; border: 1px solid var(--border-light); background: #f8fafc; color: var(--text-main); transition: all 0.2s ease; }
        .form-control:focus { outline: none; border-color: var(--primary-blue); background: #ffffff; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15); }
        .section-divider { grid-column: span 2; border-top: 1px dashed var(--border-light); padding-top: 24px; margin-top: 14px; }
        .section-divider h3 { font-size: 1.05rem; color: var(--primary-dark); font-weight: 700; display: flex; align-items: center; gap: 8px; }
        .btn-container { margin-top: 28px; text-align: right; }
        .btn-primary { padding: 12px 32px; background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-dark) 100%); border: none; border-radius: 8px; color: #ffffff; font-size: 0.9rem; font-weight: 600; cursor: pointer; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2); }
        .alert-success { padding: 14px 18px; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; border-radius: 8px; font-size: 0.9rem; font-weight: 500; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .section-divider { grid-column: span 1; } .main-content { padding: 20px; } }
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
                <a href="pendaftaran_baru.php" class="active"><i class="fa-solid fa-user-plus"></i> Pendaftaran Pasien</a>
                <a href="data_pasien.php"><i class="fa-solid fa-address-book"></i> Data Pasien</a>
                <a href="jadwal_dokter.php"><i class="fa-solid fa-calendar-days"></i> Jadwal Dokter</a>
                <a href="sep_bpjs.php"><i class="fa-solid fa-id-card-clip"></i> Bridging BPJS (SEP)</a>
                <a href="../../logout.php" class="logout-btn"><i class="fa-solid fa-power-off"></i> Keluar Sistem</a>
            </div>
        </div>

        <div class="main-content">
            <div class="navbar">
                <h1>Pendaftaran Pasien Baru</h1>
                <div class="user-profile">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">Petugas: <strong style="color: var(--text-main);"><?= htmlspecialchars($nama_user) ?></strong></span>
                    <div class="user-avatar"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                </div>
            </div>

            <?php if ($pesan_sukses == 'berhasil'): ?>
                <div class="alert-success">
                    <i class="fa-solid fa-circle-check" style="font-size: 1.2rem;"></i>
                    <span><strong>Pendaftaran Berhasil!</strong> Pasien baru telah terdaftar dan otomatis masuk antrean poliklinik tujuan.</span>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header-title"><i class="fa-solid fa-id-card"></i> Formulir Data Demografi & Kunjungan Pasien</div>
                <form action="../../actions/proses_pendaftaran.php" method="POST">
                    <div class="form-grid">
                        <div class="form-group"><label>NIK (Nomor Induk Kependudukan)</label><input type="text" name="nik" class="form-control" placeholder="Masukkan 16 digit NIK" required maxlength="16"></div>
                        <div class="form-group"><label>Nama Lengkap Pasien</label><input type="text" name="nama" class="form-control" placeholder="Nama sesuai KTP/KK" required></div>
                        <div class="form-group"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control" required></div>
                        <div class="form-group"><label>Jenis Kelamin</label><select name="jenis_kelamin" class="form-control" required><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
                        <div class="form-group"><label>Agama</label><input type="text" name="agama" class="form-control" placeholder="Contoh: Islam, Kristen, dll."></div>
                        <div class="form-group"><label>Status Pernikahan</label><select name="status_pernikahan" class="form-control"><option value="Belum Menikah">Belum Menikah</option><option value="Menikah">Menikah</option><option value="Janda/Duda">Janda/Duda</option></select></div>
                        <div class="form-group"><label>Pekerjaan</label><input type="text" name="pekerjaan" class="form-control" placeholder="Contoh: Karyawan Swasta"></div>
                        <div class="form-group"><label>Nomor Telepon / HP</label><input type="text" name="no_telepon" class="form-control" placeholder="Contoh: 081234xxxxxx"></div>
                        <div class="form-group"><label>Kontak Darurat (Nama & No. HP)</label><input type="text" name="kontak_darurat" class="form-control" placeholder="Contoh: Ibu Kandung - 0857xxxx"></div>
                        <div class="form-group"><label>Status Khusus Pasien</label><select name="status_khusus" class="form-control"><option value="Normal">Normal</option><option value="Ibu Hamil">Ibu Hamil</option></select></div>
                        <div class="form-group" style="grid-column: span 2;"><label>Alamat Lengkap Domisili</label><textarea name="alamat" class="form-control" rows="3" placeholder="Tuliskan jalan, RT/RW, kelurahan, dan kecamatan"></textarea></div>

                        <div class="section-divider"><h3><i class="fa-solid fa-hospital-user"></i> Data Kunjungan (Check-in Otomatis)</h3></div>
                        <div class="form-group"><label>Poliklinik Tujuan</label><select name="id_poli" class="form-control" required><option value="">-- Pilih Poliklinik --</option><?php foreach ($polis as $poli): ?><option value="<?= $poli['id'] ?>"><?= htmlspecialchars($poli['nama_poli']) ?></option><?php endforeach; ?></select></div>
                        
                        <div class="form-group">
                            <label>Jenis Pembayaran / Penjamin</label>
                            <select name="jenis_bayar" id="jenis_bayar" class="form-control" required onchange="toggleAsuransi()">
                                <option value="Umum">Umum / Mandiri</option>
                                <option value="BPJS">BPJS Kesehatan</option>
                                <option value="Asuransi">Asuransi Swasta</option>
                            </select>
                        </div>
                        
                        <!-- Dropdown Asuransi Dinamis -->
                        <div class="form-group" id="nama_asuransi_group" style="display: none;">
                            <label>Nama Perusahaan Asuransi</label>
                            <select name="nama_perusahaan" id="nama_perusahaan" class="form-control">
                                <option value="">-- Pilih Perusahaan --</option>
                                <option value="PT AXA Mandiri Financial Services">PT AXA Mandiri Financial Services</option>
                                <option value="PT Asuransi Jiwa Inhealth Indonesia">PT Asuransi Jiwa Inhealth Indonesia</option>
                                <option value="PT Asuransi Jiwa BNI Life Insurance">PT Asuransi Jiwa BNI Life Insurance</option>
                            </select>
                        </div>
                    </div>
                    <div class="btn-container"><button type="submit" class="btn-primary"><i class="fa-solid fa-circle-check" style="margin-right: 6px;"></i> Daftarkan & Buat Antrean Pasien</button></div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleAsuransi() {
            let val = document.getElementById('jenis_bayar').value;
            let grp = document.getElementById('nama_asuransi_group');
            if (val === 'Asuransi') {
                grp.style.display = 'block';
                document.getElementById('nama_perusahaan').setAttribute('required', 'required');
            } else {
                grp.style.display = 'none';
                document.getElementById('nama_perusahaan').removeAttribute('required');
            }
        }
    </script>
</body>
</html>