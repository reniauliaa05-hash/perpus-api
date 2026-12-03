<?php

session_start();

// Koneksi database
require_once __DIR__ . "/../confing/database.php";

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION["admin_id"])) {
    header("Location: ../admin/dashboard.php");
    exit;
}

$error = "";

// Proses login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $error = "Username dan password wajib diisi.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT id, username, password 
             FROM admins 
             WHERE username = ? 
             LIMIT 1"
        );

        $stmt->execute([$username]);

        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin["password"])) {

            // Membuat session baru
            session_regenerate_id(true);

            $_SESSION["admin_id"] = $admin["id"];
            $_SESSION["username"] = $admin["username"];

            header("Location: ../admin/dashboard.php");
            exit;

        } else {

            $error = "Username atau password salah.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#1e1b4b">

    <title>Login Admin - Perpustakaan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #4f46e5;
            --primary-dark: #1e1b4b;
            --primary-mid: #4338ca;
            --primary-light: #e0e7ff;
            --accent: #06b6d4;
            --text-dark: #0f172a;
            --text: #1e293b;
            --text-muted: #64748b;
            --text-light: #94a3b8;
            --border: #e2e8f0;
            --danger: #e11d48;
            --radius: 24px;
            --radius-sm: 11px;
            --transition: 0.25s cubic-bezier(.4,0,.2,1);
        }

        body {
            font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, -apple-system, Arial, sans-serif;

            min-height: 100vh;

            display: flex;
            justify-content: center;
            align-items: center;

            background:
                radial-gradient(
                    circle at top left,
                    rgba(79, 70, 229, 0.16),
                    transparent 40%
                ),
                radial-gradient(
                    circle at bottom right,
                    rgba(6, 182, 212, 0.14),
                    transparent 40%
                ),
                #f4f6fb;

            color: var(--text);
            -webkit-font-smoothing: antialiased;
            padding: 20px;
        }

        ::selection {
            background: var(--primary-light);
            color: var(--primary-dark);
        }

        .icon {
            width: 18px;
            height: 18px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            flex-shrink: 0;
        }

        /* Container utama */

        .login-wrapper {

            width: 900px;
            max-width: 100%;

            min-height: 540px;

            display: grid;
            grid-template-columns: 1fr 1fr;

            background: #ffffff;

            border-radius: var(--radius);

            overflow: hidden;

            box-shadow:
                0 30px 70px rgba(30, 27, 75, 0.2);

            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Bagian kiri */

        .login-info {

            position: relative;

            display: flex;
            flex-direction: column;
            justify-content: center;

            padding: 50px;

            color: white;

            background:
                linear-gradient(
                    155deg,
                    var(--primary-dark) 0%,
                    var(--primary-mid) 55%,
                    var(--accent) 130%
                );

            overflow: hidden;
        }

        /* Lingkaran dekorasi */

        .circle-1 {
            position: absolute;

            width: 220px;
            height: 220px;

            border-radius: 50%;

            background: rgba(255,255,255,0.08);

            top: -80px;
            left: -70px;
        }

        .circle-2 {
            position: absolute;

            width: 300px;
            height: 300px;

            border-radius: 50%;

            background: rgba(255,255,255,0.06);

            bottom: -140px;
            right: -100px;
        }

        .info-content {
            position: relative;
            z-index: 2;
        }

        .logo {

            width: 68px;
            height: 68px;

            border-radius: 18px;

            display: flex;
            justify-content: center;
            align-items: center;

            background: rgba(255,255,255,0.16);
            backdrop-filter: blur(10px);

            margin-bottom: 28px;

            border: 1px solid rgba(255,255,255,0.22);

            box-shadow: inset 0 1px 0 rgba(255,255,255,0.25);
        }

        .logo .icon {
            width: 32px;
            height: 32px;
        }

        .login-info h1 {

            font-size: 32px;
            font-weight: 800;

            line-height: 1.2;

            margin-bottom: 15px;

            letter-spacing: -0.4px;
        }

        .login-info p {

            font-size: 15px;

            line-height: 1.7;

            color: rgba(255,255,255,0.85);

            max-width: 340px;
        }

        .info-footer {

            display: flex;
            align-items: center;
            gap: 8px;

            margin-top: 35px;

            font-size: 13px;
            font-weight: 500;

            color: rgba(255,255,255,0.7);
        }

        .info-footer .icon {
            width: 14px;
            height: 14px;
        }

        /* Bagian kanan */

        .login-form {

            padding: 55px 50px;

            display: flex;

            flex-direction: column;

            justify-content: center;
        }

        .login-form h2 {

            color: var(--text-dark);

            font-size: 27px;
            font-weight: 800;

            margin-bottom: 8px;

            letter-spacing: -0.3px;
        }

        .login-subtitle {

            color: var(--text-muted);

            font-size: 14px;

            margin-bottom: 28px;
        }

        /* Error */

        .error-message {

            display: flex;
            align-items: center;
            gap: 9px;

            background: #fef2f2;

            border: 1px solid #fecaca;

            color: var(--danger);

            padding: 12px 15px;

            border-radius: var(--radius-sm);

            font-size: 13.5px;
            font-weight: 500;

            margin-bottom: 20px;
        }

        .error-message .icon {
            width: 18px;
            height: 18px;
            color: var(--danger);
        }

        /* Form */

        .form-group {

            margin-bottom: 20px;
        }

        .form-group label {

            display: block;

            margin-bottom: 8px;

            font-size: 13.5px;

            font-weight: 700;

            color: var(--text);
        }

        .input-wrapper {

            position: relative;
        }

        .input-icon {

            position: absolute;

            left: 14px;

            top: 50%;

            transform: translateY(-50%);

            color: var(--text-light);

            display: flex;

            transition: color var(--transition);
        }

        .input-wrapper:focus-within .input-icon {
            color: var(--primary);
        }

        .form-group input {

            width: 100%;

            height: 50px;

            padding: 0 15px 0 45px;

            border: 1.5px solid var(--border);

            border-radius: var(--radius-sm);

            outline: none;

            font-family: inherit;

            font-size: 14px;

            color: var(--text-dark);

            background: #f8fafc;

            transition: all var(--transition);
        }

        .form-group input::placeholder {
            color: var(--text-light);
        }

        .form-group input:hover {
            border-color: #cbd5e1;
        }

        .form-group input:focus {

            border-color: var(--primary);

            background: white;

            box-shadow:
                0 0 0 4px rgba(79, 70, 229, 0.12);
        }

        /* Tombol */

        .btn-login {

            width: 100%;

            height: 50px;

            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;

            border: none;

            border-radius: var(--radius-sm);

            background: linear-gradient(
                135deg,
                var(--primary),
                var(--primary-mid)
            );

            color: white;

            font-family: inherit;

            font-size: 14.5px;

            font-weight: 700;

            letter-spacing: 0.3px;

            cursor: pointer;

            transition: all var(--transition);

            box-shadow:
                0 10px 22px rgba(79, 70, 229, 0.32);
        }

        .btn-login .icon {
            width: 18px;
            height: 18px;
        }

        .btn-login:hover {

            transform: translateY(-2px);

            box-shadow:
                0 14px 28px rgba(79, 70, 229, 0.42);
        }

        .btn-login:active {

            transform: translateY(0);
        }

        .login-note {

            text-align: center;

            margin-top: 25px;

            font-size: 12px;

            color: var(--text-light);

        }

        /* Responsive */

        @media (max-width: 750px) {

            .login-wrapper {

                grid-template-columns: 1fr;

            }

            .login-info {

                display: none;

            }

            .login-form {

                padding: 40px 30px;

            }

        }

    </style>

</head>

<body>

    <div class="login-wrapper">

        <!-- BAGIAN INFORMASI -->

        <div class="login-info">

            <div class="circle-1"></div>
            <div class="circle-2"></div>

            <div class="info-content">

                <div class="logo">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                </div>

                <h1>
                    Perpustakaan
                </h1>

                <p>
                    Sistem Informasi Data Buku Perpustakaan
                    berbasis web untuk membantu pengelolaan
                    data buku secara mudah dan terorganisir.
                </p>

                <div class="info-footer">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    Admin Panel • RPL XII
                </div>

            </div>

        </div>


        <!-- BAGIAN LOGIN -->

        <div class="login-form">

            <h2>
                Login Admin
            </h2>

            <p class="login-subtitle">
                Silakan masuk untuk mengakses dashboard.
            </p>


            <?php if ($error !== ""): ?>

                <div class="error-message">
                    <svg class="icon" viewBox="0 0 24 24"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><path d="M12 9v4"></path><path d="M12 17h.01"></path></svg>
                    <?= htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>


            <form method="POST">

                <!-- Username -->

                <div class="form-group">

                    <label for="username">
                        Username
                    </label>

                    <div class="input-wrapper">

                        <span class="input-icon">
                            <svg class="icon" viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        </span>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Masukkan username"
                            autocomplete="username"
                            required
                        >

                    </div>

                </div>


                <!-- Password -->

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <div class="input-wrapper">

                        <span class="input-icon">
                            <svg class="icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        </span>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >

                    </div>

                </div>


                <!-- Tombol -->

                <button
                    type="submit"
                    class="btn-login"
                >
                    <svg class="icon" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><path d="M10 17l5-5-5-5"></path><path d="M15 12H3"></path></svg>
                    LOGIN
                </button>

            </form>


            <div class="login-note">
                © 2026 Aplikasi Data Buku Perpustakaan
            </div>

        </div>

    </div>

</body>

</html>