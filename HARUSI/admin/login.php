<?php
// admin/login.php
session_start();
require_once __DIR__ . '/../config/database.php';

// Kama ameshalogin, mpeleke dashboard moja kwa moja
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: dashboard.php");
    exit;
}

$error_msg = "";

// --- AUTO-CREATE ADMIN (Kama table haina mtu kabisa) ---
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM admins");
    if ($stmt->fetchColumn() == 0) {
        $hashed_password = password_hash('admin123', PASSWORD_BCRYPT);
        $pdo->query("INSERT INTO admins (username, email, password) VALUES ('Admin', 'admin@kadiyetu.com', '$hashed_password')");
    }
} catch (Exception $e) {
    // Kama table haipo, settings.php au login itaitengeneza
}

// KUSHUGHULIKIA LOGIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = trim($_POST['username_or_email']);
    $password = $_POST['password'];

    if (!empty($username_or_email) && !empty($password)) {
        try {
            // Tafuta kwa username au email
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username_or_email, $username_or_email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                // Sahihi! Tengeneza Session zote
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                
                // Mpeleke kwenye Dashboard
                header("Location: dashboard.php");
                exit;
            } else {
                $error_msg = "Jina la mtumiaji au neno la siri si sahihi!";
            }
        } catch (Exception $e) {
            $error_msg = "Hitilafu ya mfumo: " . $e->getMessage();
        }
    } else {
        $error_msg = "Tafadhali jaza nafasi zote!";
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingia Mfomuni – Kadiyetu</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'DM Sans', sans-serif; }
        body { background: #f4f6f9; display: flex; justify-content: center; align-items: center; min-height: 100vh; color: #0f1e3c; padding: 20px; }
        
        .login-container { background: white; width: 100%; max-width: 400px; padding: 40px 30px; border-radius: 20px; box-shadow: 0 10px 25px rgba(15,30,60,0.05); border: 1px solid #e2e8f0; }
        .brand-logo { font-size: 24px; font-weight: 700; text-align: center; margin-bottom: 8px; letter-spacing: 0.5px; color: #0f1e3c; }
        .login-subtitle { font-size: 14px; color: #64748b; text-align: center; margin-bottom: 30px; }
        
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; padding: 12px; border-radius: 10px; font-size: 13px; font-weight: 500; margin-bottom: 20px; text-align: center; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { width: 100%; padding: 12px 16px; font-size: 14px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; color: #0f1e3c; transition: border-color 0.2s; }
        .form-control:focus { outline: none; border-color: #0f1e3c; }
        
        .btn-login { background: #0f1e3c; color: white; border: none; width: 100%; padding: 14px; font-size: 14px; font-weight: 700; border-radius: 10px; cursor: pointer; text-transform: uppercase; margin-top: 10px; transition: background 0.2s; }
        .btn-login:hover { background: #1e3a8a; }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="brand-logo">KADIYETU</div>
        <div class="login-subtitle">Jopo la Usimamizi wa Kadi za Kidijitali</div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert-error">❌ <?= htmlspecialchars($error_msg) ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label>Username au Barua Pepe</label>
                <input type="text" name="username_or_email" class="form-control" placeholder="admin@kadiyetu.com" required autocomplete="off">
            </div>
            
            <div class="form-group">
                <label>Neno la Siri (Password)</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn-login">Ingia Mfomuni</button>
        </form>
    </div>

</body>
</html>