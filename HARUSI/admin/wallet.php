<?php
// admin/wallet.php
session_start();
require_once __DIR__ . '/../config/database.php';

// Kuchukua taarifa za sasa za Event kutoka kwenye Session
$active_event_id = $_SESSION['current_event_id'] ?? 1; 
$active_event_name = $_SESSION['current_event_name'] ?? 'SAMWEL & OCTAVINA';

$sms_balance = 150; 

// Kupokea muamala uliowekwa na mteja (Majaribio ya kwanza)
$message = '';
$status = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_payment') {
    $ref_id = trim($_POST['transaction_id']);
    $method = $_POST['payment_method'];
    $amount = $_POST['amount'];
    
    if (!empty($ref_id)) {
        // Hapa baadae tutahifadhi kwenye table ya 'payments' kwenye database
        $message = "Muamala wako wa $method ($ref_id) wa kiasi cha TSh $amount umepokelewa na unahakikiwa!";
        $status = "success";
    } else {
        $message = "Tafadhali jaza Namba ya Muamala sahihi!";
        $status = "error";
    }
}

$transactions = [
    [
        'date' => '2026-05-10 14:22',
        'reference' => 'KY-983274',
        'amount' => '10,000 TSh',
        'sms_added' => '350 SMS',
        'method' => 'M-Pesa',
        'status' => 'PAID'
    ],
    [
        'date' => '2026-04-15 09:05',
        'reference' => 'KY-120485',
        'amount' => '5,000 TSh',
        'sms_added' => '150 SMS',
        'method' => 'HaloPesa',
        'status' => 'PAID'
    ]
];
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <title>Wallet & Top Up | Kadiyetu Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'DM Sans', sans-serif; }
        body { background: #f4f6f9; display: flex; color: #0f1e3c; min-height: 100vh; }
        
        .sidebar { width: 260px; background: #0b132b; color: #fff; padding: 20px 0; flex-shrink: 0; }
        .sidebar-brand { font-size: 18px; font-weight: 700; padding: 10px 24px; margin-bottom: 20px; letter-spacing: 1px; }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li a { display: block; padding: 14px 24px; color: #a5b4fc; text-decoration: none; font-size: 13px; font-weight: 600; text-transform: uppercase; }
        .sidebar-menu li.active a { background: rgba(255,255,255,0.08); color: #fff; border-left: 4px solid #3b82f6; }

        .container { flex-grow: 1; padding: 40px; background: #f8fafc; }
        
        .alert { padding: 12px 20px; border-radius: 8px; font-weight: 600; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .event-info h2 { font-size: 24px; font-weight: 700; color: #0f1e3c; }

        .wallet-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 24px; margin-bottom: 30px; }
        
        .balance-card { background: #0f1e3c; color: white; padding: 30px; border-radius: 16px; display: flex; flex-direction: column; justify-content: space-between; position: relative; overflow: hidden; }
        .balance-card span { font-size: 12px; text-transform: uppercase; opacity: 0.7; font-weight: 700; }
        .balance-card h3 { font-size: 42px; font-weight: 700; margin: 15px 0 5px 0; }

        .packages-card { background: white; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; }
        .packages-title { font-size: 15px; font-weight: 700; color: #0f1e3c; margin-bottom: 16px; text-transform: uppercase; }
        
        .bundle-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .bundle-item { border: 1px solid #cbd5e1; border-radius: 10px; padding: 16px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; transition: 0.2s; }
        .bundle-item:hover { border-color: #3b82f6; background: #f8fafc; }
        .bundle-info h4 { font-size: 16px; font-weight: 700; color: #0f1e3c; }
        .bundle-info p { font-size: 12px; color: #64748b; margin-top: 2px; }
        .btn-buy { background: #3b82f6; color: white; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; }

        .card-table { background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 24px; }
        .card-title { font-size: 15px; font-weight: 700; margin-bottom: 20px; color: #0f1e3c; text-transform: uppercase; }
        
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; padding: 12px 16px; border-bottom: 2px solid #edf2f7; }
        .data-table td { padding: 14px 16px; font-size: 13px; color: #334155; border-bottom: 1px solid #f1f5f9; }
        
        .badge-status { font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 4px; }
        .status-paid { background: #d1fae5; color: #065f46; }

        /* Modal Design */
        .modal { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.4); justify-content: center; align-items: center; z-index: 1000; }
        .modal-body { background: white; padding: 24px; border-radius: 16px; width: 100%; max-width: 450px; }
        .method-select-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 15px 0; }
        
        .method-btn { padding: 12px; border: 2px solid #cbd5e1; border-radius: 8px; text-align: center; cursor: pointer; font-weight: 700; font-size: 14px; transition: 0.2s; }
        .method-btn.mpesa { color: #e11d48; } /* M-pesa Red-ish */
        .method-btn.halopesa { color: #ea580c; } /* HaloPesa Orange */
        .method-btn.selected { border-color: #0f1e3c; background: #f1f5f9; }

        .pay-instructions { background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px; border-radius: 8px; font-size: 12px; margin-bottom: 15px; display: none; line-height: 1.5; }
        .form-ctrl { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; margin-top: 5px; font-size: 13px; outline: none; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand">KADIYETU</div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="event_details.php">Event Details</a></li>
            <li><a href="preview.php">Preview</a></li>
            <li><a href="templates.php">Templates</a></li>
            <li><a href="upload_guests.php">Upload Guests</a></li>
            <li><a href="send.php">Send</a></li>
            <li><a href="rsvp.php">RSVP</a></li>
            <li><a href="scan.php">Scan</a></li>
            <li class="active"><a href="wallet.php">Wallet</a></li>
        </ul>
    </div>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $status ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <div class="top-header">
            <div class="event-info">
                <h2>My Wallet</h2>
                <p>Salio la SMS kwa ajili ya: <strong><?= htmlspecialchars($active_event_name) ?></strong></p>
            </div>
        </div>

        <div class="wallet-grid">
            <div class="balance-card">
                <div>
                    <span>SMS Balance</span>
                    <h3><?= $sms_balance ?></h3>
                </div>
                <p>Inatumika kutuma mialiko ya SMS.</p>
            </div>

            <div class="packages-card">
                <div class="packages-title">Ongeza Salio la SMS (Top Up)</div>
                <div class="bundle-grid">
                    <div class="bundle-item" onclick="openPaymentModal(5000, 150)">
                        <div class="bundle-info">
                            <h4>150 SMS</h4>
                            <p>Bei: 5,000 TSh</p>
                        </div>
                        <button class="btn-buy">NUNUA</button>
                    </div>

                    <div class="bundle-item" onclick="openPaymentModal(10000, 350)">
                        <div class="bundle-info">
                            <h4>350 SMS</h4>
                            <p>Bei: 10,000 TSh</p>
                        </div>
                        <button class="btn-buy">NUNUA</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-table">
            <div class="card-title">Kumbukumbu za Malipo (Transaction History)</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tarehe</th>
                        <th>Namba ya Muamala</th>
                        <th>Mtandao</th>
                        <th>Kiasi</th>
                        <th>SMS Zilizoongezwa</th>
                        <th>Hali</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td><?= $tx['date'] ?></td>
                            <td style="font-weight: 700; color: #0f1e3c;"><?= $tx['reference'] ?></td>
                            <td><strong><?= $tx['method'] ?></strong></td>
                            <td><strong><?= $tx['amount'] ?></strong></td>
                            <td style="color: #10b981; font-weight: 600;">+<?= $tx['sms_added'] ?></td>
                            <td><span class="badge-status status-paid"><?= $tx['status'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal" id="payModal">
        <div class="modal-body">
            <div style="font-size: 16px; font-weight: 700; color: #0f1e3c;">Lipia Kifurushi cha SMS</div>
            <p id="modalSubTitle" style="font-size: 13px; color: #64748b; margin-top: 4px;"></p>
            
            <div style="font-size: 12px; font-weight: 700; color: #64748b; margin-top: 15px;">Chagua Mtandao wa Malipo:</div>
            <div class="method-select-grid">
                <div class="method-btn mpesa" id="btnMpesa" onclick="selectMethod('M-Pesa')">🔴 M-Pesa</div>
                <div class="method-btn halopesa" id="btnHalopesa" onclick="selectMethod('HaloPesa')">🟠 HaloPesa</div>
            </div>

            <div class="pay-instructions" id="instMpesa">
                <strong>Jinsi ya Kulipa kwa Vodacom M-Pesa:</strong><br>
                1. Piga *150*00#<br>
                2. Chagua 4 (Lipa kwa M-Pesa)<br>
                3. Chagua 4 ( kwenda Lipa Namba )<br>
                4. Weka Lipa Namba: <strong>556677</strong> (Kadiyetu)<br>
                5. Weka Kiasi: <strong class="payable-amount"></strong> TSh
            </div>

            <div class="pay-instructions" id="instHalopesa">
                <strong>Jinsi ya Kulipa kwa Halotel HaloPesa:</strong><br>
                1. Piga *150*88#<br>
                2. Chagua 4 (Lipa kwa HaloPesa)<br>
                3. Weka Lipa Namba: <strong>889900</strong> (Kadiyetu)<br>
                4. Weka Kiasi: <strong class="payable-amount"></strong> TSh
            </div>

            <form method="POST" action="wallet.php" id="payForm" style="display: none;">
                <input type="hidden" name="action" value="submit_payment">
                <input type="hidden" name="payment_method" id="formMethod">
                <input type="hidden" name="amount" id="formAmount">
                
                <label style="font-size:12px; font-weight:700; color:#64748b;">Ingiza Namba ya Muamala (Transaction ID):</label>
                <input type="text" name="transaction_id" class="form-ctrl" placeholder="Mf. 5G73HD82KS" required>
                
                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 15px;">
                    <button type="button" style="background: #e2e8f0; color: #475569; border:none; padding: 8px 14px; border-radius: 6px; font-weight:600; cursor:pointer;" onclick="closeModal()">Funga</button>
                    <button type="submit" style="background: #0f1e3c; color: white; border:none; padding: 8px 14px; border-radius: 6px; font-weight:600; cursor:pointer;">Kamilisha Malipo</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentAmount = 0;

        function openPaymentModal(amount, sms) {
            currentAmount = amount;
            document.getElementById('modalSubTitle').innerText = "Unanunua SMS " + sms + " kwa TSh " + amount.toLocaleString();
            
            // Weka kiasi kwenye maelekezo yote mawili
            let amtSpans = document.getElementsByClassName('payable-amount');
            for(let span of amtSpans) { span.innerText = amount.toLocaleString(); }
            
            document.getElementById('formAmount').value = amount;
            document.getElementById('payModal').style.display = 'flex';
        }

        function selectMethod(method) {
            document.getElementById('btnMpesa').classList.remove('selected');
            document.getElementById('btnHalopesa').classList.remove('selected');
            document.getElementById('instMpesa').style.display = 'none';
            document.getElementById('instHalopesa').style.display = 'none';
            
            document.getElementById('formMethod').value = method;
            document.getElementById('payForm').style.display = 'block';

            if(method === 'M-Pesa') {
                document.getElementById('btnMpesa').classList.add('selected');
                document.getElementById('instMpesa').style.display = 'block';
            } else if(method === 'HaloPesa') {
                document.getElementById('btnHalopesa').classList.add('selected');
                document.getElementById('instHalopesa').style.display = 'block';
            }
        }

        function closeModal() {
            document.getElementById('payModal').style.display = 'none';
            document.getElementById('payForm').style.display = 'none';
            document.getElementById('btnMpesa').classList.remove('selected');
            document.getElementById('btnHalopesa').classList.remove('selected');
            document.getElementById('instMpesa').style.display = 'none';
            document.getElementById('instHalopesa').style.display = 'none';
        }
    </script>
</body>
</html>