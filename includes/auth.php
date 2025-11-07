<?php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Initialize user reputation if not exists
function initializeUserReputation($conn, $user_id) {
    // Check if user reputation record exists
    $check_stmt = $conn->prepare("SELECT id FROM user_reputation WHERE user_id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Create reputation record
        $insert_stmt = $conn->prepare("INSERT INTO user_reputation (user_id, reputation_points) VALUES (?, 0)");
        $insert_stmt->bind_param("i", $user_id);
        $insert_stmt->execute();
    }
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Get current user role
function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

// Get current user ID
function getUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

// Get current user name
function getUserName() {
    return isset($_SESSION['first_name']) ? $_SESSION['first_name'] . ' ' . $_SESSION['last_name'] : null;
}

// Redirect to login if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Redirect if user doesn't have required role
function requireRole($requiredRole) {
    if (getUserRole() !== $requiredRole) {
        // Redirect to appropriate dashboard based on role
        switch(getUserRole()) {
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
            case 'co_adviser':
                header("Location: modules/adviser/dashboard.php");
                break;
            case 'ssg':
                header("Location: modules/ssg/dashboard.php");
                break;
            case 'student':
                header("Location: modules/student/dashboard.php");
                break;
            default:
                header("Location: login.php");
        }
        exit();
    }
}

// Check if user has one of the allowed roles
function requireAnyRole($allowedRoles) {
    if (!in_array(getUserRole(), $allowedRoles)) {
        // Redirect to appropriate dashboard based on role
        switch(getUserRole()) {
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
            case 'co_adviser':
                header("Location: modules/adviser/dashboard.php");
                break;
            case 'ssg':
                header("Location: modules/ssg/dashboard.php");
                break;
            case 'student':
                header("Location: modules/student/dashboard.php");
                break;
            default:
                header("Location: login.php");
        }
        exit();
    }
}

// Logout function
function logout() {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>