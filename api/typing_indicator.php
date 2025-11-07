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
$action = isset($_GET['action']) ? $_GET['action'] : ''; // 'start' or 'stop'

// Validate input
if (!$recipient_id || !in_array($action, ['start', 'stop'])) {
    $sendJson(['success' => false, 'error' => 'Invalid input'], 400);
}

// Store typing status in session
if (!isset($_SESSION['typing_status'])) {
    $_SESSION['typing_status'] = [];
}

if ($action === 'start') {
    $_SESSION['typing_status'][$recipient_id] = time();
} else {
    unset($_SESSION['typing_status'][$recipient_id]);
}

$sendJson(['success' => true]);
?>