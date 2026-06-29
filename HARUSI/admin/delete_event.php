<?php
// admin/delete_event.php
session_start();
require_once __DIR__ . '/../config/database.php';

// Hakikisha ombi linakuja kwa njia ya POST kwa usalama wa database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_id'])) {
    $event_id = intval($_POST['event_id']);
    
    try {
        // 1. Futa sherehe kutoka kwenye database (Hii itafuta na wageni wake wote kutokana na Foreign Key Cascade)
        $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
        $stmt->execute([$event_id]);
        
        // 2. Leta sherehe zilizobaki ili tuweke sherehe nyingine amilifu (Active)
        $stmt_check = $pdo->query("SELECT id, event_name, event_category FROM events ORDER BY id DESC LIMIT 1");
        $next_event = $stmt_check->fetch();
        
        if ($next_event) {
            // Kama kuna sherehe nyingine iliyobaki, iweke kuwa active
            $_SESSION['current_event_id']       = $next_event['id'];
            $_SESSION['current_event_name']     = $next_event['event_name'];
            $_SESSION['current_event_category'] = $next_event['event_category'];
        } else {
            // Kama hakuna kabisa sherehe iliyobaki kwenye mfumo, safisha session zote
            unset($_SESSION['current_event_id']);
            unset($_SESSION['current_event_name']);
            unset($_SESSION['current_event_category']);
        }
        
        echo "<script>alert('Sherehe imefutwa kikamilifu!'); window.location.href='dashboard.php';</script>";
        exit;
        
    } catch (Exception $e) {
        echo "<script>alert('Imeshindikana kufuta sherehe: " . $e->getMessage() . "'); window.location.href='dashboard.php';</script>";
        exit;
    }
} else {
    // Kama mtu akijaribu kuingia kwenye hili faili bila kubonyeza kitufe, mrudishe dashboard
    header("Location: dashboard.php");
    exit;
}