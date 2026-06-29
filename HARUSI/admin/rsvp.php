<?php
// admin/rsvp.php
session_start();
require_once __DIR__ . '/../config/database.php';

// Kuchukua taarifa za sasa za Event kutoka kwenye Session
$active_event_id = $_SESSION['current_event_id'] ?? 0; 

if ($active_event_id == 0) {
    header('Location: dashboard.php');
    exit;
}

// Vuta taarifa za Sherehe Amilifu moja kwa moja kutoka DB
$active_event_name = 'No Event';
try {
    $stmt = $pdo->prepare("SELECT event_name FROM events WHERE id = ? LIMIT 1");
    $stmt->execute([$active_event_id]);
    $current_event = $stmt->fetch();
    if ($current_event) {
        $active_event_name = $current_event['event_name'];
    }
} catch (Exception $e) { }

// Vuta orodha ya sherehe zote kwa ajili ya Dropdown Selector ya Sidebar
$all_events = [];
try {
    $all_events = $pdo->query("SELECT id, event_name FROM events ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {}

// --- MISTARI YA KUJIANDAA KIOTOMATIKI (AUTO-FIX COLUMN) ---
try {
    // Angalia kama rsvp_status ipo
    $pdo->query("SELECT rsvp_status FROM guests LIMIT 1");
} catch (Exception $e) {
    // Column haipo! Hapa tunaiongeza kiwanda moja kwa moja
    try {
        $pdo->query("ALTER TABLE guests ADD COLUMN rsvp_status VARCHAR(20) DEFAULT 'PENDING' AFTER is_sent");
    } catch (Exception $ex) {
        // Ikitokea kosa lingine lolote lililojificha
    }
}
// ---------------------------------------------------------

// A. KUCHUKUA TAKWIMU ZA RSVP KWA AJILI YA KADI
try {
    // 1. Jumla ya wageni wote wa sherehe hii
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ?");
    $stmt->execute([$active_event_id]);
    $total_guests = $stmt->fetchColumn();

    // 2. Waliothibitisha kuja (Attending)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ? AND rsvp_status = 'ATTENDING'");
    $stmt->execute([$active_event_id]);
    $total_attending = $stmt->fetchColumn();

    // 3. Waliokataa kuja (Declined)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ? AND rsvp_status = 'DECLINED'");
    $stmt->execute([$active_event_id]);
    $total_declined = $stmt->fetchColumn();

    // 4. Ambao hawajajibu bado (Pending)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ? AND (rsvp_status = 'PENDING' OR rsvp_status IS NULL)");
    $stmt->execute([$active_event_id]);
    $total_pending = $stmt->fetchColumn();

    // B. KUCHUJA DATA (FILTER) KULINGANA NA UTANGAZAJI WA MTUMIAJI
    $filter = $_GET['status'] ?? 'ALL';
    
    if ($filter === 'ATTENDING') {
        $stmt = $pdo->prepare("SELECT * FROM guests WHERE event_id = ? AND rsvp_status = 'ATTENDING' ORDER BY guest_name ASC");
        $stmt->execute([$active_event_id]);
    } elseif ($filter === 'DECLINED') {
        $stmt = $pdo->prepare("SELECT * FROM guests WHERE event_id = ? AND rsvp_status = 'DECLINED' ORDER BY guest_name ASC");
        $stmt->execute([$active_event_id]);
    } elseif ($filter === 'PENDING') {
        $stmt = $pdo->prepare("SELECT * FROM guests WHERE event_id = ? AND (rsvp_status = 'PENDING' OR rsvp_status IS NULL) ORDER BY guest_name ASC");
        $stmt->execute([$active_event_id]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM guests WHERE event_id = ? ORDER BY CASE WHEN rsvp_status='PENDING' THEN 3 WHEN rsvp_status='DECLINED' THEN 2 ELSE 1 END, guest_name ASC");
        $stmt->execute([$active_event_id]);
    }
    $guests = $stmt->fetchAll();

} catch (Exception $e) {
    die("Hitilafu ya kupata data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RSVP Management | Kadiyetu Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #f4f6f9; display: flex; color: #0f1e3c; min-height: 100vh; font-family: 'DM Sans', sans-serif; }
        
        /* Sidebar Styles */
        .sidebar { width: 260px; background: #0f1e3c; color: white; padding: 24px 0; flex-shrink: 0; }
        .sidebar-brand { font-size: 20px; font-weight: 700; padding: 0 24px; margin-bottom: 20px; letter-spacing: 0.5px; }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li a { display: flex; align-items: center; padding: 12px 24px; color: rgba(255,255,255,0.7); text-decoration: none; font-size: 14px; text-transform: uppercase; font-weight: 600; transition: all 0.2s; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background: rgba(255,255,255,0.05); color: white; }

        /* Dynamic Event Selector Inside Sidebar */
        .event-selector-box { padding: 0 24px 20px 24px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 15px; }
        .event-selector-box label { color: rgba(255,255,255,0.5); font-size: 11px; font-weight: 700; text-transform: uppercase; display: block; margin-bottom: 6px; }
        .event-select { width: 100%; padding: 10px; background: #1e293b; color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; font-weight: 600; font-size: 13px; cursor: pointer; outline: none; }

        /* Container Content */
        .container { flex-grow: 1; padding: 40px; background: #f8fafc; }
        
        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .event-info h2 { font-size: 24px; font-weight: 700; color: #0f1e3c; }

        /* RSVP Statistics Grid */
        .rsvp-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .rsvp-card { background: white; border: 1px solid #e2e8f0; padding: 20px; border-radius: 12px; text-decoration: none; color: inherit; transition: 0.2s; cursor: pointer; display: block; }
        .rsvp-card:hover { transform: translateY(-3px); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .rsvp-card span { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; display: block; }
        .rsvp-card h3 { font-size: 28px; font-weight: 700; margin-top: 8px; }
        
        .rsvp-card.active-filter { border-color: #3b82f6; background: #eff6ff; box-shadow: inset 0 0 0 1px #3b82f6; }

        /* Tables and Badges */
        .card-table { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 24px; }
        .card-title { font-size: 16px; font-weight: 700; margin-bottom: 20px; color: #0f1e3c; }
        
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; padding: 12px 16px; border-bottom: 2px solid #edf2f7; }
        .data-table td { padding: 14px 16px; font-size: 13px; color: #334155; border-bottom: 1px solid #f1f5f9; }
        
        .badge-rsvp { font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; display: inline-block; }
        .rsvp-attending { background: #d1fae5; color: #065f46; }
        .rsvp-declined { background: #fee2e2; color: #991b1b; }
        .rsvp-pending { background: #f1f5f9; color: #475569; }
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
            <li><a href="templates.php">Templates</a></li>
            <li><a href="upload_guests.php">Upload Guests</a></li>
            <li><a href="send.php">Send</a></li>
            <li class="active"><a href="rsvp.php">RSVP</a></li>
            <li><a href="scan.php">Scan</a></li>
            <li><a href="settings.php">Settings</a></li>
        </ul>
    </div>

    <div class="container">
        
        <div class="top-header">
            <div class="event-info">
                <h2>Usimamizi wa RSVP</h2>
                <p style="font-size:13px; color:#64748b; margin-top:4px;">Thibitisho la Mahudhurio: <strong><?= htmlspecialchars($active_event_name) ?></strong></p>
            </div>
        </div>

        <div class="rsvp-grid">
            <a href="rsvp.php?status=ALL" class="rsvp-card <?= $filter === 'ALL' ? 'active-filter' : '' ?>" style="border-left: 4px solid #3b82f6;">
                <span>Wageni Wote (Total)</span>
                <h3 style="color: #3b82f6;"><?= $total_guests ?></h3>
            </a>

            <a href="rsvp.php?status=ATTENDING" class="rsvp-card <?= $filter === 'ATTENDING' ? 'active-filter' : '' ?>" style="border-left: 4px solid #10b981;">
                <span>Wanaokuja (Attending)</span>
                <h3 style="color: #10b981;"><?= $total_attending ?></h3>
            </a>

            <a href="rsvp.php?status=DECLINED" class="rsvp-card <?= $filter === 'DECLINED' ? 'active-filter' : '' ?>" style="border-left: 4px solid #ef4444;">
                <span>Wasiokuja (Declined)</span>
                <h3 style="color: #ef4444;"><?= $total_declined ?></h3>
            </a>

            <a href="rsvp.php?status=PENDING" class="rsvp-card <?= $filter === 'PENDING' ? 'active-filter' : '' ?>" style="border-left: 4px solid #64748b;">
                <span>Hawajajibu (Pending)</span>
                <h3 style="color: #64748b;"><?= $total_pending ?></h3>
            </a>
        </div>

        <div class="card-table">
            <div class="card-title">Orodha ya Wageni Kulingana na RSVP: (<?= htmlspecialchars($filter) ?>)</div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Jina la Mgeni</th>
                        <th>Namba ya Simu</th>
                        <th>Aina ya Kadi</th>
                        <th>Majibu ya RSVP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($guests) > 0): ?>
                        <?php foreach ($guests as $g): ?>
                            <tr>
                                <td style="font-weight: 700; color: #0f1e3c;"><?= htmlspecialchars($g['guest_name']) ?></td>
                                <td><?= htmlspecialchars($g['phone_number']) ?></td> 
                                <td><strong><?= htmlspecialchars($g['guest_type']) ?></strong></td>
                                <td>
                                    <?php if ($g['rsvp_status'] === 'ATTENDING'): ?>
                                        <span class="badge-rsvp rsvp-attending">👍 Nitahudhuria</span>
                                    <?php elseif ($g['rsvp_status'] === 'DECLINED'): ?>
                                        <span class="badge-rsvp rsvp-declined">👎 Sitahudhuria</span>
                                    <?php else: ?>
                                        <span class="badge-rsvp rsvp-pending">⏳ Bado Hajajibu</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding:40px; color:#94a3b8;">Hakuna mgeni aliyepatikana kwenye kundi hili.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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
                window.location.href = 'rsvp.php?status=ALL'; // Rudisha mwanzo baada ya kubadili event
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