<?php 
if (session_status() == PHP_SESSION_NONE) { session_start(); }
 $baseUrl = '';
 $current_dir = basename(dirname($_SERVER['PHP_SELF']));
if ($current_dir == 'auth') $baseUrl = '../';
elseif ($current_dir != 'e-clinic' && $current_dir != 'www') $baseUrl = '../../';

// Definisi Menu Sidebar berdasarkan Role
 $menus = [
    'admin_pendaftaran' => [
        ['url' => $baseUrl.'modules/pendaftaran/dashboard.php', 'label' => 'Pendaftaran Baru', 'icon' => '📝'],
        ['url' => $baseUrl.'modules/pendaftaran/data_pasien.php', 'label' => 'Data Pasien', 'icon' => '👥'],
        ['url' => $baseUrl.'modules/pendaftaran/cetak_sep.php', 'label' => 'Cetak SEP', 'icon' => '🖨️']
    ],
    'dokter' => [
        ['url' => $baseUrl.'modules/dokter/dashboard.php', 'label' => 'Antrian Pasien', 'icon' => '🩺'],
        ['url' => $baseUrl.'modules/dokter/rekam_medis.php', 'label' => 'Input Rekam Medis', 'icon' => '📋'],
        ['url' => $baseUrl.'modules/dokter/surat.php', 'label' => 'Surat Keterangan', 'icon' => '📄']
    ],
    'kasir' => [
        ['url' => $baseUrl.'modules/kasir/dashboard.php', 'label' => 'Tagihan Pasien', 'icon' => '💳'],
        ['url' => $baseUrl.'modules/kasir/kuitansi.php', 'label' => 'Cetak Kuitansi', 'icon' => '🧾']
    ],
    'farmasi' => [
        ['url' => $baseUrl.'modules/farmasi/dashboard.php', 'label' => 'Antrian Resep', 'icon' => '💊'],
        ['url' => $baseUrl.'modules/farmasi/stok_obat.php', 'label' => 'Stok Obat', 'icon' => '📦']
    ]
];
 $current_menu = $menus[$_SESSION['role']] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Clinic Pratama Ramadan</title>
    <style>
        :root {
            --primary: #2563eb; --secondary: #1e40af; --dark: #1f2937;
            --light: #f3f4f6; --white: #ffffff; --success: #10b981;
            --danger: #ef4444; --border: #e5e7eb; --sidebar-width: 250px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: var(--light); color: var(--dark); }
        
        /* Layout Utama */
        .layout { display: flex; min-height: 100vh; }
        .sidebar { width: var(--sidebar-width); background: var(--dark); color: var(--white); padding: 0; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 20px; text-align: center; border-bottom: 1px solid #374151; }
        .sidebar-header h3 { font-size: 1.1rem; color: var(--white); }
        .sidebar-header p { font-size: 0.8rem; color: #9ca3af; margin-top: 5px; }
        .sidebar-menu { list-style: none; margin-top: 20px; }
        .sidebar-menu li a { display: flex; align-items: center; gap: 10px; padding: 15px 25px; color: #d1d5db; text-decoration: none; transition: 0.3s; border-left: 4px solid transparent; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: #111827; color: var(--white); border-left-color: var(--primary); }
        
        .main-content { flex: 1; margin-left: var(--sidebar-width); padding: 0; background: var(--light); }
        .topbar { background: var(--white); padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .topbar h2 { font-size: 1.2rem; color: var(--dark); }
        .user-info { font-size: 0.9rem; color: #4b5563; }
        .btn-logout { background: var(--danger); color: var(--white); padding: 8px 15px; border-radius: 5px; text-decoration: none; font-size: 0.85rem; margin-left: 15px; }
        
        .container { padding: 0 30px 30px 30px; }
        .card { background: var(--white); border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); padding: 25px; margin-bottom: 20px; }
        .card-header { border-bottom: 2px solid var(--light); padding-bottom: 15px; margin-bottom: 20px; }
        .card-header h2 { font-size: 1.2rem; color: var(--dark); }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; color: #4b5563; }
        .form-control { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 5px; font-size: 0.95rem; }
        .form-control:focus { border-color: var(--primary); outline: none; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; font-size: 0.9rem; text-decoration: none; display: inline-block; }
        .btn-primary { background: var(--primary); color: var(--white); }
        .alert { padding: 15px; border-radius: 5px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        th { background: var(--light); color: #4b5563; font-weight: 600; }
    </style>
</head>
<body>
<div class="layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h3>🏥 E-Clinic</h3>
            <p>Pratama Ramadan</p>
        </div>
        <ul class="sidebar-menu">
            <?php foreach($current_menu as $item): ?>
                <li>
                    <a href="<?php echo $item['url']; ?>">
                        <span><?php echo $item['icon']; ?></span> <?php echo $item['label']; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <div class="topbar">
            <h2>Sistem Informasi Klinik</h2>
            <div class="user-info">
                Halo, <b><?php echo htmlspecialchars($_SESSION['nama']); ?></b> (<?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?>)
                <a href="<?php echo $baseUrl; ?>auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        <div class="container">