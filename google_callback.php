<?php
// Add debugging at the very top
error_log("Google callback accessed at: " . date('Y-m-d H:i:s'));
error_log("Request URI: " . ($_SERVER['REQUEST_URI'] ?? 'Not set'));
error_log("HTTP Host: " . ($_SERVER['HTTP_HOST'] ?? 'Not set'));

require_once 'includes/db_connect.php';
require_once 'includes/google_auth.php';

session_start();

// Check if Google OAuth is configured
if (!isGoogleAuthConfigured()) {
    error_log("Google OAuth not configured");
    die("Google OAuth is not configured. Please set up Google Client ID and Secret in includes/google_auth.php");
}

// Check if authorization code is present
if (!isset($_GET['code'])) {
    error_log("No authorization code received");
    // If no code, redirect to login with error
    header("Location: login.php?error=google_auth_failed");
    exit();
}

error_log("Authorization code received: " . $_GET['code']);

// Exchange authorization code for access token
$token_data = getGoogleAccessToken($_GET['code']);

if (isset($token_data['error'])) {
    // Log the error for debugging
    error_log("Google OAuth Error: " . print_r($token_data, true));
    header("Location: login.php?error=google_auth_failed");
    exit();
}

error_log("Access token obtained successfully");

// Get user info from Google
$user_info = getGoogleUserInfo($token_data['access_token']);

if (!$user_info || isset($user_info['error'])) {
    // Log the error for debugging
    error_log("Google User Info Error: " . print_r($user_info, true));
    header("Location: login.php?error=google_user_info_failed");
    exit();
}

error_log("User info obtained: " . print_r($user_info, true));

// Check if user exists by Google ID first
$user = getUserByGoogleId($conn, $user_info['id']);

if ($user) {
    error_log("User exists by Google ID, logging in");
    // User exists by Google ID, log them in
    // Login successful
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['google_user'] = true;
    
    // Redirect based on role
    switch ($user['role']) {
        case 'admin':
            header("Location: modules/admin/dashboard.php");
            break;
        case 'sas':
            header("Location: modules/sas/dashboard.php");
            break;
        case 'campus_director':
            header("Location: modules/campus_director/dashboard.php");
            break;
        case 'adviser':
            header("Location: modules/adviser/dashboard.php");
            break;
        case 'co_adviser':
            header("Location: modules/co_adviser/dashboard.php");
            break;
        case 'ssg':
            header("Location: modules/ssg/dashboard.php");
            break;
        case 'student':
            header("Location: modules/student/dashboard.php");
            break;
        case 'federation_admin':
            header("Location: modules/federation_admin/dashboard.php");
            break;
        default:
            header("Location: index.php");
    }
    exit();
} else {
    error_log("User does not exist by Google ID, checking by email");
    // Check if user exists by email
    $stmt = $conn->prepare("SELECT id, username, first_name, last_name, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $user_info['email']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        error_log("User exists by email, updating with Google ID");
        // User exists by email, update with Google ID and log them in
        $user = $result->fetch_assoc();
        
        // Update the user with Google ID
        $update_stmt = $conn->prepare("UPDATE users SET google_id = ? WHERE email = ?");
        $update_stmt->bind_param("ss", $user_info['id'], $user_info['email']);
        $update_stmt->execute();
        
        // Login successful
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['google_user'] = true;
        
        // Redirect based on role
        switch ($user['role']) {
            case 'admin':
                header("Location: modules/admin/dashboard.php");
                break;
            case 'sas':
                header("Location: modules/sas/dashboard.php");
                break;
            case 'campus_director':
                header("Location: modules/campus_director/dashboard.php");
                break;
            case 'adviser':
                header("Location: modules/adviser/dashboard.php");
                break;
            case 'co_adviser':
                header("Location: modules/co_adviser/dashboard.php");
                break;
            case 'ssg':
                header("Location: modules/ssg/dashboard.php");
                break;
            case 'student':
                header("Location: modules/student/dashboard.php");
                break;
            case 'federation_admin':
                header("Location: modules/federation_admin/dashboard.php");
                break;
            default:
                header("Location: index.php");
        }
        exit();
    } else {
        error_log("New user, redirecting to registration");
        // User doesn't exist, redirect to registration with Google data
        $_SESSION['google_registration_data'] = [
            'email' => $user_info['email'],
            'first_name' => $user_info['given_name'] ?? '',
            'last_name' => $user_info['family_name'] ?? '',
            'google_id' => $user_info['id'] ?? ''
        ];
        
        // Redirect to registration form - using absolute path to avoid issues
        header("Location: http://localhost/register.php");
        exit();
    }
}
?>