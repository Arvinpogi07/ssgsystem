<?php
session_start();
require_once '../includes/auth.php';

// Ensure clean JSON output
header('Content-Type: application/json');

$sendJson = function(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    if (ob_get_length()) { @ob_clean(); }
    echo json_encode($payload);
    exit();
};

// Check if user is logged in
if (!isLoggedIn()) {
    $sendJson(['success' => false, 'error' => 'Not logged in'], 401);
}

$user_id = getUserId();
$recipient_id = isset($_GET['recipient_id']) ? intval($_GET['recipient_id']) : 0;

// Validate input
if (!$recipient_id) {
    $sendJson(['success' => false, 'error' => 'Invalid recipient'], 400);
}

// Check if recipient is typing (typing status should be less than 5 seconds old)
$is_typing = false;
// Fix: Check for the recipient typing status, not the current user
if (isset($_SESSION['typing_status']) && isset($_SESSION['typing_status'][$recipient_id])) {
    $typing_time = $_SESSION['typing_status'][$recipient_id];
    if (time() - $typing_time < 5) { // 5 seconds timeout
        $is_typing = true;
    } else {
        // Expire old typing status
        unset($_SESSION['typing_status'][$recipient_id]);
    }
}

$sendJson(['success' => true, 'is_typing' => $is_typing]);
?>