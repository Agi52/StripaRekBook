<?php
require_once 'includes/config.php';

// Redirect jika sudah login
if (isAdminLoggedIn()) redirect('admin/dashboard.php');
if (isSiswaLoggedIn()) redirect('siswa/dashboard.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $db = getDB();
    $login_success = false;

    // Cek di tabel admin dulu
    $stmt = $db->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_nama'] = $admin['nama'];
        $login_success = true;
        $db->close();
        redirect('admin/dashboard.php');
    }

    // Jika bukan admin, cek di tabel siswa
    if (!$login_success) {
        $stmt2 = $db->prepare("SELECT * FROM siswa WHERE username = ?");
        $stmt2->bind_param("s", $username);
        $stmt2->execute();
        $siswa = $stmt2->get_result()->fetch_assoc();

        if ($siswa && password_verify($password, $siswa['password'])) {
            $_SESSION['siswa_id'] = $siswa['id'];
            $_SESSION['siswa_nama'] = $siswa['nama'];
            $_SESSION['siswa_nis'] = $siswa['nis'];
            $_SESSION['siswa_kelas'] = $siswa['kelas'];
            $login_success = true;
            $db->close();
            redirect('siswa/dashboard.php');
        }
    }

    if (!$login_success) {
        $error = 'Username atau password salah. Silakan coba lagi.';
    }

    $db->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Rekomendasi Buku - SMPN 3 Pagedongan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0057B8;
            --primary-dark: #003d82;
            --primary-light: #1976d2;
            --accent: #FFD700;
            --accent2: #00BCD4;
            --white: #ffffff;
            --light-bg: #f0f6ff;
            --card-shadow: 0 8px 32px rgba(0,87,184,0.13);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            background: radial-gradient(circle at top, rgba(255,255,255,0.08), transparent 38%),
                        linear-gradient(135deg, #0057B8 0%, #003d82 40%, #001f4d 100%);
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: radial-gradient(circle at 20% 15%, rgba(255,215,0,0.12), transparent 18%),
                        radial-gradient(circle at 80% 80%, rgba(0,188,212,0.12), transparent 18%),
                        repeating-linear-gradient(90deg, transparent 0, transparent 40px, rgba(255,255,255,0.05) 40px, rgba(255,255,255,0.05) 42px),
                        repeating-linear-gradient(0deg, transparent 0, transparent 50px, rgba(255,255,255,0.04) 50px, rgba(255,255,255,0.04) 52px);
            pointer-events: none;
            opacity: 0.9;
        }
        /* Floating books decoration */
        .floating-book {
            position: fixed;
            width: 80px;
            height: 100px;
            color: rgba(255,255,255,0.95);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            border: 1px solid rgba(255,255,255,0.18);
            background: rgba(255,255,255,0.08);
            box-shadow: 0 20px 50px rgba(0,0,0,0.12);
            opacity: 0.18;
            font-size: 2.5rem;
            animation: floatBook 8s ease-in-out infinite;
            pointer-events: none;
        }
        .floating-book::before {
            content: '';
            position: absolute;
            top: 18px;
            left: 14px;
            right: 14px;
            bottom: 18px;
            border-left: 2px solid rgba(255,255,255,0.25);
            border-radius: 12px;
            transform: rotate(-3deg);
        }
        .floating-book:nth-child(1) { top: 8%; left: 4%; animation-delay: 0s; transform-origin: center; }
        .floating-book:nth-child(2) { top: 72%; left: 6%; animation-delay: 1.8s; width: 64px; height: 84px; font-size: 2rem; }
        .floating-book:nth-child(3) { top: 22%; right: 6%; animation-delay: 3.4s; width: 72px; height: 92px; font-size: 2.2rem; }
        .floating-book:nth-child(4) { top: 76%; right: 4%; animation-delay: 5.2s; width: 88px; height: 108px; font-size: 2.8rem; }
        @keyframes floatBook {
            0%, 100% { transform: translateY(0) rotate(-6deg); }
            25% { transform: translateY(-16px) rotate(3deg); }
            50% { transform: translateY(-30px) rotate(-3deg); }
            75% { transform: translateY(-18px) rotate(6deg); }
        }

        .login-container {
            width: 100%;
            max-width: 900px;
            position: relative;
            z-index: 10;
        }
        .login-card {
            background: rgba(255,255,255,0.97);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(0,0,0,0.3);
            display: flex;
            min-height: 560px;
        }
        .login-left {
            background: linear-gradient(160deg, #0057B8, #003d82);
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            flex: 0 0 42%;
            position: relative;
            overflow: hidden;
        }
        .login-left::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.05);
            border-radius: 50%;
            top: -100px;
            right: -100px;
        }
        .login-left::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255,215,0,0.1);
            border-radius: 50%;
            bottom: -60px;
            left: -60px;
        }
        .school-logo {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8rem;
            margin-bottom: 20px;
            box-shadow: 0 8px 24px rgba(255,215,0,0.3);
            position: relative;
            z-index: 1;
            overflow: hidden;
        }
        .school-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .login-left h2 {
            color: white;
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
            line-height: 1.3;
        }
        .login-left p {
            color: rgba(255,255,255,0.75);
            font-size: 0.82rem;
            margin-bottom: 28px;
            position: relative;
            z-index: 1;
        }
        .app-tagline {
            background: rgba(255,215,0,0.15);
            border: 1px solid rgba(255,215,0,0.3);
            border-radius: 12px;
            padding: 14px 18px;
            position: relative;
            z-index: 1;
        }
        .app-tagline i { color: #FFD700; font-size: 1.5rem; display: block; margin-bottom: 6px; }
        .app-tagline span { color: rgba(255,255,255,0.9); font-size: 0.78rem; line-height: 1.5; }

        .login-right {
            flex: 1;
            padding: 50px 45px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .login-right h3 {
            color: var(--primary-dark);
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .login-right .subtitle {
            color: #888;
            font-size: 0.85rem;
            margin-bottom: 24px;
        }
        /* Role info bar */
        .role-info-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f4f8ff;
            border: 1.5px solid #d8e8ff;
            border-radius: 12px;
            padding: 10px 16px;
            margin-bottom: 22px;
        }
        .role-info-item {
            display: flex;
            align-items: center;
            gap: 7px;
            flex: 1;
            justify-content: center;
            font-size: 0.82rem;
            font-weight: 600;
            color: #0057B8;
        }
        .role-info-item i { font-size: 1rem; }
        .role-info-divider {
            font-size: 0.72rem;
            color: #bbb;
            font-weight: 500;
            flex-shrink: 0;
        }

        .form-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #555;
            margin-bottom: 6px;
        }
        .form-control {
            border: 2px solid #e0e8f5;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.88rem;
            transition: all 0.25s;
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0,87,184,0.1);
        }
        .input-group-text {
            border: 2px solid #e0e8f5;
            border-right: none;
            background: #f8faff;
            color: var(--primary);
        }
        .input-group .form-control { border-left: none; }
        .input-group:focus-within .input-group-text {
            border-color: var(--primary);
        }
        .btn-login {
            background: linear-gradient(135deg, var(--primary-light), var(--primary-dark));
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-size: 0.92rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(0,87,184,0.3);
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,87,184,0.4);
        }
        .alert-error {
            background: #fff0f0;
            border: 1px solid #ffc9c9;
            border-radius: 10px;
            padding: 10px 14px;
            color: #c0392b;
            font-size: 0.83rem;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .footer-note {
            text-align: center;
            margin-top: 20px;
            font-size: 0.75rem;
            color: #aaa;
        }
        @media (max-width: 700px) {
            .login-card { flex-direction: column; }
            .login-left { flex: none; padding: 30px 24px; }
            .login-right { padding: 30px 24px; }
        }
    </style>
</head>
<body>
    <i class="bi bi-book floating-book"></i>
    <i class="bi bi-journal-bookmark floating-book"></i>
    <i class="bi bi-bookmark-star floating-book"></i>
    <i class="bi bi-book-half floating-book"></i>

    <div class="login-container">
        <div class="login-card">
            <!-- Left Panel -->
            <div class="login-left">
                <div class="school-logo">
                    <img src="assets/logostripa.jpeg" alt="Logo SMPN 3 Pagedongan">
                </div>
                <h2>SMPN 3 Pagedongan</h2>
                <p>Kabupaten Banjarnegara, Jawa Tengah</p>
                <div class="app-tagline">
                    <i class="bi bi-stars"></i>
                    <span>Sistem Rekomendasi Buku berbasis <strong>Naive Bayes</strong> — Temukan genre bacaan terbaik untukmu!</span>
                </div>
            </div>

            <!-- Right Panel -->
            <div class="login-right">
                <h3>Selamat Datang</h3>
                <p class="subtitle">Masukkan username dan password Anda untuk masuk</p>

                

                <?php if ($error): ?>
                <div class="alert-error">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?= $error ?>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="username" class="form-control"
                                   placeholder="Masukkan Username"
                                   value="<?= isset($_POST['username']) ? sanitize($_POST['username']) : '' ?>"
                                   required autofocus>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" id="passwordInput" class="form-control"
                                   placeholder="Masukkan password" required>
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePass()">
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-login w-100 text-white">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Sistem
                    </button>
                </form>

                <div class="footer-note mt-3">
                    <i class="bi bi-info-circle me-1"></i>
                    Sistem mendeteksi peran Anda secara otomatis.
                    Belum punya akun? Hubungi Administrator.
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePass() {
            const inp = document.getElementById('passwordInput');
            const icon = document.getElementById('eyeIcon');
            if (inp.type === 'password') {
                inp.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                inp.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>
</body>
</html>
