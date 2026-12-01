<?php
// Koneksi ke database untuk mengambil data real-time
require 'config/database.php';

// 1. Hitung Total Pasien Master
 $total_pasien = $pdo->query("SELECT COUNT(*) FROM pasien")->fetchColumn();

// 2. Hitung Kunjungan Hari Ini
 $pasien_hari_ini = $pdo->query("SELECT COUNT(*) FROM kunjungan WHERE tanggal_kunjungan = CURDATE()")->fetchColumn();

// 3. Hitung Dokter Jaga Aktif Hari Ini
 $hari_inggris = date('l');
 $hari_indo = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
 $hari_skg = $hari_indo[$hari_inggris];
 $stmt_dokter = $pdo->prepare("SELECT COUNT(DISTINCT id_dokter) FROM jadwal_dokter WHERE hari = ? AND status = 'Aktif'");
 $stmt_dokter->execute([$hari_skg]);
 $dokter_jaga = $stmt_dokter->fetchColumn();

// 4. Hitung Poliklinik Aktif
 $poli_aktif = $pdo->query("SELECT COUNT(*) FROM poliklinik")->fetchColumn();

// 5. Ambil Data Jadwal Praktik Dokter
 $stmt_jadwal = $pdo->query("
    SELECT u.nama_lengkap, p.nama_poli, j.jam_mulai, j.jam_selesai, GROUP_CONCAT(j.hari) as hari_list 
    FROM jadwal_dokter j 
    JOIN pengguna u ON j.id_dokter = u.id 
    LEFT JOIN poliklinik p ON u.id_poli = p.id 
    GROUP BY u.id, j.jam_mulai, j.jam_selesai 
    ORDER BY u.nama_lengkap
");
 $jadwal_dokter = $stmt_jadwal->fetchAll();

// 6. Ambil Data Informasi Publik Terbaru (Limit 3)
 $stmt_info = $pdo->query("SELECT i.*, u.nama_lengkap FROM informasi i JOIN pengguna u ON i.id_user = u.id ORDER BY i.id DESC LIMIT 3");
 $info_publik = $stmt_info->fetchAll();

// Fungsi Pintar untuk Memangkas/Menggabungkan Hari
 $days_map = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6, 'Minggu' => 7];
 $days_name = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

function getDayRange($hari_list_str, $days_map, $days_name) {
    $days = explode(',', $hari_list_str);
    $nums = [];
    foreach ($days as $d) {
        if (isset($days_map[trim($d)])) $nums[] = $days_map[trim($d)];
    }
    if (empty($nums)) return '-';
    sort($nums);
    $is_consecutive = true;
    for ($i = 1; $i < count($nums); $i++) {
        if ($nums[$i] != $nums[$i-1] + 1) { $is_consecutive = false; break; }
    }
    if ($is_consecutive && count($nums) > 1) {
        return $days_name[$nums[0]] . ' - ' . $days_name[max($nums)];
    } elseif (count($nums) == 1) {
        return $days_name[$nums[0]];
    } else {
        $names = array_map(function($n) use ($days_name) { return $days_name[$n]; }, $nums);
        return implode(', ', $names);
    }
}

// 7. Data Pimpinan Direksi (10 Orang - Bisa diubah teks dan fotonya di sini)
 $array_direksi = [
    ['foto' => 'assets/upload/Direktur.png', 'nama' => 'dr. H. Sultan Suriansyah, Sp.PD., M.M.', 'jabatan' => 'Direktur dan Komisaris Utama'],
    ['foto' => 'assets/upload/Wadir Bidang medis.png', 'nama' => 'dr. Hj. Siti Aminah, M.Kes.', 'jabatan' => 'Wakil Direktur Bidang Medis dan Penunjang Medis'],
    ['foto' => 'assets/upload/Wadir Bidang administrasi.png', 'nama' => 'Dr. Budi Hartono, S.E., M.M.', 'jabatan' => 'Wakil Direktur Bidang Administrasi dan Operasional'],
    ['foto' => 'assets/upload/Wadir Bidang keperawatan.png', 'nama' => 'Ns. Dewi Lestari, S.Kep., M.Kep.', 'jabatan' => 'Wakil Direktur Bidang Keperawatan dan Rawat Jalan'],
    ['foto' => 'assets/upload/Kabag farmasi.png', 'nama' => 'Apt. Joko Widodo, S.Farm., M.Si.', 'jabatan' => 'Kepala Bagian Farmasi'],
    ['foto' => 'assets/upload/Kabag keuangan.png', 'nama' => 'Citra Lestari, M.Ak.', 'jabatan' => 'Kepala Bagian Keuangan'],
    ['foto' => 'assets/upload/Kabag kepegawaian.png', 'nama' => 'Andi Wijaya, M.M', 'jabatan' => 'Kepala Bagian Kepegawaian'],
    ['foto' => 'assets/upload/Kabag IT.png', 'nama' => 'Dr. Rizki Ramadhan, M.Kom', 'jabatan' => 'Kepala Pusat Data Elektronik'],
    ['foto' => 'assets/upload/Kabag Pelayanan Keperawatan.png', 'nama' => 'Ns. Rina Marlina, S.Kep.,M.Kes.', 'jabatan' => 'Kepala Bagian Pelayanan Keperawatan dan Rawat Jalan'],
    ['foto' => 'assets/upload/Kabag Rekam medis.png', 'nama' => 'Dewi Anggraini, S.Tr.RMIK., M.Kes.', 'jabatan' => 'Kepala Instalasi Rekam Medis dan Penunjang Medis']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klinik Sultan Suriansyah | Sistem Informasi Manajemen Klinik</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --navy-bg: #073b61; --navy-dark: #062c49; --primary-blue: #0284c7; --primary-dark: #0369a1;
            --accent-blue: #38bdf8; --text-white: #ffffff; --text-muted: #cbd5e1; --text-black: #000000;
            --text-body: #334155; --bg-light: #f8fafc; --border-light: #e2e8f0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        html { scroll-behavior: smooth; }
        body { background-color: var(--bg-light); color: var(--text-body); display: flex; flex-direction: column; min-height: 100vh; }

        /* NAVBAR */
        header {
            position: fixed; top: 0; left: 0; width: 100%; padding: 20px 8%;
            display: flex; justify-content: space-between; align-items: center;
            background: var(--navy-bg); z-index: 1000; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
        }
        .logo-container { display: flex; align-items: center; gap: 12px; }
        .logo-icon {
            width: 45px; height: 45px; background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; color: white; box-shadow: 0 4px 10px rgba(2, 132, 199, 0.4);
        }
        .logo-text h2 { font-size: 1.2rem; font-weight: 700; color: var(--text-white); line-height: 1.2; }
        .logo-text p { font-size: 0.75rem; color: var(--accent-blue); text-transform: uppercase; letter-spacing: 1px; }
        nav ul { list-style: none; display: flex; gap: 30px; align-items: center; }
        nav ul li { position: relative; }
        nav ul li a {
            color: var(--text-muted); text-decoration: none; font-weight: 500; font-size: 0.95rem;
            transition: color 0.3s ease; display: flex; align-items: center; gap: 5px;
        }
        nav ul li a:hover, nav ul li a.active { color: var(--text-white); }
        
        /* DROPDOWN PROFIL */
        .dropdown-content {
            display: none; position: absolute; background: var(--navy-dark);
            min-width: 220px; box-shadow: 0px 8px 16px rgba(0,0,0,0.2); z-index: 1001;
            border-radius: 0 0 8px 8px; top: 100%; left: 0;
        }
        .dropdown:hover .dropdown-content { display: block; }
        .dropdown-content a {
            padding: 12px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--text-muted);
        }
        .dropdown-content a:last-child { border-bottom: none; }
        .dropdown-content a:hover { background: var(--primary-dark); color: #fff; }
        
        .btn-login {
            background: var(--primary-blue); color: white !important; padding: 10px 25px; border-radius: 8px; font-weight: 600;
            transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
        }
        .btn-login:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(2, 132, 199, 0.5); }

        /* HERO SECTION */
        .hero { min-height: 100vh; display: flex; align-items: center; justify-content: flex-start; padding: 0 8%; position: relative; overflow: hidden; }
        .hero-bg { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background-image: url('assets/upload/Gedung.png'); background-size: cover; background-position: center; z-index: 1; }
        .hero-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(90deg, rgba(7, 59, 97, 0.0) 0%, rgba(7, 59, 97, 0.0) 50%, rgba(7, 59, 97, 0.0) 100%); z-index: 2; }
        .hero-content { max-width: 600px; margin-top: 80px; z-index: 3; position: relative; }
        .hero-content h1 { font-size: 3.5rem; font-weight: 800; line-height: 1.2; margin-bottom: 20px; color: var(--text-white); text-shadow: 0px 2px 4px rgba(0,0,0,0.9), 0px 4px 8px rgba(0,0,0,0.7), -2px -2px 0 rgba(0,0,0,0.8), 2px -2px 0 rgba(0,0,0,0.8), -2px 2px 0 rgba(0,0,0,0.8), 2px 2px 0 rgba(0,0,0,0.8); }
        .hero-content h1 span { color: var(--accent-blue); }
        .hero-content p { font-size: 1.1rem; color: #e2e8f0; line-height: 1.6; margin-bottom: 35px; text-shadow: 0px 2px 4px rgba(0,0,0,0.9), 0px 4px 6px rgba(0,0,0,0.8), -1px -1px 0 rgba(0,0,0,0.8), 1px -1px 0 rgba(0,0,0,0.8), -1px 1px 0 rgba(0,0,0,0.8), 1px 1px 0 rgba(0,0,0,0.8); }
        .hero-buttons { display: flex; gap: 20px; }
        .btn-primary-hero { background: var(--primary-blue); color: white; padding: 15px 30px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 1rem; display: inline-flex; align-items: center; gap: 10px; transition: all 0.3s ease; box-shadow: 0 8px 20px rgba(2, 132, 199, 0.4); }
        .btn-primary-hero:hover { background: var(--primary-dark); transform: translateY(-3px); }
        .btn-secondary-hero { background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.4); color: white; padding: 15px 30px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 1rem; display: inline-flex; align-items: center; gap: 10px; transition: all 0.3s ease; backdrop-filter: blur(5px); }
        .btn-secondary-hero:hover { background: rgba(255, 255, 255, 0.2); transform: translateY(-3px); }
        .scroll-down { position: absolute; bottom: 30px; left: 50%; transform: translateX(-50%); color: var(--text-muted); font-size: 1.5rem; animation: bounce 2s infinite; z-index: 3; }
        @keyframes bounce { 0%, 20%, 50%, 80%, 100% { transform: translateY(0) translateX(-50%); } 40% { transform: translateY(-10px) translateX(-50%); } 60% { transform: translateY(-5px) translateX(-50%); } }

        /* SECTIONS UMUM */
        .stats-section, .services-section, .jadwal-section, .profil-section, .info-section, .contact-section { padding: 80px 8%; text-align: center; }
        .stats-section, .jadwal-section, .contact-section { background-color: #ffffff; }
        .services-section, .profil-section, .info-section { background-color: var(--bg-light); }
        .section-header { margin-bottom: 60px; }
        .section-header h2 { font-size: 2.5rem; font-weight: 900; color: var(--text-black); margin-bottom: 20px; text-transform: uppercase; letter-spacing: 1px; }
        .section-header p { color: var(--text-body); font-size: 1.2rem; max-width: 800px; margin: 0 auto; line-height: 1.6; font-weight: 500; }

        /* STATISTIK */
        .stats-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 40px; max-width: 1000px; margin: 0 auto; }
        .stat-card { background: #ffffff; padding: 40px 35px; border-radius: 20px; border: 1px solid var(--border-light); box-shadow: 0 10px 30px rgba(0,0,0,0.08); transition: transform 0.3s ease, box-shadow 0.3s ease; text-align: left; display: flex; flex-direction: column; position: relative; overflow: hidden; }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 6px; background: linear-gradient(90deg, var(--navy-bg), var(--primary-blue), var(--accent-blue)); }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 20px 40px rgba(2, 132, 199, 0.15); }
        .stat-header { display: flex; align-items: center; gap: 20px; margin-bottom: 25px; }
        .stat-icon { width: 70px; height: 70px; background: linear-gradient(135deg, var(--navy-bg), var(--primary-dark)); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: #fff; flex-shrink: 0; box-shadow: 0 8px 15px rgba(7, 59, 97, 0.2); }
        .stat-number { font-size: 3.5rem; font-weight: 900; color: var(--primary-blue); line-height: 1; }
        .stat-title { font-size: 1.5rem; font-weight: 800; color: var(--text-black); margin-bottom: 15px; }
        .stat-caption { color: #475569; font-size: 1.1rem; line-height: 1.7; font-weight: 400; }

        /* LAYANAN */
        .services-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px; max-width: 1200px; margin: 0 auto; }
        .service-card { background: #ffffff; padding: 40px 30px; border-radius: 16px; border: 1px solid var(--border-light); box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: transform 0.3s ease, box-shadow 0.3s ease; text-align: left; display: flex; flex-direction: column; }
        .service-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(7, 59, 97, 0.1); border-color: var(--primary-blue); }
        .service-icon { width: 65px; height: 65px; background: linear-gradient(135deg, var(--primary-blue), var(--navy-bg)); border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #fff; margin-bottom: 20px; box-shadow: 0 5px 12px rgba(7, 59, 97, 0.2); }
        .service-card h3 { font-size: 1.4rem; font-weight: 800; color: var(--text-black); margin-bottom: 12px; }
        .service-card p { color: #475569; font-size: 1rem; line-height: 1.7; }

        /* JADWAL DOKTER */
        .jadwal-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; max-width: 1200px; margin: 0 auto; }
        .dokter-card { background: #ffffff; border-radius: 16px; border: 1px solid var(--border-light); padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: all 0.3s ease; display: flex; flex-direction: column; gap: 15px; text-align: left; }
        .dokter-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(7, 59, 97, 0.1); border-color: var(--primary-blue); }
        .dokter-head { display: flex; align-items: center; gap: 15px; }
        .dokter-avatar { width: 50px; height: 50px; background: linear-gradient(135deg, var(--primary-blue), var(--navy-bg)); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.5rem; flex-shrink: 0; }
        .dokter-info h3 { font-size: 1.2rem; font-weight: 800; color: var(--text-black); margin-bottom: 4px; }
        .dokter-info p { color: var(--primary-blue); font-size: 0.9rem; font-weight: 600; }
        .dokter-jadwal { background: var(--bg-light); padding: 12px; border-radius: 10px; display: flex; flex-direction: column; gap: 8px; }
        .jadwal-row { display: flex; align-items: center; gap: 10px; font-size: 0.95rem; color: var(--text-body); }
        .jadwal-row i { color: var(--primary-dark); width: 16px; text-align: center; }
        .jadwal-row strong { color: var(--text-black); }

        /* PROFIL SECTIONS */
        .profil-content { max-width: 1000px; margin: 0 auto; text-align: left; }
        .profil-text p { font-size: 1.1rem; line-height: 1.8; color: var(--text-body); margin-bottom: 20px; }
        .vm-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .vm-card { background: #fff; padding: 30px; border-radius: 16px; border-left: 5px solid var(--primary-blue); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .vm-card h3 { font-size: 1.5rem; color: var(--navy-bg); margin-bottom: 15px; display: flex; align-items: center; gap: 10px; }
        .vm-card ul { list-style-position: inside; }
        .vm-card ul li { font-size: 1.1rem; line-height: 1.8; color: var(--text-body); }
        .struktur-img { width: 100%; max-width: 800px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); margin: 0 auto; display: block; background: #e2e8f0; height: 400px; object-fit: cover; }
        
        /* PIMPINAN DIREKSI */
        .direksi-grid-custom { display: grid; grid-template-columns: repeat(5, 1fr); gap: 25px; max-width: 1400px; margin: 0 auto; }
        .pejabat-card { background: #fff; border: none; border-radius: 16px; padding: 20px 15px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.04); transition: all 0.3s ease; height: 100%; border: 1px solid var(--border-light); }
        .pejabat-card:hover { transform: translateY(-8px); box-shadow: 0 15px 40px rgba(2, 132, 199, 0.12); border-color: var(--primary-blue); }
        .pejabat-photo { width: 100%; max-width: 180px; aspect-ratio: 2/3; object-fit: cover; border-radius: 12px; margin-bottom: 20px; border: 5px solid rgba(2, 132, 199, 0.1); box-shadow: 0 5px 15px rgba(0,0,0,0.05); display: inline-block; background-color: #e2e8f0; }
        .pejabat-card h5 { font-size: 1.1rem; font-weight: 800; color: var(--text-black); margin-bottom: 10px; line-height: 1.4; }
        .pejabat-card p { font-size: 0.85rem; color: #fff; background: var(--primary-blue); padding: 8px 12px; border-radius: 50px; display: inline-block; font-weight: 600; line-height: 1.3; }

        /* INFORMASI PUBLIK */
        .info-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px; max-width: 1200px; margin: 0 auto; }
        .info-card { background: #fff; border-radius: 16px; overflow: hidden; border: 1px solid var(--border-light); box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: all 0.3s ease; text-align: left; display: flex; flex-direction: column; }
        .info-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(7, 59, 97, 0.1); }
        .info-card img { width: 100%; height: 200px; object-fit: cover; }
        .info-body { padding: 20px; flex-grow: 1; display: flex; flex-direction: column; }
        .info-body h3 { font-size: 1.2rem; font-weight: 700; color: var(--text-black); margin-bottom: 10px; }
        .info-body p { font-size: 0.9rem; color: var(--text-body); line-height: 1.6; margin-bottom: 15px; flex-grow: 1; }
        .info-meta { border-top: 1px solid var(--border-light); padding-top: 10px; display: flex; justify-content: space-between; align-items: center; font-size: 0.85rem; }
        .info-meta small { color: var(--text-muted); }
        .btn-read-more { color: var(--primary-blue); text-decoration: none; font-weight: 600; }

        /* KONTAK KAMI */
        .contact-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 40px; max-width: 1200px; margin: 0 auto; text-align: left; }
        .contact-info-card { background: var(--bg-light); padding: 30px; border-radius: 16px; border: 1px solid var(--border-light); }
        .contact-item { display: flex; align-items: flex-start; gap: 15px; margin-bottom: 25px; }
        .contact-item:last-child { margin-bottom: 0; }
        .contact-icon { width: 45px; height: 45px; background: var(--navy-bg); color: #fff; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
        .contact-text h4 { font-size: 1.1rem; font-weight: 700; color: var(--text-black); margin-bottom: 5px; }
        .contact-text p { font-size: 0.95rem; color: var(--text-body); line-height: 1.6; }
        .map-container { border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 1px solid var(--border-light); position: relative; min-height: 400px; background: #e2e8f0; }
        .map-container iframe { width: 100%; height: 100%; min-height: 400px; border: 0; display: block; }
        .btn-maps { display: inline-flex; align-items: center; gap: 8px; margin-top: 20px; background: var(--primary-blue); color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: 0.3s; }
        .btn-maps:hover { background: var(--primary-dark); transform: translateY(-2px); }

        /* FOOTER */
        .footer { background-color: var(--navy-bg); color: var(--text-muted); padding: 60px 8% 20px; margin-top: auto; }
        .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1.5fr; gap: 50px; max-width: 1200px; margin: 0 auto; }
        .footer-col h3 { color: var(--text-white); font-size: 1.3rem; margin-bottom: 20px; font-weight: 700; position: relative; padding-bottom: 10px; }
        .footer-col h3::after { content: ''; position: absolute; bottom: 0; left: 0; width: 40px; height: 3px; background: var(--primary-blue); border-radius: 2px; }
        .footer-col p { font-size: 0.95rem; line-height: 1.7; margin-bottom: 20px; }
        .footer-links { list-style: none; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links li a { color: var(--text-muted); text-decoration: none; font-size: 0.95rem; transition: color 0.3s ease, padding-left 0.3s ease; display: inline-block; }
        .footer-links li a:hover { color: var(--accent-blue); padding-left: 5px; }
        .social-icons { display: flex; gap: 15px; margin-top: 10px; }
        .social-icons a { width: 42px; height: 42px; background: rgba(255,255,255,0.1); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.2rem; transition: all 0.3s ease; text-decoration: none; }
        .social-icons a:hover { background: var(--primary-blue); transform: translateY(-3px); box-shadow: 0 5px 15px rgba(2, 132, 199, 0.4); }
        .footer-bottom { text-align: center; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 25px; margin-top: 50px; font-size: 0.9rem; color: #94a3b8; }
        .footer-bottom strong { color: var(--accent-blue); }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .direksi-grid-custom { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 768px) {
            header { padding: 15px 5%; }
            nav ul { gap: 15px; }
            nav ul li:not(:last-child) { display: none; } 
            .hero { padding: 0 5%; }
            .hero-content h1 { font-size: 2.2rem; }
            .hero-content p { font-size: 0.95rem; }
            .hero-buttons { flex-direction: column; }
            .stats-grid { grid-template-columns: 1fr; }
            .section-header h2 { font-size: 1.8rem; }
            .section-header p { font-size: 1rem; }
            .stat-number { font-size: 2.8rem; }
            .services-grid, .jadwal-grid, .vm-grid, .info-grid, .contact-grid { grid-template-columns: 1fr; }
            .direksi-grid-custom { grid-template-columns: repeat(2, 1fr); }
            .footer-grid { grid-template-columns: 1fr; text-align: center; gap: 30px; }
            .footer-col h3::after { left: 50%; transform: translateX(-50%); }
            .social-icons { justify-content: center; }
        }
        @media (max-width: 480px) {
            .direksi-grid-custom { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR ATAS (SOLID) -->
    <header>
        <div class="logo-container">
            <div class="logo-icon"><i class="fa-solid fa-house-medical"></i></div>
            <div class="logo-text">
                <h2>Klinik Sultan Suriansyah</h2>
                <p>Pelayanan Kesehatan Primer</p>
            </div>
        </div>
        
        <nav>
            <ul>
                <li><a href="#beranda" class="active">Beranda</a></li>
                <li class="dropdown" style="padding: 10px 0;">
                    <a href="javascript:void(0)">Profil <i class="fa-solid fa-chevron-down" style="font-size: 0.7rem;"></i></a>
                    <div class="dropdown-content">
                        <a href="#sejarah">Sejarah</a>
                        <a href="#visi-misi">Visi & Misi</a>
                        <a href="#struktur">Struktur Organisasi</a>
                        <a href="#direksi">Pimpinan Direksi</a>
                    </div>
                </li>
                <li><a href="#statistik">Statistik</a></li>
                <li><a href="#layanan">Layanan</a></li>
                <li><a href="#jadwal">Jadwal Dokter</a></li>
                <li><a href="#informasi">Informasi</a></li>
                <li><a href="#kontak">Kontak</a></li>
                <li><a href="login.php" class="btn-login">Masuk Sistem</a></li>
            </ul>
        </nav>
    </header>

    <!-- BAGIAN BERANDA -->
    <section class="hero" id="beranda">
        <div class="hero-bg"></div>
        <div class="hero-overlay"></div>
        
        <div class="hero-content">
            <h1>Selamat Datang di <span>Klinik Sultan Suriansyah</span></h1>
            <p>
                Memberikan pelayanan kesehatan primer yang terpadu, profesional, dan terintegrasi dengan sistem digital. 
                Kesehatan Anda adalah prioritas utama kami.
            </p>
            <div class="hero-buttons">
                <a href="login.php" class="btn-primary-hero">
                    <i class="fa-solid fa-right-to-bracket"></i> Masuk ke E-Clinic
                </a>
                <a href="#statistik" class="btn-secondary-hero">
                    <i class="fa-solid fa-chart-line"></i> Lihat Statistik
                </a>
            </div>
        </div>

        <a href="#sejarah" class="scroll-down">
            <i class="fa-solid fa-chevron-down"></i>
        </a>
    </section>

    <!-- BAGIAN PROFIL: SEJARAH -->
    <section class="profil-section" id="sejarah">
        <div class="section-header">
            <h2>Sejarah Klinik</h2>
            <p>Rintisan perjalanan Klinik Sultan Suriansyah dalam mengabdi untuk kesehatan masyarakat.</p>
        </div>
        <div class="profil-content profil-text">
            <p>
                Klinik Sultan Suriansyah didirikan pada tahun 2015 dengan awal mula sebagai sebuah balai pengobatan sederhana yang melayani warga sekitar. Berawal dari kepedulian terhadap minimnya akses layanan kesehatan dasar di kawasan pinggiran kota, pendiri klinik, dr. H. Sultan Suriansyah, bertekad membangun fasilitas kesehatan yang terjangkau namun berkualitas.
            </p>
            <p>
                Seiring berjalannya waktu dan kepercayaan masyarakat yang terus meningkat, pada tahun 2018, balai pengobatan ini resmi berkembang menjadi <strong>Klinik Pratama</strong>. Klinik Sultan Suriansyah terus berinovasi dengan menghadirkan layanan poliklinik spesialis, penunjang medis, hingga integrasi sistem digital (E-Clinic) pada tahun 2023 untuk memastikan akurasi rekam medis dan kecepatan pelayanan.
            </p>
        </div>
    </section>

    <!-- BAGIAN PROFIL: VISI MISI -->
    <section class="stats-section" id="visi-misi">
        <div class="section-header">
            <h2>Visi & Misi</h2>
            <p>Komitmen kami dalam memberikan pelayanan kesehatan yang unggul dan bermutu.</p>
        </div>
        <div class="profil-content vm-grid">
            <div class="vm-card">
                <h3><i class="fa-solid fa-eye"></i> Visi</h3>
                <p>Menjadi pusat layanan kesehatan primer terpadu yang unggul, profesional, dan terdepan dalam penerapan teknologi digital di wilayah Indonesia pada tahun 2030.</p>
            </div>
            <div class="vm-card">
                <h3><i class="fa-solid fa-bullseye"></i> Misi</h3>
                <ul>
                    <li>Memberikan pelayanan medis yang holistik dan bermutu.</li>
                    <li>Mengedepankan keselamatan dan kepuasan pasien.</li>
                    <li>Memanfaatkan teknologi informasi untuk efisiensi layanan.</li>
                    <li>Meningkatkan kompetensi SDM medis dan non-medis secara berkelanjutan.</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- BAGIAN PROFIL: STRUKTUR ORGANISASI -->
    <section class="profil-section" id="struktur">
        <div class="section-header">
            <h2>Struktur Organisasi</h2>
            <p>Susunan kepengurusan dan manajemen Klinik Sultan Suriansyah.</p>
        </div>
        <div class="profil-content">
            <!-- Ganti src dengan link/gambar struktur organisasi Anda -->
            <img src="assets/upload/Sturuktur Organisasi.png" alt="Struktur Organisasi" class="struktur-img">
        </div>
    </section>

    <!-- BAGIAN PROFIL: PIMPINAN DIREKSI -->
    <section class="stats-section" id="direksi">
        <div class="section-header">
            <h2>Pimpinan & Direksi</h2>
            <p>Dewan direksi yang memimpin visi dan operasional Klinik Sultan Suriansyah.</p>
        </div>
        <div class="direksi-grid-custom">
            <?php foreach($array_direksi as $d): ?>
            <div class="pejabat-card">
                <img src="<?= $d['foto'] ?>" alt="Foto <?= htmlspecialchars($d['nama']) ?>" class="pejabat-photo">
                <h5><?= htmlspecialchars($d['nama']) ?></h5>
                <p><?= htmlspecialchars($d['jabatan']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- BAGIAN STATISTIK REAL-TIME (2x2) -->
    <section class="stats-section" id="statistik">
        <div class="section-header">
            <h2>Demografi & Statistik Klinik</h2>
            <p>Visualisasi data real-time yang diambil langsung dari Sistem Informasi Manajemen (SIM) Klinik Sultan Suriansyah. Data ini diperbarui secara otomatis untuk memastikan transparansi dan akurasi pelayanan.</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                    <div class="stat-number"><?= number_format($total_pasien, 0, ',', '.') ?></div>
                </div>
                <div class="stat-title">Total Pasien Master</div>
                <div class="stat-caption">
                    Mencakup seluruh individu yang telah terdaftar dan memiliki Nomor Rekam Medis (RM) elektronik di sistem kami, memastikan riwayat kesehatan Anda terdokumentasi dengan aman, terstruktur, dan dapat diakses kapan pun dibutuhkan.
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fa-solid fa-hospital-user"></i></div>
                    <div class="stat-number"><?= $pasien_hari_ini ?></div>
                </div>
                <div class="stat-title">Kunjungan Pasien Hari Ini</div>
                <div class="stat-caption">
                    Representasi real-time dari total pasien yang melakukan check-in dan menerima pelayanan medis rawat jalan di seluruh poliklinik kami pada tanggal hari ini, mencerminkan aktivitas operasional klinik secara langsung.
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fa-solid fa-user-doctor"></i></div>
                    <div class="stat-number"><?= $dokter_jaga ?></div>
                </div>
                <div class="stat-title">Dokter Jaga Aktif</div>
                <div class="stat-caption">
                    Jumlah tenaga medis profesional, baik dokter umum maupun spesialis, yang sedang bertugas dan siap memberikan konsultasi serta penanganan medis prima sesuai dengan jadwal praktik yang berlaku.
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon"><i class="fa-solid fa-heart-pulse"></i></div>
                    <div class="stat-number"><?= $poli_aktif ?></div>
                </div>
                <div class="stat-title">Poliklinik Beroperasi</div>
                <div class="stat-caption">
                    Mencerminkan jumlah unit pelayanan spesialistik yang beroperasi sepenuhnya, mencakup Poli Umum, Gigi, Anak, dan Penyakit Dalam, yang dirancang untuk memenuhi kebutuhan kesehatan komprehensif masyarakat.
                </div>
            </div>
        </div>
    </section>

    <!-- BAGIAN LAYANAN KLINIK (3x2) -->
    <section class="services-section" id="layanan">
        <div class="section-header">
            <h2>Layanan Unggulan Kami</h2>
            <p>Kami berkomitmen menyediakan layanan kesehatan terpadu yang komprehensif. Dengan didukung tenaga medis bersertifikasi dan teknologi terkini, kami memastikan setiap pasien mendapatkan penanganan terbaik sesuai standar medis.</p>
        </div>

        <div class="services-grid">
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-stethoscope"></i></div>
                <h3>Poli Umum</h3>
                <p>Layanan pemeriksaan, diagnosa, dan penanganan awal untuk berbagai keluhan medis ringan hingga menengah. Dilengkapi layanan cek kesehatan rutin dan vaksinasi oleh dokter umum berpengalaman.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-tooth"></i></div>
                <h3>Poli Gigi</h3>
                <p>Perawatan kesehatan gigi dan mulut secara menyeluruh, meliputi pemeriksaan, penambalan, pencabutan, hingga perawatan saraf gigi. Ditangani langsung oleh dokter gigi spesialis dengan peralatan steril.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-baby"></i></div>
                <h3>Poli Anak</h3>
                <p>Fokus pada tumbuh kembang serta kesehatan bayi dan anak. Meliputi imunisasi lengkap, pemantauan nutrisi, hingga penanganan penyakit infeksi anak dengan ruang tunggu yang nyaman dan ramah anak.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-notes-medical"></i></div>
                <h3>Poli Penyakit Dalam</h3>
                <p>Penanganan medis lanjutan untuk penyakit kronis dan kompleks pada dewasa, seperti hipertensi, diabetes mellitus, hingga gangguan saluran pencernaan oleh dokter spesialis penyakit dalam.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-flask-vial"></i></div>
                <h3>Laboratorium Penunjang</h3>
                <p>Fasilitas penunjang diagnosa medis berupa pemeriksaan darah, urine, feses, dan tes kesehatan lainnya. Didukung teknisi medis bersertifikat dengan hasil pemeriksaan yang akurat, cepat, dan tepercaya.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-prescription-bottle-medical"></i></div>
                <h3>Farmasi & Apotek</h3>
                <p>Penyediaan obat resep dan obat bebas yang lengkap. Dilengkapi dengan layanan konsultasi penggunaan obat (rasional obat) dan dispensing yang aman oleh apoteker berlisensi untuk memastikan terapi pasien optimal.</p>
            </div>
        </div>
    </section>

    <!-- BAGIAN JADWAL DOKTER (KARTU PINTAR) -->
    <section class="jadwal-section" id="jadwal">
        <div class="section-header">
            <h2>Jadwal Praktik Dokter</h2>
            <p>Jadwal praktik dokter yang terupdate secara real-time. Pastikan Anda memilih waktu yang tepat untuk berkonsultasi dengan dokter spesialis maupun umum di Klinik Sultan Suriansyah.</p>
        </div>

        <div class="jadwal-grid">
            <?php if (count($jadwal_dokter) > 0): ?>
                <?php foreach ($jadwal_dokter as $jd): 
                    $rentang_hari = getDayRange($jd['hari_list'], $days_map, $days_name);
                ?>
                <div class="dokter-card">
                    <div class="dokter-head">
                        <div class="dokter-avatar"><i class="fa-solid fa-user-doctor"></i></div>
                        <div class="dokter-info">
                            <h3><?= htmlspecialchars($jd['nama_lengkap']) ?></h3>
                            <p><i class="fa-solid fa-hospital"></i> <?= htmlspecialchars($jd['nama_poli'] ?? 'Umum') ?></p>
                        </div>
                    </div>
                    <div class="dokter-jadwal">
                        <div class="jadwal-row">
                            <i class="fa-regular fa-calendar-days"></i> 
                            <span>Hari: <strong><?= $rentang_hari ?></strong></span>
                        </div>
                        <div class="jadwal-row">
                            <i class="fa-regular fa-clock"></i> 
                            <span>Jam: <strong><?= date('H:i', strtotime($jd['jam_mulai'])) ?> - <?= date('H:i', strtotime($jd['jam_selesai'])) ?> WITA</strong></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #64748b;">
                    <i class="fa-solid fa-circle-info" style="font-size: 2rem; margin-bottom: 15px; display: block;"></i>
                    Belum ada jadwal praktik yang diinput oleh Admin.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- BAGIAN INFORMASI PUBLIK -->
    <section class="info-section" id="informasi">
        <div class="section-header">
            <h2>Informasi & Berita Klinik</h2>
            <p>Update informasi terkini, pengumuman, dan artikel kesehatan dari Klinik Sultan Suriansyah.</p>
        </div>

        <div class="info-grid">
            <?php if (count($info_publik) > 0): ?>
                <?php foreach ($info_publik as $ip): ?>
                <div class="info-card">
                    <?php if($ip['gambar']): ?>
                    <img src="assets/uploads/<?= htmlspecialchars($ip['gambar']) ?>" alt="Foto Informasi">
                    <?php else: ?>
                    <div style="width: 100%; height: 200px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #94a3b8;">
                        <i class="fa-solid fa-image fa-3x"></i>
                    </div>
                    <?php endif; ?>
                    <div class="info-body">
                        <h3><?= htmlspecialchars($ip['judul']) ?></h3>
                        <p><?= substr(htmlspecialchars($ip['isi']), 0, 100) ?>...</p>
                        <div class="info-meta">
                            <small>Oleh: <strong><?= htmlspecialchars($ip['nama_lengkap']) ?></strong></small>
                            <a href="detail_informasi.php?id=<?= $ip['id'] ?>" class="btn-read-more">Baca Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #64748b;">
                    <i class="fa-solid fa-circle-info" style="font-size: 2rem; margin-bottom: 15px; display: block;"></i>
                    Belum ada informasi yang diposting.
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- BAGIAN KONTAK & LOKASI -->
    <section class="contact-section" id="kontak">
        <div class="section-header">
            <h2>Kontak & Lokasi Kami</h2>
            <p>Jika Anda memiliki pertanyaan atau ingin berkunjung, silakan hubungi kami melalui informasi di bawah ini. Kami siap melayani Anda.</p>
        </div>
        <div class="contact-grid">
            <div class="contact-info-card">
                <div class="contact-item">
                    <div class="contact-icon"><i class="fa-solid fa-location-dot"></i></div>
                    <div class="contact-text">
                        <h4>Alamat Klinik</h4>
                        <p>Jl. Tembus Mantuil Basirih Hulu, RT 17, Nomor 53, Kelurahan Basirih Selatan, Banjarmasin, Kalimantan Selatan</p>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon"><i class="fa-solid fa-phone"></i></div>
                    <div class="contact-text">
                        <h4>Telepon & WhatsApp</h4>
                        <p>+62 812 3456 7890<br>+62 811 2345 6789</p>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="contact-text">
                        <h4>Email</h4>
                        <p>info@sultansuriansahclinic.com<br>admin@sultansuriansahclinic.com</p>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-icon"><i class="fa-solid fa-clock"></i></div>
                    <div class="contact-text">
                        <h4>Jam Operasional</h4>
                        <p>Senin - Jumat: 08.00 - 21.00 WITA<br>Sabtu - Minggu: 08.00 - 17.00 WITA</p>
                    </div>
                </div>
                <a href="https://www.google.com/maps/search/?api=1&query=Jl.+Tembus+Mantuil+Basirih+Hulu,+RT+17,+Nomor+53,+Banjarmasin" target="_blank" class="btn-maps">
                    <i class="fa-solid fa-diamond-turn-right"></i> Buka di Google Maps
                </a>
            </div>
            <div class="map-container">
                <iframe 
                    src="https://www.google.com/maps?q=Jl.%20Tembus%20Mantuil%20Basirih%20Hulu,%20RT%2017,%20Nomor%2053,%20Banjarmasin&output=embed" 
                    allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer" id="footer">
        <div class="footer-grid">
            <div class="footer-col">
                <h3>E-Clinic Sultan Suriansyah</h3>
                <p>
                    Sistem Informasi Manajemen Klinik Pratama yang mengintegrasikan layanan pendaftaran, rekam medis elektronik (SOAP), farmasi, hingga laporan keuangan dan klaim BPJS/Asuransi dalam satu platform digital yang aman dan tepercaya.
                </p>
            </div>
            
            <div class="footer-col">
                <h3>Tautan Cepat</h3>
                <ul class="footer-links">
                    <li><a href="#beranda">Beranda</a></li>
                    <li><a href="#sejarah">Profil Klinik</a></li>
                    <li><a href="#statistik">Statistik Klinik</a></li>
                    <li><a href="#layanan">Layanan Kami</a></li>
                    <li><a href="#jadwal">Jadwal Dokter</a></li>
                    <li><a href="#kontak">Kontak Kami</a></li>
                    <li><a href="login.php">Masuk Sistem</a></li>
                </ul>
            </div>
            
            <div class="footer-col">
                <h3>Ikuti Kami</h3>
                <p>Hubungi kami melalui media sosial untuk informasi lebih lanjut atau bantuan layanan.</p>
                <div class="social-icons">
                    <a href="#" title="Instagram"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" title="Facebook"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <strong>Klinik Sultan Suriansyah</strong>. All Rights Reserved. | Developed by <strong>Developer Copyright</strong></p>
        </div>
    </footer>

</body>
</html>