<?php
// invite.php (Weka kwenye folder kuu la HARUSI, SIO ndani ya admin/)
session_start();
require_once __DIR__ . '/config/database.php';

// Hakikisha kuna Token ya mgeni kwenye URL (Mfano: invite.php?token=KDY-65A123)
$token = trim($_GET['token'] ?? '');

if (empty($token)) {
    die("<div style='font-family:sans-serif; text-align:center; padding:50px; color:#dc2626;'>
            <h2>Mwaliko Haujapatikana</h2>
            <p>Link uliyotumia haina msimbo thabiti wa mwaliko. Tafadhali kagua link yako vizuri.</p>
         </div>");
}

$guest_data = null;
$card_data = null;
$event_data = null;

try {
    // 1. VUTA DATA YA MWALIKO NA MGENI KWA KUTUMIA TOKEN
    $stmt_guest = $pdo->prepare("
        SELECT i.id AS invitation_id, i.delivery_status, i.qr_token,
               g.guest_name, g.phone_number, g.table_number, g.event_id
        FROM invitations i
        JOIN guests g ON i.guest_id = g.id
        WHERE i.qr_token = ? LIMIT 1
    ");
    $stmt_guest->execute([$token]);
    $guest_data = $stmt_guest->fetch();

    if (!$guest_data) {
        die("<div style='font-family:sans-serif; text-align:center; padding:50px; color:#dc2626;'>
                <h2>Mwaliko Haupo!</h2>
                <p>Msimbo huu wa mwaliko haupo kwenye mfumo wetu. Huenda umefutwa.</p>
             </div>");
    }

    $event_id = $guest_data['event_id'];

    // 2. VUTA DATA ZA SHEREHE (EVENT DETAILS)
    $stmt_event = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
    $stmt_event->execute([$event_id]);
    $event_data = $stmt_event->fetch();

    // 3. VUTA SANIFU YA KADI NA UJUMBE (CARD TEMPLATE)
    $stmt_card = $pdo->prepare("SELECT * FROM cards WHERE event_id = ? LIMIT 1");
    $stmt_card->execute([$event_id]);
    $card_data = $stmt_card->fetch();

} catch (Exception $e) {
    die("Hitilafu ya Mfumo: " . $e->getMessage());
}

// Andaa ujumbe halisi kwa kubadilisha {mgeni} na {meza}
$raw_message = $card_data['message_template'] ?? "Habari {mgeni}, Tunakukaribisha kwenye sherehe yetu.";
$msg_with_name = str_replace('{mgeni}', $guest_data['guest_name'], $raw_message);
$final_message = str_replace('{meza}', ($guest_data['table_number'] ?? 'Haina'), $msg_with_name);

// Tengeneza picha kubwa ya QR Code kutoka Google API
$google_qr_api = "https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=" . urlencode($guest_data['qr_token']) . "&choe=UTF-8";
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mwaliko Rasmi – <?php echo htmlspecialchars($guest_data['guest_name']); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'DM Sans', sans-serif;
    background: #fdfbf7; /* Rangi ya cream ya kifahari */
    color: #2c2c2c;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
}
.invite-container {
    max-width: 480px;
    width: 100%;
    background: white;
    border-radius: 24px;
    box-shadow: 0 10px 30px rgba(165, 142, 103, 0.15); /* Soft gold shadow */
    overflow: hidden;
    text-align: center;
    border: 1px solid rgba(165, 142, 103, 0.2);
}

/* Card Image Area */
.card-image-box {
    width: 100%;
    background: #f1f5f9;
    position: relative;
    font-size: 0; /* Huondoa space za chini ya picha */
}
.card-image-box img {
    width: 100%;
    height: auto;
    display: block;
}
.no-image {
    padding: 60px 20px;
    background: linear-gradient(135deg, #0f1e3c, #1a2f5e);
    color: #dfc593;
    font-family: 'Cormorant Garamond', serif;
}
.no-image h2 { font-size: 32px; font-weight: 600; }

/* Content Area */
.content-box {
    padding: 30px 24px;
}
.event-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: 24px;
    color: #a58e67; /* Rangi ya dhahabu ya kupooza */
    font-weight: 700;
    margin-bottom: 16px;
    letter-spacing: 0.5px;
}
.invitation-text {
    font-size: 15px;
    color: #4a4a4a;
    line-height: 1.6;
    margin-bottom: 24px;
    white-space: pre-line; /* Inalinda mistari iliyoshushwa chini (Line breaks) */
}

/* Seat / Table Info */
.seat-info-badge {
    display: inline-block;
    background: #f7f4ed;
    border: 1px dashed #a58e67;
    padding: 10px 20px;
    border-radius: 12px;
    font-size: 14px;
    color: #1a2f5e;
    font-weight: 600;
    margin-bottom: 28px;
}

/* QR Code Section */
.qr-section {
    background: #fafafa;
    border-top: 1px solid #f0f0f0;
    padding: 30px 24px;
}
.qr-title {
    font-size: 13px;
    font-weight: 600;
    color: #0f1e3c;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 12px;
}
.qr-box img {
    background: white;
    padding: 10px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.02);
}
.qr-instructions {
    font-size: 12px;
    color: #71717a;
    margin-top: 12px;
    line-height: 1.4;
}

/* Footer Switch */
.footer-tag {
    font-size: 11px;
    color: #a1a1aa;
    margin-top: 24px;
    letter-spacing: 0.5px;
}
</style>
</head>
<body>

<div class="invite-container">

    <div class="card-image-box">
        <?php if (!empty($card_data['card_image']) && file_exists(__DIR__ . '/uploads/cards/' . $card_data['card_image'])): ?>
            <img src="uploads/cards/<?php echo htmlspecialchars($card_data['card_image']); ?>" alt="Kadi ya Mwaliko">
        <?php else: ?>
            <div class="no-image">
                <h2><?php echo htmlspecialchars($event_data['event_name'] ?? 'Mwaliko Rasmi'); ?></h2>
                <p style="font-size:14px; margin-top:8px; opacity:0.8;">Mwaliko wako wa Kipekee</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="content-box">
        <div class="event-title">MWALIKO RASMI</div>
        
        <div class="invitation-text">
            <?php echo htmlspecialchars($final_message); ?>
        </div>

        <?php if (!empty($guest_data['table_number'])): ?>
            <div class="seat-info-badge">
                📍 MEZA YAKO: <?php echo htmlspecialchars($guest_data['table_number']); ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="qr-section">
        <div class="qr-title">Msimbo wa Kuingilia (Gate Pass)</div>
        <div class="qr-box">
            <img src="<?php echo $google_qr_api; ?>" alt="Gate Pass QR Code">
        </div>
        <p class="qr-instructions">
            Tafadhali hifadhi picha hii (Screenshot) au uje nayo hivi hivi kwenye simu yako. Msimbo huu utasikaniwa mlangoni ili kuruhusiwa kuingia ukumbini.
        </p>
        
        <div class="footer-tag">Mfumo wa Mialiko wa Kadiyetu</div>
    </div>

</div>

</body>
</html>