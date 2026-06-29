<?php
// admin/preview.php
session_start();
require_once __DIR__ . '/../config/database.php';

// 1. Hakikisha kuna sherehe iliyochaguliwa kutoka kwenye Session
$current_event_id = $_SESSION['current_event_id'] ?? 0;

if ($current_event_id == 0) {
    echo "<script>alert('Tafadhali chagua au sajili sherehe kwanza kwenye Dashboard!'); window.location.href='dashboard.php';</script>";
    exit;
}

// 2. Leta data zote za Sherehe Amilifu kutoka kwenye Database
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
$card_template   = $event['card_template'] ?? 'kadi harusi';

// Tengeneza muundo wa RSVP ya mawasiliano
$rsvps = array_filter([$event['rsvp_1'], $event['rsvp_2'], $event['rsvp_3']]);
$rsvp_text = "";
foreach ($rsvps as $num) {
    $rsvp_text .= "\n• " . $num;
}

// --- LOGIC YA KUBADILI AINA YA TUKIO KIOTOMATIKI (DYNAMICS) ---
$event_category_clean = trim(strtoupper($event_category));

if ($event_category_clean === 'HARUSI' || $event_category_clean === 'NDOA') {
    $tipo_la_tukio   = "Tukio la ndoa litafanyika";
    $shukrani_action = "kufanikisha";
} elseif ($event_category_clean === 'SEND OFF' || $event_category_clean === 'SENDOFF') {
    $tipo_la_tukio   = "Sherehe ya Send Off itafanyika";
    $shukrani_action = "kufanikisha sherehe ya Send Off ya";
} elseif (strpos($event_category_clean, 'KUZALIWA') !== false || $event_category_clean === 'BIRTHDAY') {
    $tipo_la_tukio   = "Sherehe ya kuzaliwa itafanyika";
    $shukrani_action = "kusherehekea kumbukumbu ya kuzaliwa kwa";
} elseif ($event_category_clean === 'KIPAIMARA') {
    $tipo_la_tukio   = "Ibada ya Kipaimara itafanyika";
    $shukrani_action = "kufanikisha ibada ya Kipaimara ya";
} elseif ($event_category_clean === 'MAULID') {
    $tipo_la_tukio   = "Sherehe ya Maulid itafanyika";
    $shukrani_action = "kufanikisha sherehe ya Maulid ya";
} else {
    // Aina ya jumla kama kategoria haieleweki au iko wazi
    $tipo_la_tukio   = "Sherehe itafanyika"; 
    $shukrani_action = "kufanikisha sherehe ya";
}

// Data za mfano wa mgeni (Mock Guest) kwa ajili ya Onyesho la Preview pekee
$guest_name_demo = "[Jina la Mgeni utakaloweka]";
$card_no_demo    = "01 (DOUBLE)";
$card_link_demo  = "[Mfumo utaweka link hapa kiotomatiki]";
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message Preview – Eliotcard</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; display: flex; min-height: 100vh; color: #1e293b; }

        /* Sidebar Navigation */
        .sidebar { width: 260px; background: #0f1e3c; color: white; padding: 24px 0; flex-shrink: 0; }
        .sidebar-brand { font-size: 20px; font-weight: 700; padding: 0 24px; margin-bottom: 30px; text-transform: uppercase; color: #3b82f6; }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li a { display: flex; padding: 14px 24px; color: rgba(255,255,255,0.7); text-decoration: none; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .sidebar-menu li.active a, .sidebar-menu li a:hover { background: rgba(255,255,255,0.06); color: white; border-left: 4px solid #3b82f6; padding-left: 20px; }

        /* Main Context Content */
        .main-content { flex-grow: 1; padding: 40px; background: #f8fafc; overflow-y: auto; }
        .page-title { font-size: 24px; color: #0f1e3c; font-weight: 700; margin-bottom: 5px; }
        .page-subtitle { font-size: 14px; color: #64748b; margin-bottom: 30px; }

        .card-box { background: white; padding: 30px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.02); margin-bottom: 30px; }
        .meta-info { display: flex; gap: 30px; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid #f1f5f9; flex-wrap: wrap; }
        .meta-item { font-size: 13px; color: #475569; }
        .meta-item strong { color: #0f1e3c; }

        .preview-header { font-size: 15px; font-weight: 700; color: #0f1e3c; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
        .template-tag { font-size: 11px; background: #e2e8f0; padding: 3px 8px; border-radius: 4px; color: #475569; font-weight: 600; margin-left: auto; text-transform: uppercase; }

        /* Phone SMS Display Screen */
        .sms-preview-screen { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 20px; font-family: monospace; font-size: 13px; color: #0f1e3c; white-space: pre-wrap; line-height: 1.6; box-shadow: inset 0 2px 4px rgba(0,0,0,0.02); margin-bottom: 25px; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">Eliotcard</div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="create_event.php">➕ Create Event</a></li> 
        <li><a href="event_details.php">Event Details</a></li>
        <li class="active"><a href="preview.php">Preview</a></li>
        <li><a href="templates.php">Templates</a></li>
        <li><a href="upload_guests.php">Upload Guests</a></li>
        <li><a href="send.php">Send</a></li>
        <li><a href="rsvp.php">RSVP</a></li>
        <li><a href="scan.php">Scan</a></li>
        <li><a href="settings.php">Settings</a></li>
    </ul>
</div>

<div class="main-content">
    <h1 class="page-title">Message Preview</h1>
    <p class="page-subtitle">LIVE MOCKUP & CONFIGURATION</p>

    <div class="card-box">
        <div class="meta-info">
            <div class="meta-item">Event: <strong><?= htmlspecialchars($event_name) ?></strong></div>
            <div class="meta-item">CATEGORY: <strong style="color: #3b82f6;"><?= htmlspecialchars($event_category) ?></strong></div>
        </div>

        <div class="preview-header">
            <span>💬 Kadi Preview</span>
            <span class="template-tag">TEMPLATE: <?= htmlspecialchars($card_template) ?></span>
        </div>
        <?php
        // Kutengeneza muundo wa kadi
        $sms_kadi = "{$event_name}\n";
        $sms_kadi .= "{$host_name} wanakualika\n";
        $sms_kadi .= "Ndugu: {$guest_name_demo}\n";
        $sms_kadi .= "Tarehe: {$event_date}\n";

        if (!empty($religious_site)) {
            $sms_kadi .= "{$tipo_la_tukio}: {$religious_site}\n";
            if (!empty($service_time)) {
                $sms_kadi .= "Saa: {$service_time}\n";
            }
        }

        $sms_kadi .= "Ukumbi wa sherehe: {$venue}\n";
        $sms_kadi .= "Saa ya sherehe: " . (!empty($event_time) ? "{$event_time} " : "") . "{$time_period}\n";
        $sms_kadi .= "Kadi no: {$card_no_demo}\n";
        $sms_kadi .= "Dress Code: {$dress_code}\n";
        $sms_kadi .= "Mawasiliano:{$rsvp_text}\n\n";
        $sms_kadi .= "Link ya kadi:\n{$card_link_demo}\n\n";
        $sms_kadi .= "Karibu sana, tafadhali fika na kadi hii.";
        ?>
        <div class="sms-preview-screen"><?= htmlspecialchars($sms_kadi) ?></div>


        <div class="preview-header">
            <span>💬 Ukumbusho Preview</span>
            <span class="template-tag">TEMPLATE: kadi ukumbusho</span>
        </div>
        <?php
        // Kutengeneza muundo wa ukumbusho
        $sms_ukumbusho = "Habari {$guest_name_demo},\n";
        $sms_ukumbusho .= "Unakumbushwa kuhudhuria tukio la {$event_name}\n";
        $sms_ukumbusho .= "Tarehe: {$event_date}\n";

        if (!empty($religious_site)) {
            $sms_ukumbusho .= "{$tipo_la_tukio}: {$religious_site}\n";
            if (!empty($service_time)) {
                $sms_ukumbusho .= "Saa: {$service_time}\n";
            }
        }

        $sms_ukumbusho .= "Ukumbi wa sherehe: {$venue}\n";
        $sms_ukumbusho .= "Saa ya sherehe: " . (!empty($event_time) ? "{$event_time} " : "") . "{$time_period}\n\n";
        $sms_ukumbusho .= "Uwepo wako ni Muhimu Kwetu, Tafadhali fika bila kukosa.";
        ?>
        <div class="sms-preview-screen"><?= htmlspecialchars($sms_ukumbusho) ?></div>


        <div class="preview-header">
            <span>💬 Shukrani Preview</span>
            <span class="template-tag">TEMPLATE: kadi shukrani</span>
        </div>
        <?php
        // Kutengeneza muundo wa shukrani
        $sms_shukrani = "Habari {$guest_name_demo},\n";
        $sms_shukrani .= "Tunapenda kutoa shukrani za dhati kwa ushirikiano wako katika {$shukrani_action} {$event_name} kwa uliyehudhuria au kuchangia kwa njia yoyote. Mungu akubariki na akuongezee zaidi.\n\n";
        $sms_shukrani .= "Kutoka kwa {$host_name} na kamati ya Maandalizi.";
        ?>
        <div class="sms-preview-screen"><?= htmlspecialchars($sms_shukrani) ?></div>

    </div>
</div>

</body>
</html>