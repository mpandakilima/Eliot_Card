<?php
// admin/scan.php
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
$active_event_category = 'HARUSI';
try {
    $stmt = $pdo->prepare("SELECT event_name, event_category FROM events WHERE id = ? LIMIT 1");
    $stmt->execute([$active_event_id]);
    $current_event = $stmt->fetch();
    if ($current_event) {
        $active_event_name = $current_event['event_name'];
        $active_event_category = $current_event['event_category'] ?? 'HARUSI';
    }
} catch (Exception $e) { }

// Vuta orodha ya sherehe zote kwa ajili ya Dropdown Selector ya Sidebar
$all_events = [];
try {
    $all_events = $pdo->query("SELECT id, event_name FROM events ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {}


// --- MISTARI YA KUJIANDAA KIOTOMATIKI (AUTO-FIX ATTENDANCE COLUMNS) ---
try {
    // Angalia kama has_attended na attendance_time zipo
    $pdo->query("SELECT has_attended, attendance_time FROM guests LIMIT 1");
} catch (Exception $e) {
    // Zisipokuwepo, tunaziunda hapa kiwanda
    try {
        $pdo->query("ALTER TABLE guests ADD COLUMN has_attended TINYINT(1) DEFAULT 0 AFTER rsvp_status");
        $pdo->query("ALTER TABLE guests ADD COLUMN attendance_time DATETIME NULL AFTER has_attended");
    } catch (Exception $ex) { }
}
// ---------------------------------------------------------------------


$msg = '';
$msg_type = '';

// A. KUSHUGHULIKIA UNAPO SCAN AU KUINGIZA ID KWA MKONO (VERIFY)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'scan_guest') {
    $guest_id = trim($_POST['guest_id']);
    
    // Ikiwa mtumiaji ameingiza au amescan link nzima, chujua namba ya ID tu
    if (filter_var($guest_id, FILTER_VALIDATE_URL) || strpos($guest_id, '=') !== false) {
        preg_match('/id=(\d+)/', $guest_id, $matches);
        if (!empty($matches[1])) {
            $guest_id = $matches[1];
        }
    }
    
    try {
        // Angalia kama mgeni yupo kwenye sherehe hii
        $stmt = $pdo->prepare("SELECT * FROM guests WHERE id = ? AND event_id = ?");
        $stmt->execute([$guest_id, $active_event_id]);
        $guest = $stmt->fetch();
        
        if ($guest) {
            if ($guest['has_attended'] == 1) {
                $msg = "⚠️ Onyo: " . $guest['guest_name'] . " tayari alishaingia mlangoni saa " . date('H:i', strtotime($guest['attendance_time'])) . "!";
                $msg_type = "error";
            } else {
                // Mruhusu aingie na update muda
                $update = $pdo->prepare("UPDATE guests SET has_attended = 1, attendance_time = NOW() WHERE id = ?");
                $update->execute([$guest_id]);
                $msg = "✅ Karibu! " . $guest['guest_name'] . " (" . $guest['guest_type'] . ") amethibitishwa kuingia.";
                $msg_type = "success";
            }
        } else {
            $msg = "❌ Kosa: Kadi hii haikutambuliwa au si ya sherehe hii!";
            $msg_type = "error";
        }
    } catch (Exception $e) {
        $msg = "Hitilafu: " . $e->getMessage();
        $msg_type = "error";
    }
}

// B. KUCHUKUA TAKWIMU NA ORODHA KWA AJILI YA RIPOTI
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ?");
    $stmt->execute([$active_event_id]);
    $total_guests = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ? AND has_attended = 1");
    $stmt->execute([$active_event_id]);
    $total_attended = $stmt->fetchColumn();

    $total_absent = $total_guests - $total_attended;

    $stmt = $pdo->prepare("SELECT * FROM guests WHERE event_id = ? ORDER BY has_attended DESC, attendance_time DESC, guest_name ASC");
    $stmt->execute([$active_event_id]);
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
    <title>Scan & Attendance Report | Kadiyetu Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/html5-qrcode"></script>
    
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
        
        .alert { padding: 15px 20px; border-radius: 8px; font-weight: 600; margin-bottom: 25px; font-size: 15px; text-align: center; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .event-info h2 { font-size: 24px; font-weight: 700; color: #0f1e3c; }
        
        /* Scan Layout Box */
        .scan-wrapper { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 30px; }
        .camera-box { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        #reader { width: 100%; max-width: 350px; background: #f8fafc; border-radius: 8px; overflow: hidden; border: none !important; }

        .manual-box { background: white; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; display: flex; flex-direction: column; justify-content: center; }
        .form-ctrl { width: 100%; padding: 12px; border: 2px solid #cbd5e1; border-radius: 8px; font-size: 14px; font-weight: 600; outline: none; margin-top: 10px; margin-bottom: 15px; }
        .form-ctrl:focus { border-color: #3b82f6; }
        
        .btn-verify { background: #0f1e3c; color: white; border: none; padding: 12px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; text-transform: uppercase; width: 100%; }
        .btn-verify:hover { background: #1d2d50; }

        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border: 1px solid #e2e8f0; padding: 20px; border-radius: 12px; }
        .stat-card span { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .stat-card h3 { font-size: 28px; font-weight: 700; margin-top: 5px; color: #0f1e3c; }

        .card-table { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 24px; }
        .card-title { font-size: 16px; font-weight: 700; margin-bottom: 20px; color: #0f1e3c; display: flex; justify-content: space-between; align-items: center; }
        
        .btn-print { background: #3b82f6; color: white; border: none; padding: 10px 18px; border-radius: 6px; font-size: 13px; font-weight: 700; cursor: pointer; text-transform: uppercase; }

        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; padding: 12px 16px; border-bottom: 2px solid #edf2f7; }
        .data-table td { padding: 14px 16px; font-size: 13px; color: #334155; border-bottom: 1px solid #f1f5f9; }
        
        .badge-attendance { font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; display: inline-block; }
        .attended-yes { background: #d1fae5; color: #065f46; }
        .attended-no { background: #f1f5f9; color: #64748b; }

        .print-header { display: none; text-align: center; margin-bottom: 30px; border-bottom: 3px double #000; padding-bottom: 15px; }

        /* Print Media CSS Optimization */
        @media print {
            body { background: white; color: black; }
            .sidebar, .scan-wrapper, .btn-print, .alert, .top-header, .stats-grid { display: none !important; }
            .container { padding: 0; width: 100%; }
            .card-table { border: none; padding: 0; }
            .print-header { display: block !important; }
            .data-table th { border-bottom: 2px solid #000; color: #000; }
            .data-table td { border-bottom: 1px solid #ddd; }
        }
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
            <li><a href="rsvp.php">RSVP</a></li>
            <li class="active"><a href="scan.php">Scan</a></li>
            <li><a href="settings.php">Settings</a></li>
        </ul>
    </div>

    <div class="container">
        
        <div class="print-header">
            <h1>KADIYETU - RIPOTI RASMI YA MAHUDHURIO</h1>
            <p>SHEREHE: <?= htmlspecialchars($active_event_name) ?> (<?= htmlspecialchars($active_event_category) ?>)</p>
            <p style="font-size: 12px; margin-top: 5px;">Waliofika (<?= $total_attended ?>) | Waliokosekana (<?= $total_absent ?>) | Jumla (<?= $total_guests ?>)</p>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        
        <div class="top-header">
            <div class="event-info">
                <h2>Scan QR Code & Mahudhurio</h2>
                <p style="font-size:13px; color:#64748b; margin-top:4px;">Sherehe: <strong><?= htmlspecialchars($active_event_name) ?></strong></p>
            </div>
        </div>

        <div class="scan-wrapper">
            
            <div class="camera-box">
                <div style="font-size: 11px; font-weight:700; margin-bottom:15px; color:#3b82f6; text-transform:uppercase;">📷 Njia ya 1: Soma kwa Kamera</div>
                <div id="reader"></div>
            </div>

            <div class="manual-box">
                <div style="font-size: 11px; font-weight:700; color:#475569; text-transform:uppercase;">⌨️ Njia ya 2: Weka ID kwa mkono</div>
                
                <form method="POST" action="scan.php" id="scanForm">
                    <input type="hidden" name="action" value="scan_guest">
                    <input type="text" name="guest_id" id="guest_id_input" class="form-ctrl" placeholder="Ingiza Namba ya ID ya Mgeni hapa..." autofocus required>
                    
                    <button type="submit" class="btn-verify">🔍 Thibitisha Mgeni (Verify)</button>
                </form>
            </div>

        </div>

        <div class="stats-grid">
            <div class="stat-card" style="border-left: 4px solid #3b82f6;">
                <span>Alioalikwa (Total)</span>
                <h3><?= $total_guests ?></h3>
            </div>
            <div class="stat-card" style="border-left: 4px solid #10b981;">
                <span>Waliohudhuria (Attended)</span>
                <h3><?= $total_attended ?></h3>
            </div>
            <div class="stat-card" style="border-left: 4px solid #94a3b8;">
                <span>Waliokosekana (Absent)</span>
                <h3><?= $total_absent ?></h3>
            </div>
        </div>

        <div class="card-table">
            <div class="card-title">
                Ripoti ya Wageni Waliopo Ukumbuni
                <button class="btn-print" onclick="window.print()">🖨️ Print Ripoti ya Tathmini</button>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Jina Kamili la Mgeni</th>
                        <th>Aina ya Kadi</th>
                        <th>Hali ya Mahudhurio</th>
                        <th>Muda wa Kuingia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_guests > 0): ?>
                        <?php foreach ($guests as $g): ?>
                            <tr>
                                <td style="font-weight: 700; color: #0f1e3c;"><?= htmlspecialchars($g['guest_name']) ?></td>
                                <td><strong><?= htmlspecialchars($g['guest_type']) ?></strong></td>
                                <td>
                                    <?php if ($g['has_attended'] == 1): ?>
                                        <span class="badge-rsvp rsvp-attending">INGIA (Amehudhuria)</span>
                                    <?php else: ?>
                                        <span class="badge-rsvp rsvp-pending">HAJAINGIA</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $g['attendance_time'] ? date('d-m-Y | H:i:s', strtotime($g['attendance_time'])) : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding:40px; color:#94a3b8;">Hakuna wageni kwenye sherehe hii bado.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        function onScanSuccess(decodedText, decodedResult) {
            let processedId = decodedText.trim();
            
            // Kama imesoma link nzima badala ya ID pekee, daka id=NUMBER kwa regex
            if (processedId.includes('id=')) {
                let matches = processedId.match(/id=(\d+)/);
                if (matches && matches[1]) {
                    processedId = matches[1];
                }
            }
            
            document.getElementById('guest_id_input').value = processedId;
            document.getElementById('scanForm').submit();
            html5QrcodeScanner.clear();
        }

        function onScanFailure(error) {
            // Log weza kuwekwa hapa ikihitajika kwa debugging lakini isiingie kwenye uzalishaji (production)
        }

        let html5QrcodeScanner = new Html5QrcodeScanner(
            "reader", { fps: 15, qrbox: 250 });
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);

        // AJAX TO SWITCH DYNAMICALLY BETWEEN EVENTS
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
            .catch(error => console.error('Error:', error));
        }
    </script>
</body>
</html>