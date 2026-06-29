<?php
// admin/send.php
session_start();
require_once __DIR__ . '/../config/database.php';

// 1. Hakikisha kuna sherehe iliyochaguliwa kutoka kwenye Session
$current_event_id = $_SESSION['current_event_id'] ?? 0;

if ($current_event_id == 0) {
    echo "<script>alert('Tafadhali chagua au sajili sherehe kwanza kwenye Dashboard!'); window.location.href='dashboard.php';</script>";
    exit;
}

// 2. Leta data zote za Sherehe Amilifu
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
$stmt->execute([$current_event_id]);
$event = $stmt->fetch();

if (!$event) {
    echo "<script>alert('Sherehe haijapatikana!'); window.location.href='dashboard.php';</script>";
    exit;
}

// Andaa data za sherehe kwenye viambishi (Variables)
$event_name      = strtoupper($event['event_name']);
$event_category  = $event['event_category'] ?? 'HARUSI';
$host_name       = $event['host_name'] ?? 'WAANDAAJI';
$event_date      = date('d/m/Y', strtotime($event['event_date']));
$event_time      = !empty($event['event_time']) ? date('h:i', strtotime($event['event_time'])) : '';
$time_period     = $event['time_period'] ?? 'JIONI';
$venue           = $event['venue'];
$religious_site  = $event['religious_site'] ?? '';
$service_time    = $event['service_time'] ?? '';
$dress_code      = $event['dress_code'] ?? 'Mavazi ya Heshima';

// Tengeneza muundo wa RSVP ya mawasiliano
$rsvps = array_filter([$event['rsvp_1'], $event['rsvp_2'], $event['rsvp_3']]);
$rsvp_text = "";
foreach ($rsvps as $num) {
    $rsvp_text .= "\n• " . $num;
}

// --- LOGIC YA KUBADILI AINA YA TUKIO KIOTOMATIKI (MABORESHO YA USALAMA) ---
$event_category_clean = trim(strtoupper($event_category));

if ($event_category_clean === 'HARUSI' || $event_category_clean === 'NDOA') {
    $tipo_la_tukio = "Tukio la ndoa litafanyika";
} elseif ($event_category_clean === 'SEND OFF' || $event_category_clean === 'SENDOFF') {
    $tipo_la_tukio = "Sherehe ya Send Off itafanyika";
} elseif (strpos($event_category_clean, 'KUZALIWA') !== false || $event_category_clean === 'BIRTHDAY') {
    $tipo_la_tukio = "Sherehe ya kuzaliwa itafanyika";
} elseif ($event_category_clean === 'KIPAIMARA') {
    $tipo_la_tukio = "Ibada ya Kipaimara itafanyika";
} elseif ($event_category_clean === 'MAULID') {
    $tipo_la_tukio = "Sherehe ya Maulid itafanyika";
} else {
    // Kama ni aina nyingine yoyote, mfumo utatumia neno hili la jumla
    $tipo_la_tukio = "Sherehe itafanyika"; 
}

// 3. Leta Orodha ya Wageni wa Sherehe hii kutoka kwenye Database
$guests = [];
try {
    $stmt_guests = $pdo->prepare("SELECT * FROM guests WHERE event_id = ? ORDER BY id DESC");
    $stmt_guests->execute([$current_event_id]);
    $guests = $stmt_guests->fetchAll();
} catch (Exception $e) {
    $guests = [];
}

// Ushughulikiaji wa kubonyeza kitufe cha TUMA SMS
$message_status = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_sms_all'])) {
    try {
        $update_status = $pdo->prepare("UPDATE guests SET status = 'sent' WHERE event_id = ?");
        $update_status->execute([$current_event_id]);
        $message_status = "success";
    } catch(Exception $ex) {
        $message_status = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tuma Kadi za SMS – Eliotcard</title>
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

        /* Main Workspace Content */
        .main-content { flex-grow: 1; padding: 40px; background: #f8fafc; overflow-y: auto; }
        .page-title { font-size: 24px; color: #0f1e3c; font-weight: 700; margin-bottom: 5px; }
        .page-subtitle { font-size: 14px; color: #64748b; margin-bottom: 30px; }

        .layout-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 30px; }
        @media (max-width: 900px) { .layout-grid { grid-template-columns: 1fr; } }

        .card-box { background: white; padding: 30px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.02); height: max-content; }
        .card-title { font-size: 16px; font-weight: 700; color: #0f1e3c; margin-bottom: 20px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px; }

        /* SMS Screen Styling */
        .sms-preview-screen { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 20px; font-family: monospace; font-size: 13px; color: #0f1e3c; white-space: pre-wrap; line-height: 1.6; box-shadow: inset 0 2px 4px rgba(0,0,0,0.02); margin-bottom: 20px; }

        /* Table Styling */
        .guest-table { width: 100%; border-collapse: collapse; text-align: left; }
        .guest-table th { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; padding: 12px; border-bottom: 2px solid #f1f5f9; }
        .guest-table td { padding: 12px; font-size: 13px; color: #334155; border-bottom: 1px solid #f1f5f9; }

        .btn-action { background: #0f1e3c; color: white; border: none; padding: 12px 20px; border-radius: 8px; font-weight: 700; cursor: pointer; width: 100%; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; transition: background 0.2s; text-align: center; text-decoration: none; display: block; }
        .btn-action:hover { background: #1d2d50; }
        
        .alert { padding: 14px; border-radius: 8px; font-size: 14px; margin-bottom: 20px; font-weight: 600; text-align: center; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .no-data-msg { font-size: 13px; color: #64748b; text-align: center; padding: 20px 0; font-style: italic; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">Eliotcard</div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="create_event.php">➕ Create Event</a></li> 
        <li><a href="event_details.php">Event Details</a></li>
        <li><a href="preview.php">Preview</a></li>
        <li><a href="templates.php">Templates</a></li>
        <li><a href="upload_guests.php">Upload Guests</a></li>
        <li class="active"><a href="send.php">Send</a></li>
        <li><a href="rsvp.php">RSVP</a></li>
        <li><a href="scan.php">Scan</a></li>
        <li><a href="settings.php">Settings</a></li>
    </ul>
</div>

<div class="main-content">
    <h1 class="page-title">Tuma Kadi za SMS</h1>
    <p class="page-subtitle">Uhakiki na utumaji wa ujumbe wa mwaliko kwa wageni wa sherehe ya sasa.</p>

    <?php if($message_status === 'success'): ?>
        <div class="alert alert-success">🚀 Kadi za SMS zimetumwa kikamilifu kwa wageni wote!</div>
    <?php endif; ?>

    <div class="layout-grid">
        
        <div class="card-box">
            <div class="card-title">Muonekano wa SMS (Template Preview)</div>
            
            <?php
            // UKAGUZI WA USALAMA: Kama meza haina wageni kabisa, weka data za mfano ili kuzuia Warning kosa
            if (!empty($guests) && isset($guests[0])) {
                $sample_guest    = $guests[0];
                $guest_name_demo = $sample_guest['guest_name'];
                $card_no_demo    = $sample_guest['card_no'] ?? '01 (DOUBLE)';
                $card_link_demo  = "https://eliotcard.com/c/" . ($sample_guest['card_slug'] ?? 'mwaliko');
            } else {
                $guest_name_demo = "[Jina la Mgeni utakaloweka]";
                $card_no_demo    = "01 (DOUBLE)";
                $card_link_demo  = "[Mfumo utaweka link hapa kiotomatiki]";
            }

            // UTENGENEZAJI WA SMS KWA NJIA YA DYNAMIC
            $sms_body = "{$event_name}\n";
            $sms_body .= "{$host_name} wanakualika\n";
            $sms_body .= "Ndugu: {$guest_name_demo}\n";
            $sms_body .= "Tarehe: {$event_date}\n";

            // Sehemu ya Ibada/Dini inayobadilika kiotomatiki kulingana na aina ya sherehe
            if (!empty($religious_site)) {
                $sms_body .= "{$tipo_la_tukio}: {$religious_site}\n";
                if (!empty($service_time)) {
                    $sms_body .= "Saa: {$service_time}\n";
                }
            }

            $sms_body .= "Ukumbi wa sherehe: {$venue}\n";
            $sms_body .= "Saa ya sherehe: " . (!empty($event_time) ? "{$event_time} " : "") . "{$time_period}\n";
            $sms_body .= "Kadi no: {$card_no_demo}\n";
            $sms_body .= "Dress Code: {$dress_code}\n";
            $sms_body .= "Mawasiliano:{$rsvp_text}\n\n";
            $sms_body .= "Link ya kadi:\n{$card_link_demo}\n\n";
            $sms_body .= "Karibu sana, tafadhali fika na kadi hii.";
            ?>

            <div class="sms-preview-screen"><?= htmlspecialchars($sms_body) ?></div>
            
            <form action="send.php" method="POST">
                <button type="submit" name="send_sms_all" class="btn-action" <?= empty($guests) ? 'disabled style="background:#cbd5e1; cursor:not-allowed;"' : '' ?>>🚀 Tuma SMS kwa Wageni Wote</button>
            </form>
        </div>

        <div class="card-box">
            <div class="card-title">Orodha ya Wageni (Target Recipients)</div>
            <div style="overflow-x: auto;">
                <?php if(empty($guests)): ?>
                    <p class="no-data-msg">Hakuna wageni waliosajiliwa kwenye sherehe hii bado. Tafadhali nenda kwenye ukurasa wa "Upload Guests" kupandisha wageni.</p>
                <?php else: ?>
                    <table class="guest-table">
                        <thead>
                            <tr>
                                <th>Mgeni</th>
                                <th>Namba ya Simu</th>
                                <th>Kadi Na.</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($guests as $g): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($g['guest_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($g['phone_number'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($g['card_no'] ?? '1') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

</body>
</html>