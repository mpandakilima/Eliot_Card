<?php
// admin/templates.php
session_start();
require_once __DIR__ . '/../config/database.php';

$active_event_id = $_SESSION['current_event_id'] ?? 0;
$active_event_name = $_SESSION['current_event_name'] ?? 'No Event';

if ($active_event_id == 0) {
    header('Location: dashboard.php');
    exit;
}

// Vuta taarifa za templates za sherehe ya sasa
try {
    $stmt = $pdo->prepare("SELECT card_template, ukumbusho_template, shukrani_template, event_category FROM events WHERE id = ? LIMIT 1");
    $stmt->execute([$active_event_id]);
    $event = $stmt->fetch();
} catch (Exception $e) {
    $event = null;
}

// Vuta orodha ya sherehe zote kwa ajili ya Dropdown Selector ya Sidebar
$all_events = [];
try {
    $all_events = $pdo->query("SELECT id, event_name FROM events ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Templates – Kadiyetu</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; min-height: 100vh; display: flex; }

/* Sidebar Navigation */
.sidebar { width: 260px; background: #0f1e3c; color: white; padding: 24px 0; flex-shrink: 0; }
.sidebar-brand { font-size: 20px; font-weight: 700; padding: 0 24px; margin-bottom: 20px; letter-spacing: 0.5px; }
.sidebar-menu { list-style: none; }
.sidebar-menu li a { display: flex; align-items: center; padding: 12px 24px; color: rgba(255,255,255,0.7); text-decoration: none; font-size: 14px; text-transform: uppercase; font-weight: 600; transition: all 0.2s; }
.sidebar-menu li.active a, .sidebar-menu li a:hover { background: rgba(255,255,255,0.05); color: white; }

/* Sidebar Select Style */
.event-selector-box { padding: 0 24px 20px 24px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 15px; }
.event-selector-box label { color: rgba(255,255,255,0.5); font-size: 11px; font-weight: 700; text-transform: uppercase; display: block; margin-bottom: 6px; }
.event-select { width: 100%; padding: 10px; background: #1e293b; color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; font-weight: 600; font-size: 13px; cursor: pointer; outline: none; }

/* Main Content Area */
.main-content { flex-grow: 1; padding: 40px; }
.breadcrumb { font-size: 12px; color: #64748b; margin-bottom: 16px; }
.breadcrumb a { color: #64748b; text-decoration: none; }

.header-area { margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; }
.header-title h1 { font-size: 28px; color: #0f1e3c; font-weight: 700; }
.header-title p { color: #64748b; font-size: 13px; font-weight: 600; margin-top: 2px; text-transform: uppercase; }

.pdf-btn { background: #fff; color: #0f1e3c; border: 1px solid #e2e8f0; padding: 8px 16px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 6px; transition: background 0.2s; }
.pdf-btn:hover { background: #fafafa; }

.cards-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; margin-top: 20px; }
.card-box { background: white; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; position: relative; box-shadow: 0 4px 12px rgba(0,0,0,0.01); display: flex; flex-direction: column; justify-content: space-between; min-height: 180px; }

.card-top { display: flex; align-items: flex-start; gap: 16px; }
.badge-num { width: 40px; height: 40px; border-radius: 12px; background: #f1f5f9; color: #0f1e3c; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 16px; }
.badge-num.success { background: #e8f5e9; color: #2e7d32; }

.card-info h3 { font-size: 18px; color: #0f1e3c; font-weight: 700; margin-bottom: 4px; }
.status-req { background: #fee2e2; color: #dc2626; font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 4px; text-transform: uppercase; display: inline-block; }

.card-footer { border-top: 1px solid #f1f5f9; padding-top: 12px; margin-top: 16px; display: flex; justify-content: space-between; align-items: center; }
.action-link { font-size: 13px; color: #64748b; text-decoration: none; font-weight: 600; text-transform: uppercase; }
.action-link:hover { color: #0f1e3c; }

.status-text { font-size: 12px; font-weight: 600; display: flex; align-items: center; gap: 4px; }
.status-text.uploaded { color: #2e7d32; }
.status-text.pending { color: #94a3b8; }
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">KADIYETU</div>
    
    <div class="event-selector-box">
        <label>Sherehe Amilifu:</label>
        <select class="event-select" onchange="changeActiveEvent(this.value)">
            <?php foreach ($all_events as $ev): ?>
                <option value="<?= $ev['id'] ?>" <?= $ev['id'] == $active_event_id ? 'selected' : '' ?>><?= htmlspecialchars($ev['event_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <ul class="sidebar-menu">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="event_details.php">Event Details</a></li>
        <li><a href="preview.php">Preview</a></li>
        <li class="active"><a href="templates.php">Templates</a></li>
        <li><a href="upload_guests.php">Upload Guests</a></li>
        <li><a href="send.php">Send</a></li>
        <li><a href="rsvp.php">RSVP</a></li>
        <li><a href="scan.php">Scan</a></li>
        <li><a href="settings.php">Settings</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a> &gt; <span>Templates</span>
    </div>

    <div class="header-area">
        <div class="header-title">
            <h1>Templates</h1>
            <p><?= htmlspecialchars($active_event_name) ?> (<?= htmlspecialchars($event['event_category'] ?? 'HARUSI') ?>)</p>
        </div>
        <a href="pdf_to_png.php" class="pdf-btn">📄 PDF TO PNG</a>
    </div>

    <div class="cards-grid">
        <div class="card-box">
            <div class="card-top">
                <?php if(!empty($event['card_template'])): ?>
                    <div class="badge-num success">✓</div>
                <?php else: ?>
                    <div class="badge-num">1</div>
                <?php endif; ?>
                <div class="card-info">
                    <h3>Kadi</h3>
                    <?php if(empty($event['card_template'])): ?>
                        <span class="status-req">REQUIRED</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer">
                <?php if(!empty($event['card_template'])): ?>
                    <span class="status-text uploaded">✓ UPLOADED</span>
                    <a href="template_detail.php?type=card" class="action-link">VIEW →</a>
                <?php else: ?>
                    <span class="status-text pending">NOT UPLOADED</span>
                    <a href="template_detail.php?type=card" class="action-link">UPLOAD →</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-box">
            <div class="card-top">
                <?php if(!empty($event['ukumbusho_template'])): ?>
                    <div class="badge-num success">✓</div>
                <?php else: ?>
                    <div class="badge-num">2</div>
                <?php endif; ?>
                <div class="card-info">
                    <h3>Ukumbusho</h3>
                </div>
            </div>
            <div class="card-footer">
                <?php if(!empty($event['ukumbusho_template'])): ?>
                    <span class="status-text uploaded">✓ UPLOADED</span>
                    <a href="template_detail.php?type=ukumbusho" class="action-link">VIEW →</a>
                <?php else: ?>
                    <span class="status-text pending">NOT UPLOADED</span>
                    <a href="template_detail.php?type=ukumbusho" class="action-link">UPLOAD →</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-box">
            <div class="card-top">
                <?php if(!empty($event['shukrani_template'])): ?>
                    <div class="badge-num success">✓</div>
                <?php else: ?>
                    <div class="badge-num">3</div>
                <?php endif; ?>
                <div class="card-info">
                    <h3>Shukrani</h3>
                    <?php if(empty($event['shukrani_template'])): ?>
                        <span class="status-req">REQUIRED</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer">
                <?php if(!empty($event['shukrani_template'])): ?>
                    <span class="status-text uploaded">✓ UPLOADED</span>
                    <a href="template_detail.php?type=shukrani" class="action-link">VIEW →</a>
                <?php else: ?>
                    <span class="status-text pending">NOT UPLOADED</span>
                    <a href="template_detail.php?type=shukrani" class="action-link">UPLOAD →</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function changeActiveEvent(eventId) {
    let formData = new FormData();
    formData.append('event_id', eventId);

    fetch('change_event.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert("Imeshindwa kubadili sherehe: " + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}
</script>

</body>
</html>