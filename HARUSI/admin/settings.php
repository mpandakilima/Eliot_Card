<?php
// admin/settings.php
session_start();
require_once __DIR__ . '/../config/database.php';

$admin_id = $_SESSION['admin_id'] ?? 1; 

$success_msg = "";
$error_msg = "";

// 1. KUCHUKUA TAARIFA ZA SASA ZA ADMIN
try {
    $pdo->query("SELECT id FROM admins LIMIT 1");
} catch (Exception $e) {
    try {
        $pdo->query("CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            email VARCHAR(100) NOT NULL,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $hashed_password = password_hash('admin123', PASSWORD_BCRYPT);
        $pdo->query("INSERT INTO admins (username, email, password) VALUES ('Admin', 'admin@kadiyetu.com', '$hashed_password')");
    } catch (Exception $ex) {}
}

// Kusoma data za admin
try {
    $stmt = $pdo->prepare("SELECT username, email FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();
} catch (Exception $e) {
    $error_msg = "Hitilafu ya kupata taarifa: " . $e->getMessage();
}

// 2. KUSHUGHULIKIA FOMU IKIBONYEZWA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);

        if (!empty($username) && !empty($email)) {
            try {
                $stmt = $pdo->prepare("UPDATE admins SET username = ?, email = ? WHERE id = ?");
                $stmt->execute([$username, $email, $admin_id]);
                $success_msg = "Taarifa za akaunti zimesasishwa kikamilifu!";
                $admin['username'] = $username;
                $admin['email'] = $email;
            } catch (Exception $e) {
                $error_msg = "Imeshindikana kusasisha taarifa: " . $e->getMessage();
            }
        }
    }

    if (isset($_POST['change_password'])) {
        $current_pass = $_POST['current_password'];
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];

        if (!empty($current_pass) && !empty($new_pass) && !empty($confirm_pass)) {
            if ($new_pass === $confirm_pass) {
                try {
                    $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
                    $stmt->execute([$admin_id]);
                    $saved_password = $stmt->fetchColumn();

                    if (password_verify($current_pass, $saved_password)) {
                        $new_hashed_password = password_hash($new_pass, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                        $stmt->execute([$new_hashed_password, $admin_id]);
                        $success_msg = "Neno la siri limebadilishwa kikamilifu!";
                    } else {
                        $error_msg = "Neno la siri la sasa si sahihi!";
                    }
                } catch (Exception $e) {
                    $error_msg = "Hitilafu: " . $e->getMessage();
                }
            } else {
                $error_msg = "Neno la siri jipya halifanani na la kurudia!";
            }
        }
    }
}

// 3. DATA ZA KUFATILIA MFUMO (SYSTEM MONITOR METRICS)
// A. Kukadiria ukubwa wa Database ya sasa
$db_size = "N/A";
try {
    // Inafanya kazi kama uko kwenye MySQL server ya kweli
    $stmt = $pdo->query("SELECT SUM(data_length + index_length) / 1024 / 1024 AS size FROM information_schema.TABLES WHERE table_schema = DATABASE()");
    $size_mb = $stmt->fetchColumn();
    $db_size = $size_mb ? round($size_mb, 2) . " MB" : "0.05 MB";
} catch (Exception $e) {
    $db_size = "0.05 MB (Local)";
}

// B. Kupima Kasi ya Seva (Response Time / Latency)
$start_time = microtime(true);
$pdo->query("SELECT 1");
$end_time = microtime(true);
$server_latency = round(($end_time - $start_time) * 1000, 2) . " ms";

// C. Kupata toleo la PHP na Mfumo
$php_version = PHP_VERSION;
$software_version = "v1.2.0-stable";
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings & Monitor – Kadiyetu</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; min-height: 100vh; display: flex; color: #0f1e3c; }

        .sidebar { width: 260px; background: #0f1e3c; color: white; padding: 24px 0; flex-shrink: 0; }
        .sidebar-brand { font-size: 20px; font-weight: 700; padding: 0 24px; margin-bottom: 30px; letter-spacing: 0.5px; }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 12px 24px; color: rgba(255,255,255,0.7); text-decoration: none; font-size: 14px; text-transform: uppercase; font-weight: 600; transition: all 0.2s; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background: rgba(255,255,255,0.05); color: white; border-left: 4px solid #3b82f6; }

        .main-content { flex-grow: 1; padding: 40px; background: #f8fafc; }
        .header-area { margin-bottom: 32px; }
        .header-area h1 { font-size: 28px; color: #0f1e3c; font-weight: 700; }
        .header-area p { color: #64748b; font-size: 14px; margin-top: 4px; }

        .alert { padding: 14px 20px; border-radius: 12px; font-size: 14px; font-weight: 500; margin-bottom: 24px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        /* Muundo wa safu mbili: Kushoto fomu, Kulia Monitor */
        .settings-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; max-width: 1100px; align-items: start; }
        @media (max-width: 900px) { .settings-layout { grid-template-columns: 1fr; } }

        .forms-column { display: grid; grid-template-columns: 1fr; gap: 30px; }
        .settings-card { background: white; border: 1px solid #e2e8f0; border-radius: 16px; padding: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.01); }
        .card-title { font-size: 17px; font-weight: 700; color: #0f1e3c; margin-bottom: 20px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; display: flex; align-items: center; gap: 8px; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { width: 100%; padding: 11px 16px; font-size: 14px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; color: #0f1e3c; }
        .form-control:focus { outline: none; border-color: #0f1e3c; }

        .btn-submit { background: #0f1e3c; color: white; border: none; padding: 12px 24px; font-size: 13px; font-weight: 700; border-radius: 10px; cursor: pointer; text-transform: uppercase; }
        .btn-submit:hover { background: #1e3a8a; }

        /* Muonekano wa Monitor Monitor Card */
        .monitor-card { background: #0b132b; color: white; border-radius: 16px; padding: 30px; box-shadow: 0 4px 20px rgba(11,19,43,0.1); position: sticky; top: 40px; }
        .monitor-item { display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .monitor-item:last-child { border-bottom: none; }
        .monitor-label { font-size: 13px; color: #94a3b8; font-weight: 500; }
        .monitor-value { font-size: 14px; font-weight: 700; color: #38bdf8; font-family: monospace; }
        .status-pill { background: #10b981; color: white; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; font-family: 'DM Sans', sans-serif; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">KADIYETU</div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="event_details.php">Event Details</a></li>
        <li><a href="preview.php">Preview</a></li>
        <li><a href="templates.php">Templates</a></li>
        <li><a href="upload_guests.php">Upload Guests</a></li>
        <li><a href="send.php">Send</a></li>
        <li><a href="rsvp.php">RSVP</a></li>
        <li><a href="scan.php">Scan</a></li>
        <li class="active"><a href="settings.php">Settings</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="header-area">
        <h1>Mipangilio na Ufuatiliaji</h1>
        <p>Usimamizi wa usalama wa akaunti yako pamoja na jopo la kuangalia mwenendo wa mfumo.</p>
    </div>

    <?php if (!empty($success_msg)): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <div class="settings-layout">
        
        <div class="forms-column">
            <div class="settings-card">
                <div class="card-title">👤 Wasifu wa Akaunti</div>
                <form action="settings.php" method="POST">
                    <div class="form-group">
                        <label>Jina la Mtumiaji (Username)</label>
                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($admin['username'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Barua Pepe (Email Address)</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required>
                    </div>
                    <button type="submit" name="update_profile" class="btn-submit">Hifadhi</button>
                </form>
            </div>

            <div class="settings-card">
                <div class="card-title">🔒 Usalama (Password)</div>
                <form action="settings.php" method="POST">
                    <div class="form-group">
                        <label>Neno la Siri la Sasa</label>
                        <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="form-group">
                        <label>Neno la Siri Jipya</label>
                        <input type="password" name="new_password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="form-group">
                        <label>Thibitisha Neno la Siri</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <button type="submit" name="change_password" class="btn-submit">Badilisha Password</button>
                </form>
            </div>
        </div>

        <div class="monitor-card">
            <div class="card-title" style="color: white; border-color: rgba(255,255,255,0.1);">🖥️ System Live Monitor</div>
            
            <div class="monitor-item">
                <span class="monitor-label">Hali ya Mfumo (System Status)</span>
                <span class="status-pill">Online</span>
            </div>
            
            <div class="monitor-item">
                <span class="monitor-label">Kasi ya Database (DB Latency)</span>
                <span class="monitor-value"><?= $server_latency ?></span>
            </div>

            <div class="monitor-item">
                <span class="monitor-label">Ukubwa wa Data (Database Size)</span>
                <span class="monitor-value"><?= $db_size ?></span>
            </div>

            <div class="monitor-item">
                <span class="monitor-label">Toleo la PHP (PHP Version)</span>
                <span class="monitor-value">v<?= $php_version ?></span>
            </div>

            <div class="monitor-item">
                <span class="monitor-label">Toleo la Mfumo (Software Version)</span>
                <span class="monitor-value" style="color: #a5b4fc;"><?= $software_version ?></span>
            </div>

            <div class="monitor-item">
                <span class="monitor-label">Muda wa Seva (Server Time)</span>
                <span class="monitor-value" style="color: #cbd5e1; font-family: 'DM Sans', sans-serif;"><?= date('H:i:s') ?></span>
            </div>
        </div>

    </div>
</div>

</body>
</html>