<?php
// login.php

// Tunatumia __DIR__ ili kupata path ya uhakika bila error za "file not found"
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

// Kama mtumiaji ameshaingia, mpeleke dashboard
if (isLoggedIn()) { 
    header('Location: ../admin/dashboard.php'); 
    exit; 
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    
    if (login($email, $pass)) {
        // Baada ya login kufanikiwa, toka nje ya auth uende admin folder
        header('Location: ../admin/dashboard.php'); 
        exit;
    } else {
        $error = 'Invalid email or password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login – Invita</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: linear-gradient(135deg, #0f1e3c 0%, #1a2f5e 50%, #1e3a6e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            width: min(440px, 100%);
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(0,0,0,.3);
        }
        .login-header {
            background: linear-gradient(135deg, #0f1e3c, #1a2f5e);
            padding: 36px 40px 28px;
            text-align: center;
        }
        .login-logo {
            width: 56px; height: 56px;
            background: linear-gradient(135deg, #c9a84c, #e2c97e);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 16px;
        }
        .login-logo svg { width: 28px; height: 28px; color: #0f1e3c; }
        .app-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 28px;
            font-weight: 700;
            color: white;
            margin-bottom: 4px;
        }
        .app-tagline { color: rgba(255,255,255,.55); font-size: 13px; }
        .login-body { padding: 32px 40px 36px; }
        .login-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px;
            font-weight: 700;
            color: #0f1e3c;
            margin-bottom: 24px;
            text-align: center;
        }
        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: #0f1e3c; margin-bottom: 6px; }
        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            color: #1e293b;
        }
        .form-control:focus { border-color: #1a2f5e; box-shadow: 0 0 0 3px rgba(15,30,60,.08); }
        .error { background: #fee2e2; color: #dc2626; padding: 12px 14px; border-radius: 10px; font-size: 13px; margin-bottom: 18px; }
        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #0f1e3c, #1a2f5e);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: transform .2s, box-shadow .2s;
            letter-spacing: .3px;
        }
        .btn-login:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(15,30,60,.3); }
        .demo-hint { background: #f8fafc; border-radius: 10px; padding: 12px 14px; font-size: 12px; color: #64748b; margin-top: 16px; border: 1px solid #e2e8f0; text-align: center; }
        .demo-hint strong { color: #0f1e3c; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-header">
        <div class="login-logo">
            <svg viewBox="0 0 28 28" fill="none">
                <path d="M14 2L26 8V20L14 26L2 20V8L14 2Z" fill="currentColor" opacity="0.3"/>
                <path d="M14 2L26 8V20L14 26L2 20V8L14 2Z" stroke="currentColor" stroke-width="1.5"/>
                <path d="M8 12L12 16L20 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <div class="app-name">Invita</div>
        <div class="app-tagline">Invitation Management System</div>
    </div>
    <div class="login-body">
        <div class="login-title">Welcome back</div>
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required placeholder="you@example.com" autofocus value="admin@invitations.com">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required placeholder="••••••••" value="password">
            </div>
            <button type="submit" class="btn-login">Sign In →</button>
        </form>
        <div class="demo-hint">
            Demo: <strong>admin@invitations.com</strong> / <strong>password</strong>
        </div>
    </div>
</div>
</body>
</html>