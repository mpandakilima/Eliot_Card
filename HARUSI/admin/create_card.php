<?php
// admin/create_card.php
session_start();
require_once __DIR__ . '/../config/database.php';

// Hakikisha kuna event iliyochaguliwa kwanza
$active_event_id = $_SESSION['current_event_id'] ?? 0;
$active_event_name = $_SESSION['current_event_name'] ?? 'No Event';

if ($active_event_id == 0) {
    header('Location: dashboard.php');
    exit;
}

$success = '';
$error = '';

// Angalia kama kuna kadi iliyowahi kutengenezwa nyuma kwa ajili ya event hii
$existing_card = null;
try {
    $stmt_check = $pdo->prepare("SELECT * FROM cards WHERE event_id = ? LIMIT 1");
    $stmt_check->execute([$active_event_id]);
    $existing_card = $stmt_check->fetch();
} catch (Exception $e) {
    // Shika error kimya kimya
}

// KUSHUGHULIKIA FOMU IKITUMWA (POST REQUEST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message_template = trim($_POST['message_template'] ?? '');
    $image_filename = $existing_card['card_image'] ?? NULL; // Bakiza ya zamani kama hajabadilisha picha

    // 1. Kushughulikia Upakiaji wa Picha (Image Upload)
    if (isset($_FILES['card_image']) && $_FILES['card_image']['error'] == 0) {
        $allowed_extensions = ['jpg', 'jpeg', 'png'];
        $file_name = $_FILES['card_image']['name'];
        $file_tmp  = $_FILES['card_image']['tmp_name'];
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($file_ext, $allowed_extensions)) {
            // Tengeneza jina la kipekee la picha ili zisifutane (mfano: card_64f28b.png)
            $new_file_name = 'card_' . uniqid() . '.' . $file_ext;
            $upload_dir = __DIR__ . '/../uploads/cards/';

            // Hakikisha folda lipo, kama halipo litengenezwe
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
                // Kama kulikuwa na picha ya zamani, ifute ili isijaze nafasi kwenye server
                if (!empty($existing_card['card_image']) && file_exists($upload_dir . $existing_card['card_image'])) {
                    unlink($upload_dir . $existing_card['card_image']);
                }
                $image_filename = $new_file_name;
            } else {
                $error = "Imeshindikana kuhifadhi picha kwenye server.";
            }
        } else {
            $error = "Mfumo unaruhusu picha za JPG, JPEG, au PNG pekee.";
        }
    }

    // 2. Kuhifadhi Kwenye Database
    if (empty($error)) {
        if (!empty($message_template)) {
            try {
                if ($existing_card) {
                    // Update kadi iliyopo
                    $stmt_update = $pdo->prepare("UPDATE cards SET card_image = ?, message_template = ? WHERE event_id = ?");
                    $stmt_update->execute([$image_filename, $message_template, $active_event_id]);
                } else {
                    // Ingiza kadi mpya kabisa
                    $stmt_insert = $pdo->prepare("INSERT INTO cards (event_id, card_image, message_template) VALUES (?, ?, ?)");
                    $stmt_insert->execute([$active_event_id, $image_filename, $message_template]);
                }
                
                $success = "Muundo wa kadi na ujumbe umehifadhiwa kikamilifu!";
                
                // Refresh data baada ya kusave
                $stmt_check->execute([$active_event_id]);
                $existing_card = $stmt_check->fetch();
            } catch (Exception $e) {
                $error = "Hitilafu ya database: " . $e->getMessage();
            }
        } else {
            $error = "Tafadhali andika ujumbe wa mwaliko.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create Card & Message – Kadiyetu</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; min-height: 100vh; display: flex; }

/* Sidebar CSS Layout */
.sidebar { width: 260px; background: #0f1e3c; color: white; padding: 24px 0; flex-shrink: 0; }
.sidebar-brand { font-size: 20px; font-weight: 700; padding: 0 24px; margin-bottom: 30px; }
.sidebar-menu { list-style: none; }
.sidebar-menu li a { display: flex; align-items: center; padding: 12px 24px; color: rgba(255,255,255,0.7); text-decoration: none; font-size: 14px; }
.sidebar-menu li.active a, .sidebar-menu li a:hover { background: rgba(255,255,255,0.05); color: white; }

/* Main Layout */
.main-content { flex-grow: 1; padding: 40px; }
.header-area { margin-bottom: 32px; }
.header-area h1 { font-size: 28px; color: #0f1e3c; font-weight: 600; }
.header-area p { color: #64748b; font-size: 14px; }

/* Two Columns Content Layout */
.grid-container { display: flex; gap: 30px; margin-bottom: 32px; }
.form-column { flex: 1; background: white; border-radius: 16px; padding: 28px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); }
.preview-column { width: 350px; background: white; border-radius: 16px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); display: flex; flex-direction: column; align-items: center; justify-content: flex-start; }

h2 { font-size: 18px; color: #0f1e3c; margin-bottom: 16px; font-weight: 600; }
.form-group { margin-bottom: 18px; }
.form-label { display: block; font-size: 13px; font-weight: 600; color: #0f1e3c; margin-bottom: 6px; }
.form-control { width: 100%; padding: 11px 14px; border: 1.5px solid #e2e8f0; border-radius: 8px; font-size: 14px; outline: none; font-family: inherit; }
textarea.form-control { height: 160px; resize: vertical; }

.placeholder-btn { display: inline-block; padding: 4px 8px; background: #e2e8f0; border-radius: 6px; font-size: 12px; font-weight: 600; color: #0f1e3c; margin-right: 6px; margin-top: 6px; cursor: pointer; border: none; }
.placeholder-btn:hover { background: #cbd5e1; }

.btn { width: 100%; padding: 12px; background: linear-gradient(135deg, #0f1e3c, #1a2f5e); color: white; border: none; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; margin-top: 10px; }
.btn:hover { opacity: 0.9; }

.alert { padding: 12px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; }
.alert-success { background: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
.alert-danger { background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; }

/* Card Image Preview Styling */
.card-preview-box { width: 100%; height: 380px; border: 2px dashed #cbd5e1; border-radius: 12px; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #f8fafc; margin-bottom: 14px; position: relative; }
.card-preview-box img { width: 100%; height: 100%; object-fit: cover; }
.no-image-text { color: #94a3b8; font-size: 13px; text-align: center; padding: 20px; }
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">KADIYETU</div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="create_event.php">➕ Create Event</a></li>
        <li><a href="event_details.php">Event Details</a></li>
        <li><a href="preview.php">Preview</a></li>
        <li><a href="pricing.php">Pricing</a></li>
        <li><a href="upload_guests.php">Upload Guests</a></li>
        <li><a href="send.php">Send</a></li>
        <li><a href="rsvp.php">RSVP</a></li>
        <li><a href="scan.php">Scan</a></li>
        <li><a href="wallet.php">Wallet</a></li>
        <li><a href="account.php">Account</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="header-area">
        <h1>Create Card & Message</h1>
        <p>Sherehe Inayoendelea: <strong><?php echo htmlspecialchars($active_event_name); ?></strong></p>
    </div>

    <?php if($success): ?> <div class="alert alert-success"><?= $success ?></div> <?php endif; ?>
    <?php if($error): ?> <div class="alert alert-danger"><?= $error ?></div> <?php endif; ?>

    <div class="grid-container">
        
        <div class="form-column">
            <h2>Sanifu Mwaliko Wako</h2>
            <form method="POST" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label class="form-label">Pakia Picha ya Kadi (JPG, PNG)</label>
                    <input type="file" name="card_image" class="form-control" accept="image/*">
                    <small style="color: #64748b; font-size: 12px; display:block; margin-top:4px;">Inashauriwa picha ya muundo wa wima (Portrait) kwa muonekano bora kwenye simu.</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Ujumbe wa Mwaliko (Utakaotumwa kwa Njia ya Text/WhatsApp)</label>
                    <textarea name="message_template" id="message_template" class="form-control" placeholder="Mfano: Habari {mgeni}, Tunakukaribisha kwenye sherehe yetu..."><?php echo htmlspecialchars($existing_card['message_template'] ?? ''); ?></textarea>
                    
                    <div style="margin-top: 8px;">
                        <span style="font-size: 12px; color: #475569; display: block; font-weight: 500;">Bofya kuweka alama za kipekee:</span>
                        <button type="button" class="placeholder-btn" onclick="insertAtCursor('{mgeni}')">{mgeni} (Jina la Mgeni)</button>
                        <button type="button" class="placeholder-btn" onclick="insertAtCursor('{meza}')">{meza} (Namba ya Meza)</button>
                    </div>
                </div>

                <button type="submit" class="btn">Hifadhi Kadi na Ujumbe</button>
            </form>
        </div>

        <div class="preview-column">
            <h2>Muonekano wa Kadi</h2>
            <div class="card-preview-box">
                <?php if (!empty($existing_card['card_image'])): ?>
                    <img src="../uploads/cards/<?php echo htmlspecialchars($existing_card['card_image']); ?>" alt="Kadi ya Mwaliko">
                <?php else: ?>
                    <div class="no-image-text">
                        <svg style="width: 36px; height: 36px; color: #94a3b8; margin-bottom: 8px;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375 0 11-.75 0 .375 0 01.75 0z"/></svg>
                        <br>Bado haujapakia picha ya kadi. Picha ikipakiwa itaonekana hapa.
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script>
function insertAtCursor(textToInsert) {
    const txtArea = document.getElementById('message_template');
    const startPos = txtArea.selectionStart;
    const endPos = txtArea.selectionEnd;
    const textBefore = txtArea.value.substring(0, startPos);
    const textAfter  = txtArea.value.substring(endPos, txtArea.value.length);
    
    txtArea.value = textBefore + textToInsert + textAfter;
    txtArea.focus();
    txtArea.selectionStart = startPos + textToInsert.length;
    txtArea.selectionEnd = startPos + textToInsert.length;
}
</script>

</body>
</html>