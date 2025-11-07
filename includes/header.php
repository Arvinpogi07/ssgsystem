<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'forum_functions.php';
// Load local environment (e.g., OPENAI_API_KEY) if present
@require_once __DIR__ . '/env.php';

// Ensure user is logged in
requireLogin();

// Get user info
$user_id = getUserId();
$username = $_SESSION['username'];
$first_name = $_SESSION['first_name'];
$last_name = $_SESSION['last_name'];
$role = getUserRole();
$full_name = $first_name . ' ' . $last_name;

// Get user profile picture
$user_stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user_data = $user_result->fetch_assoc();
$profile_picture = $user_data['profile_picture'] ?? null;

// Determine the correct dashboard path based on user role
// Always use the absolute path from the modules directory
$dashboard_path = "../{$role}/dashboard.php";

// If we're already in the user's module directory, use relative path
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
if ($current_dir === $role) {
    $dashboard_path = "dashboard.php";
} else if ($current_dir === 'reports') {
    $dashboard_path = "../{$role}/dashboard.php";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OMSC SSG - <?php echo ucfirst(str_replace('_', ' ', basename(dirname($_SERVER['PHP_SELF'])))); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 56px; /* Adjust for fixed navbar */
        }
        .sidebar {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            min-height: calc(100vh - 56px);
            position: fixed;
            top: 56px;
            bottom: 0;
            left: 0;
            z-index: 100;
            transition: transform 0.3s ease-in-out;
            width: 250px;
            transform: translateX(-100%);
        }
        
        .sidebar.show {
            transform: translateX(0);
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            margin: 5px 0;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: .5rem;
            position: relative;
            transition: background-color .15s ease, color .15s ease, transform .15s ease;
        }
        .sidebar .nav-link .me-2 { opacity: .95; }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.12);
            transform: translateX(2px);
        }
        .sidebar .nav-link.active {
            color: #111827;
            background: linear-gradient(90deg, #ffffff 0%, rgba(255,255,255,.96) 75%, rgba(255,255,255,.15) 100%);
            box-shadow: 0 4px 12px rgba(0,0,0,.15);
        }
        .sidebar .nav-link.active i { color: #6a11cb; }
        .sidebar .section-title {
            text-transform: uppercase;
            letter-spacing: .08em;
            font-size: .72rem;
            color: rgba(255,255,255,.75);
            margin: 18px 0 6px;
        }
        .brand {
            text-shadow: 0 6px 20px rgba(0,0,0,.25);
        }
        .main-content {
            padding: 20px;
            margin-left: 0;
            transition: margin-left 0.3s ease-in-out;
        }
        
        .main-content.sidebar-open {
            margin-left: 250px;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            border: 1px solid rgba(0, 0, 0, 0.125);
        }
        .status-badge {
            font-size: 0.8em;
        }
        .pending { background-color: #fff3cd; color: #856404; }
        .approved { background-color: #d4edda; color: #155724; }
        .returned { background-color: #f8d7da; color: #721c24; }
        
        /* Profile picture in header */
        .header-profile-img {
            width: 30px;
            height: 30px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        
        /* Hamburger menu */
        /* The hamburger menu is already implemented and working */
        .hamburger-menu {
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1050;
            background: #6a11cb;
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        /* Overlay for mobile */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 99;
            display: none;
        }
        
        .sidebar-overlay.show {
            display: block;
        }
        
        /* Navbar styles */
        .top-navbar {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1040;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        /* Adjust for larger screens */
        @media (min-width: 768px) {
            .sidebar {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 250px;
            }
            
            .hamburger-menu {
                display: none;
            }
            
            .sidebar-overlay {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <!-- Top Navbar -->
    <nav class="navbar top-navbar">
        <div class="container-fluid">
            <button class="hamburger-menu" id="hamburgerToggle">
                <i class="fas fa-bars"></i>
            </button>
            <a class="navbar-brand text-white" href="#">
                <i class="fas fa-graduation-cap"></i> OMSC SSG
            </a>
            <div class="d-flex align-items-center">
                <?php if (!empty($profile_picture)): ?>
                    <img src="../../<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile" class="rounded-circle me-2 header-profile-img">
                <?php else: ?>
                    <div class="rounded-circle bg-light me-2 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                        <span class="text-dark" style="font-size: 0.8rem;"><?php echo strtoupper(substr($first_name, 0, 1)); ?></span>
                    </div>
                <?php endif; ?>
                <span class="navbar-text text-white me-3">
                    Welcome, <?php echo $first_name; ?>
                </span>
                <a href="../../logout.php" class="btn btn-sm btn-outline-light">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>
    
    <!-- Sidebar Overlay (for mobile) -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <!-- Sidebar Navigation -->
    <nav class="sidebar" id="sidebar">
        <div class="position-sticky pt-3">
            <div class="text-center mb-4">
                <h4 class="brand"><i class="fas fa-graduation-cap"></i> OMSC SSG</h4>
                <p class="small mb-0"><?php echo $full_name; ?></p>
                <span class="badge bg-light text-dark"><?php echo ucfirst(str_replace('_', ' ', $role)); ?></span>
            </div>
            
            <ul class="nav flex-column">
                <?php $current = basename($_SERVER['PHP_SELF']); ?>
                <div class="section-title">Overview</div>
                <li class="nav-item">
                    <a class="<?php echo $current==='dashboard.php' ? 'nav-link active' : 'nav-link'; ?>" href="<?php echo $dashboard_path; ?>">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                </li>
                
                <?php if ($role == 'admin'): ?>
                    <div class="section-title">Administration</div>
                    <li class="nav-item">
                        <a class="<?php echo $current==='users.php' ? 'nav-link active' : 'nav-link'; ?>" href="../admin/users.php">
                            <i class="fas fa-users me-2"></i>User Management
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="<?php echo basename($_SERVER['PHP_SELF'])==='admin_categories.php' ? 'nav-link active' : 'nav-link'; ?>" href="../forum/admin_categories.php">
                            <i class="fas fa-tags me-2"></i>Forum Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="<?php echo $current==='logs.php' ? 'nav-link active' : 'nav-link'; ?>" href="../admin/logs.php">
                            <i class="fas fa-history me-2"></i>System Logs
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if (in_array($role, ['admin', 'sas', 'campus_director', 'adviser', 'co_adviser'])): ?>
                    <div class="section-title">Documents</div>
                    <li class="nav-item">
                        <a class="<?php echo $current==='review_inbox.php' ? 'nav-link active' : 'nav-link'; ?>" href="../<?php echo $role; ?>/review_inbox.php">
                            <i class="fas fa-inbox me-2"></i>Review Inbox
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="<?php echo $current==='index.php' && basename(dirname($_SERVER['PHP_SELF']))==='reports' ? 'nav-link active' : 'nav-link'; ?>" href="../reports/index.php">
                            <i class="fas fa-chart-bar me-2"></i>Reports
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if ($role == 'ssg'): ?>
                    <div class="section-title">SSG</div>
                    <li class="nav-item">
                        <a class="<?php echo $current==='documents.php' ? 'nav-link active' : 'nav-link'; ?>" href="../ssg/documents.php">
                            <i class="fas fa-file-upload me-2"></i>Submit Documents
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="<?php echo $current==='my_documents.php' ? 'nav-link active' : 'nav-link'; ?>" href="../ssg/my_documents.php">
                            <i class="fas fa-folder-open me-2"></i>My Documents
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if (in_array($role, ['admin', 'ssg', 'campus_director', 'adviser', 'co_adviser', 'sas', 'student', 'federation_admin'])): ?>
                    <div class="section-title">Announcements</div>
                    <li class="nav-item">
                        <a class="<?php echo $current==='announcements.php' ? 'nav-link active' : 'nav-link'; ?>" href="../<?php echo $role; ?>/announcements.php">
                            <i class="fas fa-bullhorn me-2"></i>View Announcements
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if ($role == 'student'): ?>
                    <div class="section-title">Student</div>
                    <li class="nav-item">
                        <a class="<?php echo $current==='feedback.php' ? 'nav-link active' : 'nav-link'; ?>" href="../student/feedback.php">
                            <i class="fas fa-comment-dots me-2"></i>Submit Feedback
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (in_array($role, ['admin', 'sas', 'campus_director', 'adviser', 'co_adviser', 'ssg', 'federation_admin'])): ?>
                    <div class="section-title">Communication</div>
                    <li class="nav-item">
                        <a class="<?php echo $current==='chat.php' ? 'nav-link active' : 'nav-link'; ?>" href="../<?php echo $role; ?>/chat.php">
                            <i class="fas fa-comments me-2"></i>Chat Support
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="<?php echo basename(dirname($_SERVER['PHP_SELF']))==='forum' && $current==='index.php' ? 'nav-link active' : 'nav-link'; ?>" href="../forum/index.php">
                            <i class="fas fa-comments me-2"></i>Forum
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="<?php echo basename(dirname($_SERVER['PHP_SELF']))==='forum' && $current==='user_directory.php' ? 'nav-link active' : 'nav-link'; ?>" href="../forum/user_directory.php">
                            <i class="fas fa-users me-2"></i>User Directory
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php if ($role == 'student'): ?>
                    <li class="nav-item">
                        <a class="<?php echo $current==='chat.php' ? 'nav-link active' : 'nav-link'; ?>" href="../student/chat.php">
                            <i class="fas fa-comments me-2"></i>Chat Support
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="<?php echo basename(dirname($_SERVER['PHP_SELF']))==='forum' && $current==='index.php' ? 'nav-link active' : 'nav-link'; ?>" href="../forum/index.php">
                            <i class="fas fa-comments me-2"></i>Forum
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="<?php echo basename(dirname($_SERVER['PHP_SELF']))==='forum' && $current==='user_directory.php' ? 'nav-link active' : 'nav-link'; ?>" href="../forum/user_directory.php">
                            <i class="fas fa-users me-2"></i>User Directory
                        </a>
                    </li>
                <?php endif; ?>
                
                <li class="nav-item">
                    <a class="nav-link" href="../../logout.php">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">
                <?php 
                $page = basename($_SERVER['PHP_SELF'], '.php');
                $page_title = str_replace('_', ' ', $page);
                echo ucfirst($page_title);
                ?>
            </h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <div class="btn-group me-2">
                    <span class="navbar-text me-3 d-flex align-items-center">
                        <?php if (!empty($profile_picture)): ?>
                            <img src="../../<?php echo htmlspecialchars($profile_picture); ?>" alt="Profile" class="rounded-circle me-2 header-profile-img">
                        <?php else: ?>
                            <div class="rounded-circle bg-light me-2 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                <span class="text-dark" style="font-size: 0.8rem;"><?php echo strtoupper(substr($first_name, 0, 1)); ?></span>
                            </div>
                        <?php endif; ?>
                        Welcome, <strong><a href="../forum/profile.php" class="text-white text-decoration-none"><?php echo $first_name; ?></a></strong> (Reputation: <?php echo formatReputation(getUserReputation($conn, $user_id)); ?>)
                    </span>
                    <a href="../../logout.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
        
        <script>
        // Hamburger menu functionality
        document.addEventListener('DOMContentLoaded', function() {
            const hamburgerToggle = document.getElementById('hamburgerToggle');
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const mainContent = document.getElementById('mainContent');
            
            // Toggle sidebar on hamburger click
            hamburgerToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
                sidebarOverlay.classList.toggle('show');
                mainContent.classList.toggle('sidebar-open');
            });
            
            // Close sidebar when clicking on overlay
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
                mainContent.classList.remove('sidebar-open');
            });
            
            // Close sidebar when clicking on a link (for mobile)
            const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');
            sidebarLinks.forEach(function(link) {
                link.addEventListener('click', function() {
                    // On mobile devices, close the sidebar after clicking a link
                    if (window.innerWidth < 768) {
                        sidebar.classList.remove('show');
                        sidebarOverlay.classList.remove('show');
                        mainContent.classList.remove('sidebar-open');
                    }
                });
            });
            
            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 768) {
                    // On larger screens, ensure sidebar is visible
                    sidebar.classList.remove('show');
                    sidebarOverlay.classList.remove('show');
                }
            });
        });
        </script>
</original_code>```
