<?php
// admin/event_details.php
session_start();
require_once __DIR__ . '/../config/database.php';

$active_event_id = $_SESSION['current_event_id'] ?? 0;

if ($active_event_id == 0) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$event = null;

try {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
    $stmt->execute([$active_event_id]);
    $event = $stmt->fetch();
    
    if (!$event) {
        $error = "Sherehe haijapatikana. Tafadhali isajili kwanza.";
    }
} catch (Exception $e) {
    $error = "Hitilafu: " . $e->getMessage();
}

// Vuta orodha ya sherehe zote kwa ajili ya Dropdown Selector ya Sidebar
$all_events = [];
try {
    $all_events = $pdo->query("SELECT id, event_name FROM events ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {}

// Mtengenezo wa link sahihi ya Google Maps kulingana na data za database
$map_link = "#";
if (!empty($event['coordinates'])) {
    // Tunatoa namba za Lat na Long kwa usahihi zaidi hapa
    preg_match_all('/[-+]?[0-9]*\.?[0-9]+/', $event['coordinates'], $matches);
    if (count($matches[0]) >= 2) {
        $latitude = $matches[0][0];
        $longitude = $matches[0][1];
        // URL Sahihi na Standard ya Google Maps
        $map_link = "https://www.google.com/maps?q={$latitude},{$longitude}";
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Event Details – Kadiyetu</title>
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
.header-area { margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center; }
.header-title h1 { font-size: 26px; color: #0f1e3c; font-weight: 700; text-transform: uppercase; }
.header-title p { color: #64748b; font-size: 14px; margin-top: 4px; }

.details-wrapper { background: white; border-radius: 16px; padding: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
.section-block { margin-bottom: 28px; padding-bottom: 20px; border-bottom: 1px solid #f1f5f9; }
.section-block:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }

.section-num-title { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
.num-badge { background: #0f1e3c; color: white; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 600; }
.section-title { font-size: 15px; color: #1e293b; font-weight: 600; }

.grid-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; }
.field-box { background: #fafafa; padding: 12px 16px; border-radius: 8px; border: 1px solid #f1f5f9; }
.field-label { font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
.field-value { font-size: 14px; color: #0f1e3c; font-weight: 600; margin-top: 4px; }

.link-map { color: #0f1e3c; text-decoration: none; border-bottom: 1px dashed #0f1e3c; display: inline-block; font-weight: 700; }
.link-map:hover { color: #3b82f6; border-color: #3b82f6; }

.btn-edit { background: #0f1e3c; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; transition: background 0.2s; }
.btn-edit:hover { background: #1e293b; }
.alert-danger { background: #fee2e2; color: #dc2626; padding: 15px; border-radius: 8px; font-size: 14px; margin-bottom: 20px; }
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
        <li class="active"><a href="event_details.php">Event Details</a></li>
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
    <?php if($error): ?> <div class="alert-danger"><?= $error ?></div> <?php exit; endif; ?>

    <div class="header-area">
        <div class="header-title">
            <h1><?php echo htmlspecialchars($event['event_name']); ?></h1>
            <p><?php echo htmlspecialchars($event['event_category'] ?? 'HARUSI'); ?></p>
        </div>
        <a href="create_event.php?id=<?= $active_event_id ?>" class="btn-edit">🖊 Edit Event</a>
    </div>

    <div class="details-wrapper">
        <div class="section-block">
            <div class="section-num-title">
                <span class="num-badge">01</span>
                <span class="section-title">Event Information</span>
            </div>
            <div class="grid-fields">
                <div class="field-box">
                    <div class="field-label">Sender ID</div>
                    <div class="field-value"><span style="background:#e2e8f0; padding:2px 6px; border-radius:4px; font-size:12px;"><?php echo htmlspecialchars($event['sender_id'] ?? 'HARUSI'); ?></span></div>
                </div>
                <div class="field-box">
                    <div class="field-label">Event Name</div>
                    <div class="field-value"><?php echo htmlspecialchars($event['event_name']); ?></div>
                </div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-num-title">
                <span class="num-badge">02</span>
                <span class="section-title">Event Timing</span>
            </div>
            <div class="grid-fields">
                <div class="field-box">
                    <div class="field-label">Event Date</div>
                    <div class="field-value">📅 <?php echo date('d/m/Y', strtotime($event['event_date'])); ?></div>
                </div>
                <div class="field-box">
                    <div class="field-label">Start Time</div>
                    <div class="field-value">🕒 <?php echo $event['event_time'] ? date('h:i A', strtotime($event['event_time'])) : 'Haijawekwa'; ?></div>
                </div>
                <div class="field-box">
                    <div class="field-label">Time Period</div>
                    <div class="field-value"><?php echo htmlspecialchars($event['time_period'] ?? 'JIONI'); ?></div>
                </div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-num-title">
                <span class="num-badge">03</span>
                <span class="section-title">Religious Site</span>
            </div>
            <div class="grid-fields">
                <div class="field-box">
                    <div class="field-label">Religious Site</div>
                    <div class="field-value">⛪ <?php echo htmlspecialchars($event['religious_site'] ?: 'Haijawekwa'); ?></div>
                </div>
                <div class="field-box">
                    <div class="field-label">Service Time</div>
                    <div class="field-value">🕒 <?php echo htmlspecialchars($event['service_time'] ?: 'Haijawekwa'); ?></div>
                </div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-num-title">
                <span class="num-badge">04</span>
                <span class="section-title">Event Location</span>
            </div>
            <div class="grid-fields">
                <div class="field-box">
                    <div class="field-label">Event Hall Name</div>
                    <div class="field-value">📍 <?php echo htmlspecialchars($event['venue']); ?></div>
                </div>
                <div class="field-box">
                    <div class="field-label">Coordinates</div>
                    <div class="field-value">
                        <?php if(!empty($event['coordinates'])): ?>
                            <a href="<?= $map_link ?>" target="_blank" class="link-map">
                                🗺️ <?php echo htmlspecialchars($event['coordinates']); ?> (Fungua Ramani)
                            </a>
                        <?php else: ?>
                            <span style="color:#94a3b8; font-style:italic; font-weight:400;">Coordinates not provided</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-num-title">
                <span class="num-badge">05</span>
                <span class="section-title">Host & Details</span>
            </div>
            <div class="grid-fields">
                <div class="field-box">
                    <div class="field-label">Host Name</div>
                    <div class="field-value">👤 <?php echo htmlspecialchars($event['host_name'] ?: 'Haijawekwa'); ?></div>
                </div>
                <div class="field-box">
                    <div class="field-label">Dress Code</div>
                    <div class="field-value">👗 <?php echo htmlspecialchars($event['dress_code'] ?: 'Haijawekwa'); ?></div>
                </div>
            </div>
        </div>

        <div class="section-block">
            <div class="section-num-title">
                <span class="num-badge">06</span>
                <span class="section-title">RSVP Contacts</span>
            </div>
            <div class="grid-fields">
                <div class="field-box">
                    <div class="field-label">RSVP 1</div>
                    <div class="field-value">📞 <?php echo htmlspecialchars($event['rsvp_1'] ?: 'Haina'); ?></div>
                </div>
                <div class="field-box">
                    <div class="field-label">RSVP 2</div>
                    <div class="field-value">📞 <?php echo htmlspecialchars($event['rsvp_2'] ?: 'Haina'); ?></div>
                </div>
                <div class="field-box">
                    <div class="field-label">RSVP 3</div>
                    <div class="field-value" style="<?php echo empty($event['rsvp_3']) ? 'color:#94a3b8; font-weight:400;' : ''; ?>">
                        📞 <?php echo htmlspecialchars($event['rsvp_3'] ?: 'None'); ?>
                    </div>
                </div>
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