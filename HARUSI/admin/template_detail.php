<?php
// admin/template_detail.php
session_start();
require_once __DIR__ . '/../config/database.php';

$active_event_id = $_SESSION['current_event_id'] ?? 0;
$active_event_name = $_SESSION['current_event_name'] ?? 'No Event';
$type = $_GET['type'] ?? 'card'; 

if ($active_event_id == 0) {
    header('Location: templates.php');
    exit;
}

$error = '';
$success = '';

$type_labels = ['card' => 'Kadi Template', 'ukumbusho' => 'Ukumbusho Template', 'shukrani' => 'Shukrani Template'];
$db_fields = ['card' => 'card_template', 'ukumbusho' => 'ukumbusho_template', 'shukrani' => 'shukrani_template'];

$label = $type_labels[$type] ?? 'Kadi Template';
$db_field = $db_fields[$type] ?? 'card_template';

// 1. Kushughulikia AJAX ya kuhifadhi Position papo hapo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_position') {
    header('Content-Type: application/json');
    $item_type = $_POST['item_type']; // guest_name, qr_code, card_type
    $top_pos = floatval($_POST['top_pos']);
    $left_pos = floatval($_POST['left_pos']);
    
    // Hakikisha una nguzo hizi kwenye database yako (Mfano: pos_guest_top, pos_guest_left, n.k.)
    // Kama bado hazipo, kodi hii itajiepusha na error au unaweza kuziongeza kwenye table ya events
    try {
        $allowed_items = ['guest_name', 'qr_code', 'card_type'];
        if (in_array($item_type, $allowed_items)) {
            $field_top = "pos_" . $item_type . "_top";
            $field_left = "pos_" . $item_type . "_left";
            
            $stmt = $pdo->prepare("UPDATE events SET {$field_top} = ?, {$field_left} = ? WHERE id = ?");
            $stmt->execute([$top_pos, $left_pos, $active_event_id]);
            echo json_encode(['status' => 'success', 'message' => 'Nafasi imehifadhiwa!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Kipengele batili.']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 2. Kushughulikia Upload ya Picha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['template_image'])) {
    $file = $_FILES['template_image'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/png', 'image/jpeg', 'image/jpg'];
        if (in_array($file['type'], $allowed_types)) {
            $upload_dir = __DIR__ . '/../uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_filename = $type . "_" . $active_event_id . "_" . time() . "." . $extension;
            
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_filename)) {
                $stmt = $pdo->prepare("UPDATE events SET {$db_field} = ? WHERE id = ?");
                $stmt->execute([$new_filename, $active_event_id]);
                $success = "Template imepandishwa vizuri!";
            }
        } else {
            $error = "Aina ya picha hairuhusiwi. Tumia PNG au JPG.";
        }
    }
}

// Kufuta Picha
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("UPDATE events SET {$db_field} = NULL WHERE id = ?");
    $stmt->execute([$active_event_id]);
    header("Location: template_detail.php?type=" . $type);
    exit;
}

// Kuchukua data za Sherehe
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
$stmt->execute([$active_event_id]);
$event = $stmt->fetch();
$current_image = $event[$db_field] ?? '';

// Weka default values za positions kama hazipo kwenye database bado
$pos_guest_top = $event['pos_guest_name_top'] ?? 40;
$pos_guest_left = $event['pos_guest_name_left'] ?? 10;
$pos_qr_top = $event['pos_qr_code_top'] ?? 70;
$pos_qr_left = $event['pos_qr_code_left'] ?? 75;
$pos_card_top = $event['pos_card_type_top'] ?? 20;
$pos_card_left = $event['pos_card_type_left'] ?? 75;
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $label ?> – Kadiyetu</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; min-height: 100vh; display: flex; }

/* Sidebar Navigation */
.sidebar { width: 260px; background: #0f1e3c; color: white; padding: 24px 0; flex-shrink: 0; }
.sidebar-brand { font-size: 20px; font-weight: 700; padding: 0 24px; margin-bottom: 30px; }
.sidebar-menu { list-style: none; }
.sidebar-menu li a { display: flex; align-items: center; padding: 12px 24px; color: rgba(255,255,255,0.7); text-decoration: none; font-size: 14px; text-transform: uppercase; font-weight: 600; }
.sidebar-menu li.active a, .sidebar-menu li a:hover { background: rgba(255,255,255,0.05); color: white; }

/* Content Main */
.main-content { flex-grow: 1; padding: 40px; }
.breadcrumb { font-size: 12px; color: #64748b; margin-bottom: 16px; text-transform: uppercase; }
.breadcrumb a { color: #64748b; text-decoration: none; }
.back-link { font-size: 13px; color: #64748b; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; margin-bottom: 20px; font-weight: 600; }

.header-area { margin-bottom: 24px; }
.header-title h1 { font-size: 28px; color: #0f1e3c; font-weight: 700; }
.header-title p { color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase; }

/* Card Upload & Preview Styles */
.upload-card, .position-section { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.01); margin-bottom: 24px; border: 1px solid #e2e8f0; }
.card-top-row, .pos-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 16px; margin-bottom: 20px; }
.badge-up { background: #e8f5e9; color: #2e7d32; font-size: 11px; padding: 4px 10px; border-radius: 4px; font-weight: 700; }
.badge-req { background: #fee2e2; color: #dc2626; font-size: 11px; padding: 4px 10px; border-radius: 4px; font-weight: 700; }

/* Tabs Control */
.tab-menu { display: flex; gap: 24px; border-bottom: 1px solid #f1f5f9; margin-bottom: 20px; }
.tab-item { font-size: 13px; color: #64748b; font-weight: 700; padding-bottom: 10px; cursor: pointer; text-transform: uppercase; border-bottom: 2px solid transparent; }
.tab-item.active { color: #0f1e3c; border-color: #0f1e3c; }

.pos-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; }
.pos-box h4 { font-size: 15px; color: #0f1e3c; font-weight: 700; }
.pos-box p { font-size: 12px; color: #64748b; margin-top: 2px; }
.btn-change { background: #0f1e3c; color: white; border: none; padding: 8px 16px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; transition: 0.2s; }
.btn-change.active { background: #dc2626; }

/* LIVE MOCKUP CONTAINER - HAPA NDIO KAZI IPALIPO */
.mockup-wrapper { max-width: 500px; margin: 0 auto; position: relative; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; background: #fff; }
.mockup-img { width: 100%; height: auto; display: block; user-select: none; }

/* Floating Elements (Vitu vinavyoelea juu ya Kadi) */
.floating-element { position: absolute; padding: 6px 12px; border: 2px dashed transparent; background: rgba(255,255,255,0.2); font-weight: 700; font-size: 14px; border-radius: 4px; cursor: move; user-select: none; white-space: nowrap; transition: border-color 0.2s; }
.floating-element.active-target { border-color: #dc2626; background: rgba(254, 226, 226, 0.7); box-shadow: 0 0 10px rgba(220, 38, 38, 0.3); }

#float_guest_name { color: #1e293b; font-size: 16px; }
#float_qr_code { width: 70px; height: 70px; background: rgba(255,255,255,0.9); border: 1px solid #000; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #000; text-align: center; font-weight: bold; }
#float_card_type { color: #0284c7; font-style: italic; font-size: 13px; text-transform: uppercase; }

.dropzone { border: 2px dashed #e2e8f0; border-radius: 12px; padding: 40px; text-align: center; cursor: pointer; background: #fafafa; position: relative; }
.dropzone input[type="file"] { position: absolute; top:0; left:0; width:100%; height:100%; opacity:0; cursor:pointer; }
.btn-delete { background: #fee2e2; color: #dc2626; border: none; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; }
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">KADIYETU</div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="event_details.php">Event Details</a></li>
        <li><a href="preview.php">Preview</a></li>
        <li class="active"><a href="templates.php">Templates</a></li>
        <li><a href="upload_guests.php">Upload Guests</a></li>
        <li><a href="send.php">Send</a></li>
        <li><a href="rsvp.php">RSVP</a></li>
        <li><a href="scan.php">Scan</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a> &gt; <a href="templates.php">Templates</a> &gt; <span><?= $label ?></span>
    </div>

    <a href="templates.php" class="back-link">← Back to Templates</a>

    <div class="header-area">
        <div class="header-title">
            <h1><?= $label ?></h1>
            <p><?= htmlspecialchars($active_event_name) ?> (HARUSI)</p>
        </div>
    </div>

    <?php if(!$current_image): ?>
    <div class="upload-card">
        <form action="" method="POST" enctype="multipart/form-data">
            <div class="dropzone">
                <input type="file" name="template_image" onchange="this.form.submit()">
                <div style="font-size: 32px; color: #64748b;">📤</div>
                <div style="font-size:14px; font-weight:600; margin-top:12px;">CHOOSE FILE TO UPLOAD</div>
                <div style="font-size:11px; color:#94a3b8; margin-top:4px;">PNG au JPG • Chini ya 2MB</div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php if($current_image): ?>
        <div class="position-section">
            <div class="pos-header">
                <div style="font-size:15px; font-weight:700; color:#0f1e3c;">POSITION SETTINGS</div>
                <div class="badge-up">LIVE CONFIGURATION</div>
            </div>

            <div class="tab-menu">
                <span class="tab-item active" onclick="switchTab('guest_name', this)">GUEST NAME ✓</span>
                <span class="tab-item" onclick="switchTab('qr_code', this)">QR CODE ✓</span>
                <span class="tab-item" onclick="switchTab('card_type', this)">CARD TYPE ✓</span>
            </div>

            <div class="pos-box">
                <div>
                    <h4 id="current_item_title">Guest Name Position</h4>
                    <p id="current_item_status" style="color: #2e7d32; font-weight:500;">✓ Bofya kitufe cha kulia kisha bofya kwenye kadi kuweka nafasi</p>
                </div>
                <button class="btn-change" id="toggle_pos_btn" onclick="togglePositioningMode()">Change Position</button>
            </div>

            <div class="mockup-wrapper" id="mockupContainer">
                <img src="../uploads/<?= htmlspecialchars($current_image) ?>" class="mockup-img" id="templateImage" alt="Kadi Template">
                
                <div id="float_guest_name" class="floating-element" style="top: <?= $pos_guest_top ?>%; left: <?= $pos_guest_left ?>%;">
                    [ Jina la Mualikwa ]
                </div>
                
                <div id="float_qr_code" class="floating-element" style="top: <?= $pos_qr_top ?>%; left: <?= $pos_qr_left ?>%;">
                    QR CODE<br>MOCKUP
                </div>
                
                <div id="float_card_type" class="floating-element" style="top: <?= $pos_card_top ?>%; left: <?= $pos_card_left ?>%;">
                    SINGLE / DOUBLE
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="template_detail.php?type=<?= $type ?>&delete=1" class="btn-delete" onclick="return confirm('Je, una uhakika wa kufuta template hii?')">Futa na Upandishe Mpya</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// JavaScript Logic ya Kusogeza Vitu Live kwenye Screen
let currentItem = 'guest_name'; // Default tab
let isPositioningMode = false;

function switchTab(item, element) {
    currentItem = item;
    
    // Badilisha muonekano wa tab kuwa active
    document.querySelectorAll('.tab-item').forEach(tab => tab.classList.remove('active'));
    element.classList.add('active');
    
    // Badilisha maandishi ya maelezo
    let titles = { 'guest_name': 'Guest Name Position', 'qr_code': 'QR Code Position', 'card_type': 'Card Type Position' };
    document.getElementById('current_item_title').innerText = titles[item];
    
    // Toa border nyekundu kwenye doti zote, weka kwenye iliyochaguliwa tu
    updateTargetHighlight();
}

function updateTargetHighlight() {
    document.querySelectorAll('.floating-element').forEach(el => el.classList.remove('active-target'));
    let activeElement = document.getElementById('float_' + currentItem);
    if(activeElement && isPositioningMode) {
        activeElement.classList.add('active-target');
    }
}

function togglePositioningMode() {
    isPositioningMode = !isPositioningMode;
    let btn = document.getElementById('toggle_pos_btn');
    
    if (isPositioningMode) {
        btn.innerText = "Kamilisha / Save";
        btn.classList.add('active');
        document.getElementById('current_item_status').innerText = "👉 Bofya popote pale kwenye kadi hapo chini ili kuhamishia hiki kipengele.";
        document.getElementById('current_item_status').style.color = "#dc2626";
        updateTargetHighlight();
    } else {
        btn.innerText = "Change Position";
        btn.classList.remove('active');
        document.getElementById('current_item_status').innerText = "✓ Nafasi imehifadhiwa kikamilifu!";
        document.getElementById('current_item_status').style.color = "#2e7d32";
        document.querySelectorAll('.floating-element').forEach(el => el.classList.remove('active-target'));
    }
}

// Tukio la kubofya juu ya picha ili kuhamisha kirahisi kwa asilimia (%) ili isiharibike kwenye simu
const container = document.getElementById('mockupContainer');
if (container) {
    container.addEventListener('click', function(e) {
        if (!isPositioningMode) return;
        
        // Piga hesabu ya wapi mtumiaji alipobofya ndani ya box la picha
        const rect = container.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        // Geuza kwenda asilimia (Percentage %) ili iwe responsive
        const leftPercent = ((x / rect.width) * 100).toFixed(2);
        const topPercent = ((y / rect.height) * 100).toFixed(2);
        
        // Hamisha muonekano wa kipengele live kwenye kioo papo hapo
        const targetEl = document.getElementById('float_' + currentItem);
        if (targetEl) {
            targetEl.style.top = topPercent + '%';
            targetEl.style.left = leftPercent + '%';
        }
        
        // Tuma data kwenda database kwa kutumia AJAX (Asynchronous JavaScript) bila ku-refresh ukurasa!
        const formData = new FormData();
        formData.append('action', 'save_position');
        formData.append('item_type', currentItem);
        formData.append('top_pos', topPercent);
        formData.append('left_pos', leftPercent);
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            console.log('Hifadhi:', data.message);
        })
        .catch(error => {
            console.error('Hitilafu iliyotokea:', error);
        });
    });
}
</script>

</body>
</html>