<?php
require_once '../includes/auth.php';
require_once '../includes/db_connect.php';

ini_set('display_errors', '0');
header('Content-Type: application/json');

$send = function($p, $c=200){ http_response_code($c); if (ob_get_length()) { @ob_clean(); } echo json_encode($p); exit(); };

if (!isLoggedIn()) { $send(['success'=>false,'error'=>'Not logged in'],401); }

$userId = getUserId();
$contactId = isset($_POST['contact_id']) ? intval($_POST['contact_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : 'hide';

if (!$contactId) { $send(['success'=>false,'error'=>'Invalid contact'],400); }

if ($action === 'unhide') {
    $stmt = $conn->prepare('DELETE FROM chat_hidden_contacts WHERE user_id = ? AND hidden_user_id = ?');
    $stmt->bind_param('ii', $userId, $contactId);
    $stmt->execute();
    $send(['success'=>true, 'unhidden'=>true]);
}

// hide
$stmt = $conn->prepare('INSERT INTO chat_hidden_contacts (user_id, hidden_user_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE hidden_user_id = VALUES(hidden_user_id)');
$stmt->bind_param('ii', $userId, $contactId);
$stmt->execute();
$send(['success'=>true]);
?>


