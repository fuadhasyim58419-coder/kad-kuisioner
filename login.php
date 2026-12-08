<?php
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

$secret_key       = trim((string)(getenv('ADMIN_SECRET') ?: 'pt_kad_stevedoring_secret_2026'));
$default_username = trim((string)(getenv('ADMIN_USER') ?: 'admin'));
$default_password = trim((string)(getenv('ADMIN_PASS') ?: 'kad12345'));

$expected_cookie = hash_hmac('sha256', 'kad_admin_authorized_' . $default_username, $secret_key);
$error = "";

// Cek autentikasi murni via Signed Auth Cookie (100% konsisten lintas Lambda Vercel tanpa session_start!)
$is_logged = isset($_COOKIE['kad_admin_auth']) && hash_equals($expected_cookie, (string)$_COOKIE['kad_admin_auth']);

if ($is_logged) {
    header("Location: dashboard.php", true, 302);
    if (ob_get_level() > 0) {
        @ob_end_clean();
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    if ($username === $default_username && $password === $default_password) {
        // Kirim HANYA SATU Set-Cookie header agar tidak bentrok di serverless runtime Vercel
        setcookie('kad_admin_auth', $expected_cookie, [
            'expires'  => time() + (86400 * 7), // 7 hari
            'path'     => '/',
            'secure'   => $is_https,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        header("Location: dashboard.php", true, 302);
        if (ob_get_level() > 0) {
            @ob_end_clean();
        }
        exit;
    } else {
        $error = "Username atau password yang Anda masukkan salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - PT Kaltim Adhiguna Dermaga</title>
    <link rel="icon" type="image/jpeg" href="assets/img/logo_kad.jpg">
    <link rel="apple-touch-icon" href="assets/img/logo_kad.jpg">
    <style>
        :root {
            --primary-navy: #0a2540;
            --primary-blue: #005b96;
            --secondary-blue: #0088cc;
            --light-blue: #eef6fb;
            --border-color: #d1e3f0;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --white: #ffffff;
            --gold: #f59e0b;
            --red: #ef4444;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, rgba(0, 45, 98, 0.92) 0%, rgba(0, 80, 140, 0.85) 55%, rgba(0, 140, 200, 0.76) 100%),
                        url('assets/img/dermaga_kad.jpg') center/cover no-repeat fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background-color: var(--white);
            max-width: 420px;
            width: 100%;
            border-radius: 14px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary-navy), var(--primary-blue));
            color: var(--white);
            padding: 28px 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            border-bottom: 4px solid var(--gold);
        }

        .login-logo {
            display: block;
            height: 54px;
            width: auto;
            background: #ffffff;
            padding: 5px 10px;
            border-radius: 10px;
            margin: 0 auto 12px;
            object-fit: contain;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
        }

        .company-badge {
            display: inline-block;
            background-color: rgba(255, 255, 255, 0.15);
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .login-header h2 {
            font-size: 1.35rem;
            font-weight: 700;
        }

        .login-header p {
            font-size: 0.84rem;
            opacity: 0.88;
            margin-top: 4px;
        }

        form {
            padding: 28px 24px;
        }

        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: var(--red);
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 0.86rem;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid var(--border-color);
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0, 91, 150, 0.15);
        }

        .btn-submit {
            display: block;
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary-navy), var(--primary-blue));
            color: var(--white);
            font-size: 1rem;
            font-weight: 700;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 24px;
        }

        .btn-submit:hover {
            opacity: 0.95;
            transform: translateY(-1px);
        }

        .login-footer {
            text-align: center;
            padding: 14px 20px;
            background-color: #f8fafc;
            border-top: 1px solid var(--border-color);
            font-size: 0.82rem;
            color: var(--text-muted);
        }

        .login-footer a {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 480px) {
            body {
                padding: 14px;
            }
            .login-header {
                padding: 22px 18px;
            }
            .login-header h2 {
                font-size: 1.2rem;
            }
            form {
                padding: 22px 18px;
            }
            .form-control {
                font-size: 16px;
            }
            .btn-submit {
                min-height: 48px;
            }
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            <img src="assets/img/logo_kad.jpg" alt="Logo PT KAD" class="login-logo">
            <div class="company-badge">PT Kaltim Adhiguna Dermaga</div>
            <h2>Portal Admin Dashboard</h2>
            <p>Khusus Tim Manajemen & Evaluasi Kepuasan Pelanggan</p>
        </div>

        <form action="login.php" method="POST">
            <?php if (!empty($error)): ?>
                <div class="alert-error">
                    <span>&#9888;</span> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan username" autocomplete="username" autocapitalize="none" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div style="position: relative;">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" autocomplete="current-password" style="padding-right: 44px;" required>
                    <button type="button" onclick="const p=document.getElementById('password'); const s=p.type==='password'; p.type=s?'text':'password'; this.textContent=s?'🙈':'👁️';" title="Lihat / Sembunyikan Password" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 1.05rem; padding: 4px;">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-submit">Masuk ke Dashboard &rarr;</button>
        </form>

        <div class="login-footer">
            <a href="index.html">&larr; Kembali ke Formulir Kuesioner</a>
        </div>
    </div>

</body>
</html>
