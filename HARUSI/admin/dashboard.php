<?php
// admin/dashboard.php
session_start();
require_once __DIR__ . '/../config/database.php';

// Leta sherehe zote zilizopo kwa ajili ya kichujio cha juu (Dropdown Selector)
$all_events = [];
try {
    $stmt_all = $pdo->query("SELECT id, event_name, event_category FROM events ORDER BY id DESC");
    $all_events = $stmt_all->fetchAll();
} catch (Exception $e) {
    $all_events = [];
}

// Shikilia sherehe amilifu (Active Event)
$current_event_id = $_SESSION['current_event_id'] ?? 0;

// Kama hakuna sherehe kwenye Session lakini zipo kwenye database, chagua ya kwanza kiotomatiki
if ($current_event_id == 0 && !empty($all_events)) {
    $_SESSION['current_event_id']       = $all_events[0]['id'];
    $_SESSION['current_event_name']     = $all_events[0]['event_name'];
    $_SESSION['current_event_category'] = $all_events[0]['event_category'];
    
    $current_event_id = $all_events[0]['id'];
}

$current_event_name = $_SESSION['current_event_name'] ?? 'HAKUNA';

// Hesabu Takwimu kulingana na sherehe iliyochaguliwa
$total_guests = 0;
$total_sent   = 0;
$total_rsvp   = 0;

if ($current_event_id > 0) {
    try {
        // 1. Idadi ya wageni wote
        $st1 = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ?");
        $st1->execute([$current_event_id]);
        $total_guests = $st1->fetchColumn();

        // 2. Idadi ya SMS zilizotumwa
        $st2 = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ? AND status = 'sent'");
        $st2->execute([$current_event_id]);
        $total_sent = $st2->fetchColumn();

        // 3. Idadi ya waliofanya RSVP (Walio thibitisha kuhudhuria)
        $st3 = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ? AND rsvp_status = 'coming'");
        $st3->execute([$current_event_id]);
        $total_rsvp = $st3->fetchColumn();
    } catch(Exception $e) {}
}

// Kushughulikia kubadili sherehe kupitia AJAX/URL Request ya haraka
if (isset($_GET['switch_event_id'])) {
    $switch_id = intval($_GET['switch_event_id']);
    $stmt_sw = $pdo->prepare("SELECT id, event_name, event_category FROM events WHERE id = ? LIMIT 1");
    $stmt_sw->execute([$switch_id]);
    $sw_ev = $stmt_sw->fetch();
    
    if ($sw_ev) {
        $_SESSION['current_event_id']       = $sw_ev['id'];
        $_SESSION['current_event_name']     = $sw_ev['event_name'];
        $_SESSION['current_event_category'] = $sw_ev['event_category'];
    }
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Eliotcard</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; display: flex; min-height: 100vh; color: #1e293b; }

        /* Sidebar Styling */
        .sidebar { width: 260px; background: #0f1e3c; color: white; padding: 24px 0; flex-shrink: 0; }
        .sidebar-brand { font-size: 20px; font-weight: 700; padding: 0 24px; margin-bottom: 30px; text-transform: uppercase; color: #3b82f6; }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li a { display: flex; padding: 14px 24px; color: rgba(255,255,255,0.7); text-decoration: none; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background: rgba(255,255,255,0.06); color: white; border-left: 4px solid #3b82f6; padding-left: 20px; }

        /* Workspace Main Context */
        .main-content { flex-grow: 1; padding: 40px; background: #f8fafc; overflow-y: auto; }
        
        .dashboard-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 35px; border-bottom: 1px solid #e2e8f0; padding-bottom: 20px; flex-wrap: wrap; gap: 20px; }
        .welcome-msg h1 { font-size: 24px; color: #0f1e3c; font-weight: 700; }
        .welcome-msg p { font-size: 14px; color: #64748b; margin-top: 5px; }

        .event-selector-box { display: flex; flex-direction: column; gap: 5px; }
        .event-selector-box label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; }
        .select-event { padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 13px; color: #0f1e3c; outline: none; background: white; cursor: pointer; min-width: 200px; }

        /* Stat Grid Layout */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 25px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.01); }
        .stat-label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-value { font-size: 28px; font-weight: 700; color: #0f1e3c; margin-top: 10px; }

        .btn-delete { background: #ef4444; color: white; border: none; padding: 11px 18px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: background 0.2s; display: flex; align-items: center; gap: 6px; }
        .btn-delete:hover { background: #dc2626; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">Eliotcard</div>
    <ul class="sidebar-menu">
        <li class="active"><a href="dashboard.php">Dashboard</a></li>
        <li><a href="create_event.php">➕ Create Event</a></li> 
        <li><a href="event_details.php">Event Details</a></li>
        <li><a href="preview.php">Preview</a></li>
        <li><a href="templates.php">Templates</a></li>
        <li><a href="upload_guests.php">Upload Guests</a></li>
        <li><a href="send.php">Send</a></li>
        <li><a href="rsvp.php">RSVP</a></li>
        <li><a href="scan.php">Scan</a></li>
        <li><a href="settings.php">Settings</a></li>
    </ul>
</div>

<div class="main-content">
    
    <div class="dashboard-header">
        <div class="welcome-msg">
            <h1>Habari, Karibu Tena!</h1>
            <p>Sherehe Amilifu: <span style="color:#3b82f6; font-weight:600;"><?= htmlspecialchars($current_event_name) ?></span></p>
        </div>
        
        <div style="display: flex; align-items: flex-end; gap: 15px;">
            <div class="event-selector-box">
                <label>Badili Sherehe Amilifu:</label>
                <select class="select-event" onchange="changeActiveEvent(this.value)">
                    <?php if(empty($all_events)): ?>
                        <option value="">-- Hakuna Sherehe Bado --</option>
                    <?php else: ?>
                        <?php foreach($all_events as $ev): ?>
                            <option value="<?= $ev['id'] ?>" <?= $ev['id'] == $current_event_id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ev['event_name']) ?> (<?= htmlspecialchars($ev['event_category']) ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <?php if ($current_event_id > 0): ?>
                <form action="delete_event.php" method="POST" onsubmit="return confirm('Je, una uhakika unataka kufuta kabisa sherehe hii ya <?= htmlspecialchars($current_event_name) ?> pamoja na wageni wake wote? Kitendo hiki hakirudi nyuma na kitafuta kila kitu!');">
                    <input type="hidden" name="event_id" value="<?= $current_event_id ?>">
                    <button type="submit" class="btn-delete">🗑️ Futa Sherehe</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Wageni Waliosajiliwa</div>
            <div class="stat-value"><?= $total_guests ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Kadi Zilizotumwa (SMS)</div>
            <div class="stat-value" style="color: #3b82f6;"><?= $total_sent ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Wamethibitisha Kuhudhuria (RSVP)</div>
            <div class="stat-value" style="color: #10b981;"><?= $total_rsvp ?></div>
        </div>
    </div>

    </div>

<script>
// JavaScript ya kusikiliza mabadiliko ya Dropdown na ku-refresh ukurasa
function changeActiveEvent(eventId) {
    if(eventId) {
        window.location.href = 'dashboard.php?switch_event_id=' + eventId;
    }
}
</script>
</body>
</html>