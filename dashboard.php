<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require 'config/database.php';

// Ambil data user dari session
 $nama_user = $_SESSION['nama_lengkap'] ?? 'Guest';
 $role_user = $_SESSION['role'] ?? 'Unknown'; 
 $id_poli_user = $_SESSION['id_poli'] ?? 0;

// Array menu dasar (TAMBAHAN MENU KASIR DI SINI)
 $menus = [
    'admin_pendaftaran' => [
        ['link' => 'modules/pendaftaran/pendaftaran_baru.php', 'text' => 'Pendaftaran Pasien Baru'],
        ['link' => 'modules/pendaftaran/data_pasien.php', 'text' => 'Data Pasien'],
        ['link' => 'modules/pendaftaran/jadwal_dokter.php', 'text' => 'Jadwal & Antrean Dokter'],
        ['link' => 'modules/pendaftaran/sep_bpjs.php', 'text' => 'Bridging BPJS (SEP)']
    ],
    'admin_poli' => [], 
    'dokter' => [],
    'kasir' => [
        ['link' => 'modules/kasir/antrean_bayar.php', 'text' => 'Antrean Pembayaran'],
        ['link' => 'modules/kasir/riwayat_pembayaran.php', 'text' =>'Riwayat Pembayaran'],
        ['link' => 'modules/kasir/laporan_keuangan.php', 'text' => 'Laporan Keuangan']
    ],
    'farmasi' => [
        ['link' => 'modules/farmasi/antrean_resep.php', 'text' => 'Antrean Resep Elektronik'],
        ['link' => 'modules/farmasi/riwayat_resep.php', 'text' => 'Riwayat & Telaah Resep'],
        ['link' => 'modules/farmasi/data_obat.php', 'text' => 'Data Obat (Stok)']
    ],
       'admin_user' => [
        ['link' => 'modules/admin_user/manajemen_user.php', 'text' => 'Manajemen User'],
        ['link' => 'modules/admin_user/data_tarif.php', 'text' => 'Data Tarif Layanan'],
        ['link' => 'modules/admin_user/data_jadwal_dokter.php', 'text' => 'Manajemen Jadwal Dokter'],
        ['link' => 'modules/admin_user/data_informasi.php', 'text' => 'Manajemen Informasi']
    ]
];

// LOGIKA DINAMIS
if ($role_user == 'admin_poli') {
    $poli_map = [
        1 => ['path' => 'poli_umum', 'text' => 'Poli Umum'],
        2 => ['path' => 'poli_gigi', 'text' => 'Poli Gigi'],
        3 => ['path' => 'poli_anak', 'text' => 'Poli Anak'],
        4 => ['path' => 'poli_penyakit_dalam', 'text' => 'Poli Penyakit Dalam']
    ];
    if (isset($poli_map[$id_poli_user])) {
        $p = $poli_map[$id_poli_user];
        $menus['admin_poli'] = [
            ['link' => "modules/{$p['path']}/antrean_poli.php", 'text' => "Antrean {$p['text']}"],
            ['link' => "modules/{$p['path']}/input_ttv.php", 'text' => "Input TTV {$p['text']}"],
            ['link' => "modules/{$p['path']}/surat_kontrol.php", 'text' => "Surat Kontrol {$p['text']}"]
        ];
    }
}

if ($role_user == 'dokter') {
    $dokter_map = [1 => 'dokter_umum', 2 => 'dokter_gigi', 3 => 'dokter_anak', 4 => 'dokter_penyakit_dalam'];
    if (isset($dokter_map[$id_poli_user])) {
        $folder = $dokter_map[$id_poli_user];
        $menus['dokter'] = [
            ['link' => "modules/{$folder}/daftar_pasien.php", 'text' => 'Antrean Pasien'],
            ['link' => "modules/{$folder}/rekam_medis.php", 'text' => 'Rekam Medis (SOAP)'],
            ['link' => "modules/{$folder}/resep_elektronik.php", 'text' => 'Resep Elektronik'],
            ['link' => "modules/{$folder}/order_lab.php", 'text' => 'Order Penunjang Medis']
        ];
    }
}

 $current_menus = $menus[$role_user] ?? [];

// AMBIL DATA STATISTIK
 $total_pasien = $pdo->query("SELECT COUNT(*) FROM pasien")->fetchColumn();
 $pasien_hari_ini = $pdo->query("SELECT COUNT(*) FROM kunjungan WHERE tanggal_kunjungan = CURDATE()")->fetchColumn();

 $hari_inggris = date('l');
 $hari_indo = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
 $hari_skg = $hari_indo[$hari_inggris];

 $stmt_dokter = $pdo->prepare("SELECT COUNT(DISTINCT id_dokter) FROM jadwal_dokter WHERE hari = ? AND status = 'Aktif'");
 $stmt_dokter->execute([$hari_skg]);
 $dokter_jaga = $stmt_dokter->fetchColumn();

 $stmt_antrean = $pdo->query("SELECT k.nomor_antrean, k.status, p.nama, pol.nama_poli FROM kunjungan k JOIN pasien p ON k.id_pasien = p.id JOIN poliklinik pol ON k.id_poli = pol.id WHERE k.tanggal_kunjungan = CURDATE() ORDER BY k.id DESC LIMIT 5");
 $antrean_terkini = $stmt_antrean->fetchAll();

 $stmt_chart = $pdo->query("SELECT pol.nama_poli, COUNT(k.id) as total FROM kunjungan k JOIN poliklinik pol ON k.id_poli = pol.id WHERE k.tanggal_kunjungan = CURDATE() GROUP BY pol.id");
 $chart_data = $stmt_chart->fetchAll();
 $chart_labels = json_encode(array_column($chart_data, 'nama_poli'));
 $chart_values = json_encode(array_column($chart_data, 'total'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | E-Clinic System</title>
    
    <!-- Google Fonts (Inter) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome untuk Icon Modern -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-workspace: #f4f9fd;
            --sidebar-bg: #073b61;
            --card-white: #ffffff;
            --text-main: #0a2540;
            --text-body: #475569;
            --text-muted: #94a3b8;
            --border-light: #e6eff7;
            --primary-blue: #0284c7;
            --radius-box: 14px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: var(--bg-workspace);
            min-height: 100vh;
            color: var(--text-body);
        }

        /* LAYOUT DASHBOARD UTAMA */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* SIDEBAR DENGAN TEMA NAVY & INTERAKTIF */
        .sidebar {
            width: 270px;
            background: var(--sidebar-bg);
            color: #ffffff;
            padding: 30px 18px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            box-shadow: 4px 0 25px rgba(7, 59, 97, 0.15);
            z-index: 10;
        }

        .sidebar-header {
            text-align: center;
            padding-bottom: 25px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 25px;
        }

        .sidebar-header .logo-icon {
            font-size: 2.2rem;
            color: #38bdf8;
            margin-bottom: 8px;
            transition: transform 0.4s ease;
        }

        .sidebar:hover .sidebar-header .logo-icon {
            transform: rotate(15deg) scale(1.05);
        }

        .sidebar-header h3 {
            font-size: 1.2rem;
            font-weight: 700;
            color: #f8fafc;
        }

        .sidebar-header span {
            font-size: 0.75rem;
            color: #7dd3fc;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: block;
            margin-top: 2px;
            opacity: 0.8;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex-grow: 1;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #93c5fd;
            text-decoration: none;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .sidebar-menu a i {
            transition: transform 0.3s ease, color 0.3s ease;
        }

        .sidebar-menu a:hover i {
            transform: translateX(4px);
            color: #ffffff;
        }

        .sidebar-menu a:hover {
            background: rgba(255, 255, 255, 0.07);
            color: #ffffff;
            padding-left: 22px;
        }

        .sidebar-menu a.active {
            background: linear-gradient(90deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(2, 132, 199, 0.4);
        }

        .sidebar-menu a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 25%;
            height: 50%;
            width: 4px;
            background: #38bdf8;
            border-radius: 0 4px 4px 0;
        }

        .sidebar-menu a:active {
            transform: scale(0.97);
        }

        .sidebar-menu a.logout-btn {
            margin-top: auto;
            background: rgba(239, 68, 68, 0.1);
            color: #fca5a5;
        }

        .sidebar-menu a.logout-btn:hover {
            background: #ef4444;
            color: #ffffff;
            padding-left: 16px;
        }

        /* WORKSPACE AREA */
        .main-content {
            flex-grow: 1;
            padding: 30px 40px;
            overflow-x: hidden;
        }

        /* NAVBAR ATAS */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            background: var(--card-white);
            padding: 18px 26px;
            border-radius: var(--radius-box);
            border: 1px solid var(--border-light);
        }

        .navbar h1 {
            font-size: 1.4rem;
            color: var(--text-main);
            font-weight: 700;
        }

        .date-badge {
            background: #e0f2fe;
            color: #0369a1;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--primary-blue);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
        }

        /* GARIS PEMBATAS TEGAS HITAM */
        .section-divider {
            height: 2px;
            background: #000000;
            margin-bottom: 25px;
            border-radius: 2px;
            opacity: 0.85;
        }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            padding: 24px;
            border-radius: var(--radius-box);
            display: flex;
            align-items: center;
            gap: 18px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
        }

        .card-blue { background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); box-shadow: 0 4px 14px rgba(2, 132, 199, 0.25); }
        .card-green { background: linear-gradient(135deg, #10b981 0%, #047857 100%); box-shadow: 0 4px 14px rgba(16, 185, 129, 0.25); }
        .card-orange { background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%); box-shadow: 0 4px 14px rgba(245, 158, 11, 0.25); }
        .card-purple { background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%); box-shadow: 0 4px 14px rgba(99, 102, 241, 0.25); }

        .stat-card:hover { transform: translateY(-5px); }

        .stat-icon {
            width: 52px;
            height: 52px;
            background: rgba(255, 255, 255, 0.18);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #ffffff;
            flex-shrink: 0;
        }

        .stat-info h3 { font-size: 1.8rem; font-weight: 700; color: #ffffff; margin-bottom: 1px; line-height: 1.2; }
        .stat-info p { font-size: 0.85rem; color: rgba(255, 255, 255, 0.9); font-weight: 500; }

        /* DATA ROW LOWER: KOTAK DENGAN WARNA FULL SOLID */
        .dashboard-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }

        .chart-container, .queue-container {
            padding: 26px;
            border-radius: var(--radius-box);
            height: 430px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
        }

        /* Kotak Tren Pasien (Warna Penuh Biru Medis Lembut) */
        .chart-container {
            background-color: #e0f2fe;
            border: 2px solid #bae6fd;
        }

        /* Kotak Live Antrean (Warna Penuh Jingga Lembut) */
        .queue-container {
            background-color: #fef3c7;
            border: 2px solid #fde68a;
            display: flex;
            flex-direction: column;
        }

        .chart-container:hover, .queue-container:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12);
        }

        /* HEADER KOTAK DENGAN WARNA TERTENTU AGAR SEIMBANG */
        .card-header h2 {
            font-size: 1.2rem;
            color: #0f172a;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(15, 23, 42, 0.1);
        }

        .queue-list {
            overflow-y: auto;
            flex-grow: 1;
            margin-top: 15px;
            padding-right: 5px;
        }

        /* ITEM LIST DI DALAM KOTAK JINGGA FULL */
        .queue-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 14px;
            margin-bottom: 10px;
            background: #ffffff;
            border-radius: 10px;
            border: 1px solid #fcd34d;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }

        .queue-item:hover {
            border-color: #f59e0b;
            background: #fffbeb;
        }

        .queue-info h4 {
            font-size: 0.9rem;
            color: #0f172a;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .queue-info p {
            font-size: 0.8rem;
            color: #475569;
        }

        /* BADGES */
        .badge-status {
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: capitalize;
        }
        
        .badge-menunggu, .badge-Menunggu { background: #fef3c7; color: #b45309; border: 1px solid #f59e0b; }
        .badge-diperiksa, .badge-Diperiksa { background: #e0f2fe; color: #0369a1; border: 1px solid #0284c7; }
        .badge-selesai, .badge-Selesai { background: #dcfce7; color: #15803d; border: 1px solid #16a34a; }
    </style>
</head>
<body>

    <div class="dashboard-container">
        
        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>E-Clinic System</h3>
                <span>SIMRS TERINTEGRASI</span>
            </div>
            <div class="sidebar-menu">
                <a href="dashboard.php" class="active">
                    <i class="fa-solid fa-chart-pie"></i> Dashboard
                </a>
                <?php foreach ($current_menus as $menu): ?>
                    <a href="<?= $menu['link'] ?>">
                        <i class="fa-solid fa-chevron-right"></i> <?= $menu['text'] ?>
                    </a>
                <?php endforeach; ?>
                
                <a href="logout.php" class="logout-btn">
                    <i class="fa-solid fa-power-off"></i> Keluar Sistem
                </a>
            </div>
        </div>

        <!-- AREA WORKSPACE UTAMA -->
        <div class="main-content">
            
            <!-- NAVBAR ATAS -->
            <div class="navbar">
                <div>
                    <h1>Dashboard <?= ucfirst(str_replace('_', ' ', $role_user)) ?></h1>
                    <p style="margin-top: 4px; color: var(--text-muted); font-size: 0.85rem;">
                        Selamat datang kembali, <span style="color: var(--text-main); font-weight: 600;"><?= htmlspecialchars($nama_user) ?></span>!
                    </p>
                </div>
                <div class="navbar-user">
                    <div class="date-badge">
                        <i class="fa-regular fa-calendar-days"></i> <?= date('d F Y') ?>
                    </div>
                    <div class="user-profile">
                        <span style="font-size: 0.85rem;">Akses: <strong><?= ucfirst($role_user) ?></strong></span>
                        <div class="user-avatar">
                            <?= strtoupper(substr($nama_user, 0, 1)) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- GARIS PEMBATAS HITAM TEGAS -->
            <div class="section-divider"></div>

            <!-- KARTU STATISTIK -->
            <div class="stats-grid">
                <div class="stat-card card-blue">
                    <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                    <div class="stat-info">
                        <h3><?= $total_pasien ?></h3>
                        <p>Total Pasien Master</p>
                    </div>
                </div>
                
                <div class="stat-card card-green">
                    <div class="stat-icon"><i class="fa-solid fa-hospital-user"></i></div>
                    <div class="stat-info">
                        <h3><?= $pasien_hari_ini ?></h3>
                        <p>Kunjungan Hari Ini</p>
                    </div>
                </div>
                
                <div class="stat-card card-orange">
                    <div class="stat-icon"><i class="fa-solid fa-user-doctor"></i></div>
                    <div class="stat-info">
                        <h3><?= $dokter_jaga ?></h3>
                        <p>Dokter Jaga Aktif</p>
                    </div>
                </div>
                
                <div class="stat-card card-purple">
                    <div class="stat-icon"><i class="fa-solid fa-heart-pulse"></i></div>
                    <div class="stat-info">
                        <h3>4</h3>
                        <p>Poliklinik Aktif</p>
                    </div>
                </div>
            </div>

            <!-- KOTAK DATA BAWAH: WARNA FULL SOLID & KURVA GARIS TEGAS -->
            <div class="dashboard-row">
                <!-- Kotak Tren Pasien (Full Background Light Blue) -->
                <div class="chart-container">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-chart-line" style="color: var(--primary-blue);"></i> Tren Kunjungan Poliklinik</h2>
                    </div>
                    <div style="position: relative; height: 320px; width: 100%; margin-top: 15px;">
                        <canvas id="kunjunganChart"></canvas>
                    </div>
                </div>

                <!-- Kotak Live Antrean (Full Background Light Yellow) -->
                <div class="queue-container">
                    <div class="card-header">
                        <h2><i class="fa-solid fa-circle-nodes" style="color: #b45309;"></i> Live Antrean</h2>
                    </div>
                    <div class="queue-list">
                        <?php if (count($antrean_terkini) > 0): ?>
                            <?php foreach ($antrean_terkini as $ant): ?>
                                <div class="queue-item">
                                    <div class="queue-info">
                                        <h4><?= htmlspecialchars($ant['nama']) ?></h4>
                                        <p>Poli <?= htmlspecialchars($ant['nama_poli']) ?> | <span style="color: var(--primary-blue); font-weight:700;">No: <?= $ant['nomor_antrean'] ?></span></p>
                                    </div>
                                    <span class="badge-status badge-<?= htmlspecialchars($ant['status']) ?>">
                                        <?= htmlspecialchars($ant['status']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; color: #b45309; margin-top: 100px;">
                                <i class="fa-solid fa-inbox" style="font-size: 2.2rem; opacity: 0.4; margin-bottom: 12px; display:block;"></i>
                                Belum ada aktivitas antrean.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
        </div>
    </div>

    <!-- Script Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('kunjunganChart').getContext('2d');
        const kunjunganChart = new Chart(ctx, {
            type: 'line', // Mengubah menjadi Line Chart agar membentuk kurva data
            data: {
                labels: <?= $chart_labels ?? '[]' ?>,
                datasets: [{
                    label: 'Jumlah Pasien',
                    data: <?= $chart_values ?? '[]' ?>,
                    backgroundColor: 'rgba(2, 132, 199, 0.1)',
                    borderColor: '#0284c7', // Warna garis kurva tegas biru
                    borderWidth: 3, // Membuat garis kurva lebih tebal dan jelas
                    pointBackgroundColor: '#073b61',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 6, // Titik data diperbesar
                    pointHoverRadius: 8,
                    tension: 0.35 // Membuat lengkungan kurva menjadi smooth
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { 
                    y: { 
                        beginAtZero: true, 
                        ticks: { stepSize: 1, color: '#0f172a', font: { weight: 'bold' } },
                        grid: { 
                            color: 'rgba(15, 23, 42, 0.15)', // Garis kisi horizontal dibuat lebih kontras & kelihatan banget
                            lineWidth: 1
                        }
                    },
                    x: {
                        ticks: { color: '#0f172a', font: { weight: 'bold' } },
                        grid: { 
                            display: true, // Menampilkan garis kisi vertikal agar data terpetakan jelas
                            color: 'rgba(15, 23, 42, 0.10)'
                        }
                    }
                },
                plugins: { 
                    legend: { display: false }
                }
            }
        });
    </script>
</body>
</html>