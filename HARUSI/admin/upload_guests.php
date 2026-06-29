<?php
// admin/upload_guests.php
session_start();
require_once __DIR__ . '/../config/database.php';

// ==========================================
// A. KIPENGELE CHA KUPAKUA TEMPLATE (DOWNLOAD SAMPLE)
// ==========================================
if (isset($_GET['download_template'])) {
    if (ob_get_length()) ob_end_clean();
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=kadiyetu_guests_template.csv');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['guest_name', 'phone_number', 'guest_type']);
    fputcsv($output, ['Wilson Kasunga', '255620363748', 'SINGLE']);
    fputcsv($output, ['Bwana na Bibi Juma', '255712345678', 'KADI']);
    
    fclose($output);
    exit;
}

// Kuchukua taarifa za sasa za Event kutoka kwenye Session
$active_event_id = $_SESSION['current_event_id'] ?? 0;

if ($active_event_id == 0) {
    header('Location: dashboard.php');
    exit;
}

// Vuta taarifa za Sherehe Amilifu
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

$message = '';
$status = '';

// ==========================================
// 1. KUSHUGHULIKIA ADD GUEST (SINGLE)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_single') {
    $name = trim($_POST['guest_name']);
    $phone = trim($_POST['phone_number']);
    $type = $_POST['guest_type'] ?? 'SINGLE'; 
    
    if (!empty($name) && !empty($phone)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO guests (event_id, guest_name, phone_number, guest_type) VALUES (?, ?, ?, ?)");
            $stmt->execute([$active_event_id, $name, $phone, $type]);
            
            $message = "Mualikwa '$name' ameongezwa kikamilifu!";
            $status = "success";
        } catch (Exception $e) {
            $message = "Hitilafu ya Usajili: " . $e->getMessage();
            $status = "error";
        }
    } else {
        $message = "Tafadhali jaza jina na namba ya simu!";
        $status = "error";
    }
}

// ==========================================
// 2. KUSHUGHULIKIA BULK UPLOAD (CSV)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_upload') {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        $filename = $_FILES['csv_file']['tmp_name'];
        $file = fopen($filename, "r");
        
        // Kuruka mstari wa kwanza wa vichwa vya habari (Header)
        fgetcsv($file); 
        
        $inserted_count = 0;
        try {
            $pdo->beginTransaction();

            while (($row = fgetcsv($file, 1000, ",")) !== FALSE) {
                if (empty($row[0])) continue; 
                
                $g_name = trim($row[0]);
                $g_phone = trim($row[1] ?? '');
                $g_type = strtoupper(trim($row[2] ?? 'SINGLE'));
                
                if (!in_array($g_type, ['SINGLE', 'KADI'])) {
                    $g_type = 'SINGLE';
                }
                
                $stmt = $pdo->prepare("INSERT INTO guests (event_id, guest_name, phone_number, guest_type) VALUES (?, ?, ?, ?)");
                $stmt->execute([$active_event_id, $g_name, $g_phone, $g_type]);
                $inserted_count++;
            }
            
            $pdo->commit();
            $message = "Wageni $inserted_count wamepakiwa kwa mafanikio kutoka kwenye faili!";
            $status = "success";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Hitilafu ya kupakia faili: " . $e->getMessage();
            $status = "error";
        }
        fclose($file);
    } else {
        $message = "Tafadhali chagua faili sahihi la CSV!";
        $status = "error";
    }
}

// ==========================================
// 3. KUFUTA MGENI
// ==========================================
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $pdo->prepare("DELETE FROM guests WHERE id = ? AND event_id = ?");
    $stmt->execute([$delete_id, $active_event_id]);
    header("Location: upload_guests.php");
    exit;
}

// ==========================================
// 4. DATA FILTERS & SEARCH
// ==========================================
$filter = $_GET['filter'] ?? 'ALL';
$search = $_GET['search'] ?? '';

// Takwimu za Juu
$stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ?");
$stmt->execute([$active_event_id]);
$total_guests = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ? AND guest_type = 'SINGLE'");
$stmt->execute([$active_event_id]);
$total_single = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM guests WHERE event_id = ? AND guest_type = 'KADI'");
$stmt->execute([$active_event_id]);
$total_kadi = $stmt->fetchColumn();

// Kuandaa Query kuu ya kuonyesha jedwali
$query = "SELECT * FROM guests WHERE event_id = ?";
$params = [$active_event_id];

if ($filter === 'SINGLE') {
    $query .= " AND guest_type = 'SINGLE'";
} elseif ($filter === 'KADI') {
    $query .= " AND guest_type = 'KADI'";
}

if (!empty($search)) {
    $query .= " AND (guest_name LIKE ? OR phone_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$guests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Upload Guests | Kadiyetu Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; background: #f4f6f9; display: flex; color: #0f1e3c; min-height: 100vh; }
        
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

        /* Main Container Area */
        .container { flex-grow: 1; padding: 40px; background: #f8fafc; }
        
        .alert { padding: 12px 20px; border-radius: 8px; font-weight: 600; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .event-info h2 { font-size: 24px; font-weight: 700; color: #0f1e3c; }
        .event-info p { font-size: 13px; color: #64748b; margin-top: 4px; text-transform: uppercase; font-weight: 600; }
        
        .stats-container { display: flex; background: #0f1e3c; color: white; border-radius: 10px; overflow: hidden; }
        .stat-item { padding: 10px 20px; text-align: center; border-right: 1px solid rgba(255,255,255,0.1); min-width: 85px; }
        .stat-item:last-child { border-right: none; background: #1d4ed8; }
        .stat-item span { display: block; font-size: 9px; text-transform: uppercase; opacity: 0.8; font-weight: 700; }
        .stat-item strong { display: block; font-size: 18px; font-weight: 700; margin-top: 2px; }

        .action-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .action-btn { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px; text-align: center; font-weight: 700; font-size: 13px; color: #0f1e3c; cursor: pointer; text-transform: uppercase; display: flex; align-items: center; justify-content: center; gap: 8px; transition: 0.2s; }
        .action-btn:hover { background: #f8fafc; border-color: #0f1e3c; }

        .card-table { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 24px; }
        
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 15px; }
        .filter-tabs { display: flex; gap: 8px; align-items: center; }
        .filter-lbl { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; }
        .tab-link { background: #f1f5f9; text-decoration: none; font-size: 12px; font-weight: 700; color: #475569; padding: 6px 14px; border-radius: 6px; }
        .tab-link.active { background: #0f1e3c; color: #fff; }
        
        .search-box { display: flex; gap: 10px; align-items: center; }
        .input-search { padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; outline: none; }
        .btn-export { background: #10b981; color: white; padding: 8px 14px; border-radius: 6px; font-size: 13px; font-weight: 700; text-decoration: none; border: none; cursor: pointer; }

        .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; text-align: left; }
        .data-table th { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; padding: 12px 16px; border-bottom: 2px solid #edf2f7; }
        .data-table td { padding: 14px 16px; font-size: 13px; color: #334155; font-weight: 500; border-bottom: 1px solid #f1f5f9; }
        
        .badge { font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 4px; text-transform: uppercase; }
        .badge-single { background: #e0f2fe; color: #0369a1; }
        .badge-kadi { background: #ccfbf1; color: #0f766e; }
        .badge-done { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; padding: 2px 6px; }

        .btn-view { background: none; border: 1px solid #cbd5e1; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer; color: #475569; }
        .action-icons a { text-decoration: none; margin-left: 10px; font-size: 15px; }

        /* Modal styling */
        .modal { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.4); justify-content: center; align-items: center; z-index: 1000; }
        .modal-body { background: white; padding: 24px; border-radius: 12px; width: 100%; max-width: 400px; }
        .modal-title { font-size: 16px; font-weight: 700; margin-bottom: 15px; color: #0f1e3c; }
        .form-ctrl { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 12px; font-size: 13px; outline: none; }
        .modal-buttons { display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px; }
        .btn-close { background: #e2e8f0; color: #475569; border:none; padding: 8px 14px; border-radius: 6px; font-weight:600; cursor:pointer; }
        .btn-save { background: #0f1e3c; color: white; border:none; padding: 8px 14px; border-radius: 6px; font-weight:600; cursor:pointer; }
        
        .download-sample-link { display: inline-block; margin-bottom: 15px; font-size: 12px; font-weight: 700; color: #1d4ed8; text-decoration: none; background: #eff6ff; padding: 8px 12px; border-radius: 6px; border: 1px dashed #bfdbfe; width: 100%; text-align: center; }
        .download-sample-link:hover { background: #dbeafe; }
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
            <li class="active"><a href="upload_guests.php">Upload Guests</a></li>
            <li><a href="send.php">Send</a></li>
            <li><a href="rsvp.php">RSVP</a></li>
            <li><a href="scan.php">Scan</a></li>
            <li><a href="settings.php">Settings</a></li>
        </ul>
    </div>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $status ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="top-header">
            <div class="event-info">
                <h2>Upload Guests</h2>
                <p><?= htmlspecialchars($active_event_name) ?> (<?= htmlspecialchars($active_event_category) ?>)</p>
            </div>
            
            <div class="stats-container">
                <div class="stat-item">
                    <span>Uploads</span>
                    <strong><?= $total_guests ?></strong>
                </div>
                <div class="stat-item">
                    <span>Guests</span>
                    <strong><?= $total_guests ?></strong>
                </div>
                <div class="stat-item">
                    <span>Credit</span>
                    <strong>2</strong>
                </div>
            </div>
        </div>

        <div class="action-row">
            <div class="action-btn" onclick="openSingleModal()">➕ Add Guest</div>
            <div class="action-btn" onclick="openBulkModal()">📥 Bulk Upload</div>
        </div>

        <div class="card-table">
            <div class="toolbar">
                <div class="filter-tabs">
                    <span class="filter-lbl">Filters:</span>
                    <a href="upload_guests.php?filter=SINGLE" class="tab-link <?= $filter==='SINGLE'?'active':'' ?>">Single (<?= $total_single ?>)</a>
                    <a href="upload_guests.php?filter=KADI" class="tab-link <?= $filter==='KADI'?'active':'' ?>">Kadi (<?= $total_kadi ?>)</a>
                    <a href="upload_guests.php?filter=ALL" class="tab-link <?= $filter==='ALL'?'active':'' ?>">All (<?= $total_guests ?>)</a>
                </div>
                
                <div class="search-box">
                    <form method="GET" action="upload_guests.php" style="display: flex; gap: 8px;">
                        <input type="hidden" name="filter" value="<?= $filter ?>">
                        <input type="text" name="search" class="input-search" placeholder="Search guests..." value="<?= htmlspecialchars($search) ?>">
                    </form>
                    <button class="btn-export">📥 Export</button>
                </div>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Image</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($guests) > 0): ?>
                        <?php foreach ($guests as $g): ?>
                            <tr>
                                <td style="color:#0f1e3c; font-weight:700;"><?= htmlspecialchars($g['guest_name']) ?></td>
                                <td><?= htmlspecialchars($g['phone_number']) ?></td>
                                <td>
                                    <span class="badge badge-<?= strtolower($g['guest_type']) ?>">
                                        <?= htmlspecialchars($g['guest_type']) ?>
                                    </span>
                                </td>
                                <td><span class="badge-done">✓ DONE</span></td>
                                <td><button class="btn-view">👁️ VIEW</button></td>
                                <td class="action-icons">
                                    <a href="upload_guests.php?delete_id=<?= $g['id'] ?>" onclick="return confirm('Je una uhakika unataka kumfuta mgeni huyu?')" style="color:#ef4444;">🗑️</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center; padding:40px; color:#94a3b8;">Hakuna wageni waliopatikana kwa sasa.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal" id="singleModal">
        <div class="modal-body">
            <div class="modal-title">Ongeza Mualikwa Mpya</div>
            <form method="POST" action="upload_guests.php">
                <input type="hidden" name="action" value="add_single">
                
                <label style="font-size:12px; font-weight:700; color:#64748b; display:block; margin-bottom:5px;">Jina la Mgeni</label>
                <input type="text" name="guest_name" class="form-ctrl" placeholder="Mf. JOSE MANGALACHUMA" required>
                
                <label style="font-size:12px; font-weight:700; color:#64748b; display:block; margin-bottom:5px;">Namba ya Simu</label>
                <input type="text" name="phone_number" class="form-ctrl" placeholder="Mf. 255623276805" required>
                
                <label style="font-size:12px; font-weight:700; color:#64748b; display:block; margin-bottom:5px;">Aina ya Mwaliko</label>
                <select name="guest_type" class="form-ctrl">
                    <option value="SINGLE">SINGLE</option>
                    <option value="KADI">KADI</option>
                </select>
                
                <div class="modal-buttons">
                    <button type="button" class="btn-close" onclick="closeSingleModal()">Ghairi</button>
                    <button type="submit" class="btn-save">Hifadhi</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="bulkModal">
        <div class="modal-body">
            <div class="modal-title">Bulk Upload (CSV)</div>
            
            <a href="upload_guests.php?download_template=1" class="download-sample-link">📥 Pakua Faili la Mfano (Download Template Excel/CSV)</a>
            
            <p style="font-size:11px; color:#64748b; margin-bottom:15px; line-height: 1.4;">Pakua faili hapo juu, lijaze majina kisha hifadhi kama CSV na ulipandishe hapa chini:</p>
            
            <form method="POST" action="upload_guests.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="bulk_upload">
                <input type="file" name="csv_file" accept=".csv" class="form-ctrl" required>
                <div class="modal-buttons">
                    <button type="button" class="btn-close" onclick="closeBulkModal()">Ghairi</button>
                    <button type="submit" class="btn-save" style="background:#10b981;">Anza Kupakia</button>
                </div>
            </form>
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

    function openSingleModal() { document.getElementById('singleModal').style.display = 'flex'; }
    function closeSingleModal() { document.getElementById('singleModal').style.display = 'none'; }
    function openBulkModal() { document.getElementById('bulkModal').style.display = 'flex'; }
    function closeBulkModal() { document.getElementById('bulkModal').style.display = 'none'; }
    window.onclick = function(e) { if (e.target.classList.contains('modal')) { e.target.style.display = 'none'; } }
    </script>
</body>
</html>