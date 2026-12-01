<?php
require 'config/database.php';

 $id = $_GET['id'] ?? 0;
 $stmt = $pdo->prepare("SELECT i.*, u.nama_lengkap FROM informasi i JOIN pengguna u ON i.id_user = u.id WHERE i.id = ?");
 $stmt->execute([$id]);
 $info = $stmt->fetch();

if (!$info) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($info['judul']) ?> | Klinik Sultan Suriansyah</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #334155; margin: 0; padding: 0; }
        header { background: #073b61; padding: 20px 8%; display: flex; justify-content: space-between; align-items: center; }
        .logo-container { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .logo-icon { width: 45px; height: 45px; background: linear-gradient(135deg, #0284c7, #38bdf8); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: white; }
        .logo-text h2 { font-size: 1.2rem; font-weight: 700; color: #fff; margin:0; } .logo-text p { font-size: 0.75rem; color: #38bdf8; margin:0; }
        .article-container { max-width: 800px; margin: 40px auto; background: #fff; padding: 40px; border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .article-container h1 { font-size: 2.2rem; font-weight: 800; color: #000; margin-bottom: 15px; line-height: 1.3; }
        .meta { color: #64748b; font-size: 0.9rem; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; }
        .article-img { width: 100%; max-height: 400px; object-fit: cover; border-radius: 12px; margin-bottom: 25px; }
        .article-content { font-size: 1.1rem; line-height: 1.8; color: #334155; }
        .btn-back { display: inline-block; margin-top: 30px; color: #0284c7; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <header>
        <a href="index.php" class="logo-container">
            <div class="logo-icon"><i class="fa-solid fa-house-medical"></i></div>
            <div class="logo-text">
                <h2>Klinik Sultan Suriansyah</h2>
                <p>Pelayanan Kesehatan Primer</p>
            </div>
        </a>
        <a href="login.php" style="background: #0284c7; color: white; padding: 10px 25px; border-radius: 8px; text-decoration: none; font-weight: 600;">Masuk Sistem</a>
    </header>

    <div class="article-container">
        <h1><?= htmlspecialchars($info['judul']) ?></h1>
        <div class="meta">
            <span><i class="fa-solid fa-user"></i> Diposting oleh: <strong><?= htmlspecialchars($info['nama_lengkap']) ?></strong></span>
            <span><i class="fa-regular fa-calendar"></i> <?= date('d F Y', strtotime($info['created_at'])) ?></span>
        </div>
        
        <?php if($info['gambar']): ?>
        <img src="assets/uploads/<?= htmlspecialchars($info['gambar']) ?>" alt="Gambar" class="article-img">
        <?php endif; ?>

        <div class="article-content">
            <?= nl2br(htmlspecialchars($info['isi'])) ?>
        </div>

        <a href="index.php#informasi" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda</a>
    </div>
</body>
</html>