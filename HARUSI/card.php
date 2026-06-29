<?php
// card.php
require_once __DIR__ . '/config/database.php';

// Kupokea ID ya mgeni kutoka kwenye Link (URL)
$guest_id = $_GET['id'] ?? null;

if (!$guest_id) {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h3>❌ Kosa: Link hii haina ID ya mgeni sahihi!</h3></div>");
}

// --- MISTARI YA KUJIANDAA KIOTOMATIKI (AUTO-FIX COLUMNS KWENYE EVENTS) ---
try {
    // Angalia kama event_location na event_category zipo, zisipokuwepo itatupa kosa na kukimbilia kwenye catch
    $pdo->query("SELECT event_location, event_category FROM events LIMIT 1");
} catch (Exception $e) {
    // Column hazipo! Hapa tunazitengeneza moja kwa moja kwenye table ya events
    try {
        $pdo->query("ALTER TABLE events ADD COLUMN event_location VARCHAR(255) DEFAULT 'Mlimani City' AFTER event_date");
        $pdo->query("ALTER TABLE events ADD COLUMN event_category VARCHAR(50) DEFAULT 'HARUSI' AFTER event_location");
    } catch (Exception $ex) {
        // Handle error silently
    }
}
// ------------------------------------------------------------------------

try {
    // Kuchukua taarifa za mgeni pamoja na sherehe husika
    $stmt = $pdo->prepare("
        SELECT g.*, e.event_name, e.event_date, e.event_location, e.event_category 
        FROM guests g 
        JOIN events e ON g.event_id = e.id 
        WHERE g.id = ?
    ");
    $stmt->execute([$guest_id]);
    $data = $stmt->fetch();

    if (!$data) {
        die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h3>❌ Kosa: Mgeni huyu hapatikani kwenye mfumo!</h3></div>");
    }
} catch (Exception $e) {
    die("Hitilafu ya Mfumo: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mwaliko Rasmi - <?= htmlspecialchars($data['guest_name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:ital,wght@0,600;0,700;1,400&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #f0f4f8; font-family: 'DM Sans', sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 15px; }
        
        .card-container { background: #ffffff; width: 100%; max-width: 420px; border-radius: 24px; box-shadow: 0 10px 30px rgba(15, 30, 60, 0.1); overflow: hidden; text-align: center; border: 1px solid #e2e8f0; }
        
        .card-header { background: linear-gradient(135deg, #1e3a8a, #0f1e3c); color: #ffffff; padding: 40px 20px; position: relative; }
        .card-header::after { content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 20px; background: #ffffff; clip-path: ellipse(50% 100% at 50% 100%); }
        
        .event-cat { font-size: 11px; text-transform: uppercase; letter-spacing: 2px; color: #93c5fd; font-weight: 700; margin-bottom: 8px; }
        .event-title { font-family: 'Playfair Display', serif; font-size: 26px; font-weight: 700; margin-bottom: 5px; }
        
        .card-body { padding: 30px 24px; }
        .invitation-text { font-size: 13px; color: #64748b; text-transform: uppercase; font-weight: 600; letter-spacing: 1px; }
        .guest-name { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 700; color: #0f1e3c; margin: 10px 0; }
        
        .badge-type { background: #f1f5f9; color: #334155; font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 20px; display: inline-block; margin-bottom: 20px; text-transform: uppercase; border: 1px solid #e2e8f0; }
        
        .event-details-box { background: #f8fafc; border: 1px solid #edf2f7; border-radius: 16px; padding: 15px; margin-bottom: 25px; text-align: left; }
        .detail-item { font-size: 13px; color: #334155; margin-bottom: 8px; display: flex; align-items: center; gap: 10px; }
        .detail-item:last-child { margin-bottom: 0; }
        .detail-item strong { color: #0f1e3c; }

        #qrcode { padding: 12px; background: white; border: 2px dashed #cbd5e1; border-radius: 16px; display: inline-block; }
        .qrcode-section { margin: 25px 0; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .qrcode-note { font-size: 11px; color: #64748b; font-weight: 600; margin-top: 8px; text-transform: uppercase; }

        .rsvp-section { background: #f1f5f9; padding: 20px; border-top: 1px solid #e2e8f0; }
        .rsvp-title { font-size: 13px; font-weight: 700; color: #475569; margin-bottom: 12px; text-transform: uppercase; }
        
        .rsvp-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .btn-rsvp { border: none; padding: 12px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; transition: 0.2s; display: flex; align-items: center; justify-content: center; gap: 6px; }
        
        .btn-accept { background: #10b981; color: white; }
        .btn-accept:hover { background: #059669; }
        .btn-decline { background: #ef4444; color: white; }
        .btn-decline:hover { background: #dc2626; }
        
        .rsvp-status-alert { font-size: 13px; font-weight: 700; padding: 10px; border-radius: 8px; margin-bottom: 12px; display: none; }
        .status-alert-attending { background: #d1fae5; color: #065f46; }
        .status-alert-declined { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <div class="card-container">
        <div class="card-header">
            <div class="event-cat"><?= htmlspecialchars($data['event_category']) ?></div>
            <div class="event-title"><?= htmlspecialchars($data['event_name']) ?></div>
        </div>

        <div class="card-body">
            <p class="invitation-text">Mwaliko Rasmi Kwa:</p>
            <h2 class="guest-name"><?= htmlspecialchars($data['guest_name']) ?></h2>
            <span class="badge-type">🎫 Kadi ya: <?= htmlspecialchars($data['guest_type']) ?></span>

            <div class="event-details-box">
                <div class="detail-item">📅 <strong>Tarehe:</strong> <?= date('d-m-Y', strtotime($data['event_date'])) ?></div>
                <div class="detail-item">📍 <strong>Ukumbi:</strong> <?= htmlspecialchars($data['event_location']) ?></div>
            </div>

            <div class="qrcode-section">
                <div id="qrcode"></div>
                <p class="qrcode-note">Onyesha QR Code hii mlangoni</p>
            </div>
        </div>

        <div class="rsvp-section">
            <div class="rsvp-title">Thibitisha Mahudhurio Yako (RSVP)</div>
            <div id="rsvpAlert" class="rsvp-status-alert"></div>

            <div class="rsvp-buttons">
                <button class="btn-rsvp btn-accept" onclick="submitRSVP('ATTENDING')">👍 Nitakuja</button>
                <button class="btn-rsvp btn-decline" onclick="submitRSVP('DECLINED')">👎 Sitakuja</button>
            </div>
        </div>
    </div>

    <script>
        const guestId = "<?= $data['id'] ?>";
        new QRCode(document.getElementById("qrcode"), {
            text: guestId,
            width: 140,
            height: 140,
            colorDark : "#0f1e3c",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });

        const currentStatus = "<?= $data['rsvp_status'] ?>";
        updateRSVPUIDisplay(currentStatus);

        function submitRSVP(status) {
            let formData = new FormData();
            formData.append('guest_id', guestId);
            formData.append('rsvp_status', status);

            fetch('rsvp_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    updateRSVPUIDisplay(status);
                } else {
                    alert("Kuna hitilafu imetokea, tafadhali jaribu tena!");
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        function updateRSVPUIDisplay(status) {
            const alertBox = document.getElementById('rsvpAlert');
            alertBox.style.display = 'block';
            alertBox.className = 'rsvp-status-alert';

            if (status === 'ATTENDING') {
                alertBox.innerText = "✅ Umethibitisha: Utashiriki kwenye sherehe hii! Karibu sana.";
                alertBox.classList.add('status-alert-attending');
            } else if (status === 'DECLINED') {
                alertBox.innerText = "❌ Umethibitisha: Hautaweza kushiriki. Asante kwa taarifa.";
                alertBox.classList.add('status-alert-declined');
            } else {
                alertBox.innerText = "⏳ Bado hujajibu mwaliko huu. Tafadhali chagua hapo chini:";
                alertBox.style.background = '#e2e8f0';
                alertBox.style.color = '#334155';
            }
        }
    </script>
</body>
</html>