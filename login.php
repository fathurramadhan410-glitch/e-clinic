<?php
session_start();
if (isset($_SESSION['user_id']) && !isset($_GET['status'])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Clinic | Login Sistem Modern</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Library SweetAlert2 untuk Notifikasi Pop-up -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-dark: #1e40af;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-light: #e2e8f0;
            --bg-gradient: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

        body {
            display: flex;
            min-height: 100vh;
            background-color: #f8fafc;
        }

        /* BAGIAN KIRI (BRANDING) */
        .branding-panel {
            flex: 1;
            background: var(--bg-gradient);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
            position: relative;
            overflow: hidden;
        }

        .branding-panel h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 20px;
            line-height: 1.2;
        }

        .branding-panel p {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 500px;
            line-height: 1.6;
        }

        /* Dekorasi Lingkaran di Background */
        .circle-decor {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
        }
        .circle-1 { width: 300px; height: 300px; top: -50px; left: -50px; }
        .circle-2 { width: 200px; height: 200px; bottom: 50px; right: 50px; }
        .circle-3 { width: 150px; height: 150px; top: 40%; right: 20%; }

        /* BAGIAN KANAN (FORM LOGIN) */
        .login-panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            background: white;
        }

        .login-card {
            width: 100%;
            max-width: 400px;
            border: 2px solid #000; /* GARIS KOTAK HITAM */
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header .logo-icon {
            width: 60px;
            height: 60px;
            background: var(--bg-gradient);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
            color: white;
            font-size: 1.8rem;
        }

        .login-header h2 {
            color: var(--text-dark);
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .login-header p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        /* FORM INPUT */
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            color: var(--text-dark);
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .input-container { position: relative; width: 100%; }
        .input-container i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1.1rem;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px 14px 48px;
            font-size: 0.95rem;
            color: var(--text-dark);
            background-color: #f8fafc;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            background-color: white;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        /* OPSI INGAT SAYA & LUPA PASSWORD */
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            font-size: 0.85rem;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            color: var(--text-muted);
            cursor: pointer;
            gap: 8px;
            font-weight: 500;
        }

        .checkbox-label input {
            cursor: pointer;
            accent-color: var(--primary-blue);
            width: 16px;
            height: 16px;
        }

        .forgot-link {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 600;
        }
        .forgot-link:hover { text-decoration: underline; }

        /* TOMBOL LOGIN */
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--primary-blue);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }

        .btn-submit:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
        }

        /* RESPONSIVE MOBILE */
        @media (max-width: 768px) {
            body { flex-direction: column; }
            .branding-panel { display: none; }
            .login-panel { padding: 20px; }
        }
    </style>
</head>
<body>

    <!-- BAGIAN KIRI (BRANDING) -->
    <div class="branding-panel">
        <div class="circle-decor circle-1"></div>
        <div class="circle-decor circle-2"></div>
        <div class="circle-decor circle-3"></div>
        <h1>WELCOME<br>TO E-CLINIC - SULTAN SURIANSYAH</h1>
        <p>Sistem Informasi Manajemen Klinik Sultan Suriansyah. Kelola pendaftaran, rekam medis, farmasi, dan laporan keuangan dalam satu platform terintegrasi.</p>
    </div>

    <!-- BAGIAN KANAN (FORM LOGIN) -->
    <div class="login-panel">
        <div class="login-card">
            <div class="login-header">
                <div class="logo-icon"><i class="fa-solid fa-hospital-user"></i></div>
                <h2>Sign In</h2>
                <p>Masuk untuk mengakses sistem dashboard</p>
            </div>

            <!-- Form tetap mengarah ke actions/proses_login.php -->
            <form action="actions/proses_login.php" method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-container">
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username Anda" required autofocus>
                        <i class="fa-solid fa-user"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-container">
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                        <i class="fa-solid fa-lock"></i>
                    </div>
                </div>

                <div class="form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="#" class="forgot-link">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-submit">Sign In</button>
            </form>
        </div>
    </div>

    <script>
        // Notifikasi Pop-up Gagal Login
        <?php if (isset($_GET['error'])): ?>
        Swal.fire({
            icon: 'error',
            title: 'Login Gagal',
            text: 'Username atau Password salah!',
            showConfirmButton: false,
            timer: 2500
        });
        <?php endif; ?>

        // Notifikasi Pop-up Berhasil Login & Redirect Otomatis
        <?php if (isset($_GET['status']) && $_GET['status'] == 'success' && isset($_GET['redirect'])): ?>
        Swal.fire({
            icon: 'success',
            title: 'Login Berhasil!',
            text: 'Anda akan diarahkan ke dashboard...',
            showConfirmButton: false,
            timer: 2000
        }).then(() => {
            window.location.href = '<?= htmlspecialchars($_GET['redirect']) ?>';
        });
        <?php endif; ?>
    </script>
</body>
</html>