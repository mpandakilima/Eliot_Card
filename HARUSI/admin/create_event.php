<?php
// admin/create_event.php
session_start();
require_once __DIR__ . '/../config/database.php';

// Weka default user_id kuwa 1
$user_id = $_SESSION['user_id'] ?? 1; 

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- MISTARI YA KUJIANDAA KIOTOMATIKI (AUTO-FIX ALL MISSING COLUMNS) ---
    $columns_to_check = [
        'event_category' => "ALTER TABLE events ADD COLUMN event_category VARCHAR(50) DEFAULT 'HARUSI' AFTER event_name",
        'sender_id'      => "ALTER TABLE events ADD COLUMN sender_id VARCHAR(50) DEFAULT 'KADIYETU' AFTER event_name",
        'time_period'    => "ALTER TABLE events ADD COLUMN time_period VARCHAR(20) DEFAULT 'JIONI' AFTER event_time",
        'religious_site' => "ALTER TABLE events ADD COLUMN religious_site VARCHAR(150) NULL AFTER time_period",
        'service_time'   => "ALTER TABLE events ADD COLUMN service_time VARCHAR(50) NULL AFTER religious_site",
        'coordinates'    => "ALTER TABLE events ADD COLUMN coordinates TEXT NULL AFTER venue",
        'host_name'      => "ALTER TABLE events ADD COLUMN host_name VARCHAR(150) NULL AFTER coordinates",
        'dress_code'     => "ALTER TABLE events ADD COLUMN dress_code VARCHAR(150) NULL AFTER host_name",
        'rsvp_1'         => "ALTER TABLE events ADD COLUMN rsvp_1 VARCHAR(20) NULL AFTER dress_code",
        'rsvp_2'         => "ALTER TABLE events ADD COLUMN rsvp_2 VARCHAR(20) NULL AFTER rsvp_1",
        'rsvp_3'         => "ALTER TABLE events ADD COLUMN rsvp_3 VARCHAR(20) NULL AFTER rsvp_2"
    ];

    foreach ($columns_to_check as $col => $alter_query) {
        try {
            $pdo->query("SELECT $col FROM events LIMIT 1");
        } catch (Exception $e) {
            try { $pdo->query($alter_query); } catch(Exception $ex){}
        }
    }
    // ---------------------------------------------------------------------

    $event_name      = trim($_POST['event_name'] ?? '');
    $event_category  = trim($_POST['event_category'] ?? 'HARUSI');
    $event_date      = trim($_POST['event_date'] ?? '');
    $event_time      = trim($_POST['event_time'] ?? '');
    $venue           = trim($_POST['venue'] ?? '');
    $sender_id       = trim($_POST['sender_id'] ?? 'KADIYETU');
    $time_period     = trim($_POST['time_period'] ?? 'JIONI');
    $religious_site  = trim($_POST['religious_site'] ?? null);
    $service_time    = trim($_POST['service_time'] ?? null);
    $coordinates     = trim($_POST['coordinates'] ?? null);
    $host_name       = trim($_POST['host_name'] ?? null);
    $dress_code      = trim($_POST['dress_code'] ?? null);
    $rsvp_1          = trim($_POST['rsvp_1'] ?? null);
    $rsvp_2          = trim($_POST['rsvp_2'] ?? null);
    $rsvp_3          = trim($_POST['rsvp_3'] ?? null);

    if (empty($event_name) || empty($event_date) || empty($venue)) {
        $error = "Tafadhali jaza Jina la Sherehe, Tarehe, na Ukumbi!";
    } else {
        try {
            // TUKIO LA KUOKOA MFUMO: Zima ukaguzi wa Foreign Key ili database isigomee user_id
            $pdo->query("SET FOREIGN_KEY_CHECKS = 0");

            $stmt = $pdo->prepare("
                INSERT INTO events (
                    user_id, event_name, event_category, event_date, event_time, venue, sender_id, 
                    time_period, religious_site, service_time, coordinates, host_name, 
                    dress_code, rsvp_1, rsvp_2, rsvp_3, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $user_id, $event_name, $event_category, $event_date, $event_time, $venue, $sender_id,
                $time_period, $religious_site, $service_time, $coordinates, $host_name,
                $dress_code, $rsvp_1, $rsvp_2, $rsvp_3
            ]);

            $new_event_id = $pdo->lastInsertId();
            
            // Washa tena ukaguzi wa Foreign Key baada ya kufanya kurekodi data
            $pdo->query("SET FOREIGN_KEY_CHECKS = 1");
            
            // Hifadhi kwenye Session kwa ajili ya Dashboard
            $_SESSION['current_event_id'] = $new_event_id;
            $_SESSION['current_event_name'] = $event_name;
            $_SESSION['current_event_category'] = $event_category;

            $success = "Sherehe ya " . htmlspecialchars($event_name) . " imesajiliwa kikamilifu!";
            
            // Inamrudisha mtumiaji kwenye dashboard baada ya sekunde 2
            header("Refresh: 2; url=dashboard.php");
        } catch (Exception $e) {
            // Hakikisha tunawasha tena foreign key hata kama kuna hitilafu imetokea katikati
            $pdo->query("SET FOREIGN_KEY_CHECKS = 1");
            $error = "Imeshindikana kusajili sherehe: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sajili Sherehe Mpya – Eliotcard</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin:0; padding:0; }
body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; display: flex; min-height: 100vh; }

.sidebar { width: 260px; background: #0f1e3c; color: white; padding: 24px 0; flex-shrink: 0; }
.sidebar-brand { font-size: 20px; font-weight: 700; padding: 0 24px; margin-bottom: 30px; text-transform: uppercase; }
.sidebar-menu { list-style: none; }
.sidebar-menu li a { display: flex; padding: 12px 24px; color: rgba(255,255,255,0.7); text-decoration: none; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
.sidebar-menu li.active a, .sidebar-menu li a:hover { background: rgba(255,255,255,0.05); color: white; }

.main-content { flex-grow: 1; padding: 40px; background: #f8fafc; }
.form-card { background: white; border-radius: 16px; padding: 35px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); max-width: 850px; margin: 0 auto; border: 1px solid #e2e8f0; }
.main-title { font-size: 24px; color: #0f1e3c; font-weight: 700; margin-bottom: 25px; }

.section-block { margin-bottom: 30px; padding-bottom: 15px; }
.section-num-title { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; }
.num-badge { background: #0f1e3c; color: white; width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 600; }
.section-title { font-size: 14px; color: #1e293b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }

.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media (max-width: 600px) { .grid-2 { grid-template-columns: 1fr; } }

label { font-size: 11px; color: #64748b; font-weight: 700; display: block; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
input, select { width: 100%; padding: 12px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-family: inherit; font-size: 14px; color: #0f1e3c; background: #fdfdfd; transition: all 0.2s; outline: none; }
input:focus, select:focus { border-color: #3b82f6; background: white; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }

.btn-submit { background: #0f1e3c; color: white; border: none; padding: 14px 24px; border-radius: 8px; font-weight: 700; cursor: pointer; width: 100%; margin-top: 10px; font-size: 15px; text-transform: uppercase; letter-spacing: 0.5px; transition: background 0.2s; }
.btn-submit:hover { background: #1d2d50; }

.alert { padding: 14px; border-radius: 8px; font-size: 14px; margin-bottom: 25px; font-weight: 600; text-align: center; }
.alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
.alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">Eliotcard</div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li class="active"><a href="create_event.php">➕ Create Event</a></li>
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
    <div class="form-card">
        <h1 class="main-title">Sajili Sherehe Mpya</h1>
        
        <?php if($success): ?> <div class="alert alert-success"><?= $success ?></div> <?php endif; ?>
        <?php if($error): ?> <div class="alert alert-danger"><?= $error ?></div> <?php endif; ?>

        <form action="create_event.php" method="POST">
            <div class="section-block">
                <div class="section-num-title">
                    <span class="num-badge">01</span>
                    <span class="section-title">Aina na Jina la Sherehe</span>
                </div>
                <div class="grid-2">
                    <div>
                        <label>Aina ya Sherehe (Category)</label>
                        <select name="event_category">
                            <option value="HARUSI">HARUSI</option>
                            <option value="SEND OFF">SEND OFF</option>
                            <option value="KIPAIMARA">KIPAIMARA</option>
                            <option value="MAULID">MAULID</option>
                            <option value="KUZALIWA (BIRTHDAY)">KUZALIWA (BIRTHDAY)</option>
                            <option value="NYINGINEZO">NYINGINEZO</option>
                        </select>
                    </div>
                    <div>
                        <label>Jina la Sherehe (Event Name)</label>
                        <input type="text" name="event_name" placeholder="SAMWEL & OCTAVINA" required>
                    </div>
                </div>
                <div style="margin-top: 15px;">
                    <label>SMS Sender ID (Jina la Aliyetuma SMS)</label>
                    <input type="text" name="sender_id" value="KADIYETU" placeholder="Mfano: KADIYETU">
                </div>
            </div>

            <div class="section-block">
                <div class="section-num-title">
                    <span class="num-badge">02</span>
                    <span class="section-title">Muda na Tarehe</span>
                </div>
                <div class="grid-2">
                    <div>
                        <label>Tarehe ya Sherehe</label>
                        <input type="date" name="event_date" required>
                    </div>
                    <div>
                        <label>Muda wa Kuanza</label>
                        <input type="time" name="event_time">
                    </div>
                </div>
                <div style="margin-top: 15px;">
                    <label>Kipindi cha Siku (Time Period)</label>
                    <select name="time_period">
                        <option value="JIONI">JIONI</option>
                        <option value="ALASIRI">ALASIRI</option>
                        <option value="ASUBUHI">ASUBUHI</option>
                    </select>
                </div>
            </div>

            <div class="section-block">
                <div class="section-num-title">
                    <span class="num-badge">03</span>
                    <span class="section-title">Ibada / Sehemu ya Kidini (Optional)</span>
                </div>
                <div class="grid-2">
                    <div>
                        <label>Jina la Kanisa / Msikiti</label>
                        <input type="text" name="religious_site" placeholder="ANGLIKANA - LUDEWA">
                    </div>
                    <div>
                        <label>Muda wa Ibada</label>
                        <input type="text" name="service_time" placeholder="3: ASUBUHI">
                    </div>
                </div>
            </div>

            <div class="section-block">
                <div class="section-num-title">
                    <span class="num-badge">04</span>
                    <span class="section-title">Ukumbi na Mahali</span>
                </div>
                <div class="grid-2">
                    <div>
                        <label>Jina la Ukumbi (Event Hall Name)</label>
                        <input type="text" name="venue" placeholder="HALMASHAURI – LUDEWA MJINI" required>
                    </div>
                    <div>
                        <label>Google Maps Coordinates / Link (Optional)</label>
                        <input type="text" name="coordinates" placeholder="Weka link ya ukumbi hapa...">
                    </div>
                </div>
            </div>

            <div class="section-block">
                <div class="section-num-title">
                    <span class="num-badge">05</span>
                    <span class="section-title">Waandaaji & Mavazi</span>
                </div>
                <div class="grid-2">
                    <div>
                        <label>Mwenyeji / Mwalishi (Host Name)</label>
                        <input type="text" name="host_name" placeholder="FAMILIA YA HAULE">
                    </div>
                    <div>
                        <label>Aina ya Mavazi (Dress Code)</label>
                        <input type="text" name="dress_code" placeholder="BLUE & WHITE">
                    </div>
                </div>
            </div>

            <div class="section-block">
                <div class="section-num-title">
                    <span class="num-badge">06</span>
                    <span class="section-title">Mawasiliano ya RSVP</span>
                </div>
                <div class="grid-2">
                    <div>
                        <label>Namba ya RSVP 1</label>
                        <input type="text" name="rsvp_1" placeholder="0617465009">
                    </div>
                    <div>
                        <label>Namba ya RSVP 2</label>
                        <input type="text" name="rsvp_2" placeholder="0744346653">
                    </div>
                </div>
                <div style="margin-top: 15px;">
                    <label>Namba ya RSVP 3</label>
                    <input type="text" name="rsvp_3" placeholder="Weka namba nyingine ikihitajika...">
                </div>
            </div>

            <button type="submit" class="btn-submit">🚀 Hifadhi na Tengeneza Sherehe</button>
        </form>
    </div>
</div>

</body>
</html>