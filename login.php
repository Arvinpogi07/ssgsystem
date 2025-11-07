<?php
// Only start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';
require_once 'includes/google_auth.php';

$error = '';

// Check for error messages from Google OAuth
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'google_auth_failed':
            $error = "Google authentication failed. Please try again.";
            break;
        case 'google_user_info_failed':
            $error = "Failed to get user information from Google. Please try again.";
            break;
        case 'email_not_verified':
            $error = "Your email address has not been verified.";
            break;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    // Validation
    if (empty($username) || empty($password) || empty($role)) {
        $error = "Please fill in all fields.";
    } else {
        // Check credentials
        $stmt = $conn->prepare("SELECT id, username, password, first_name, last_name, role FROM users WHERE username = ? AND role = ?");
        $stmt->bind_param("ss", $username, $role);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Login successful - removed phone verification check
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['role'] = $user['role'];
                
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
                $error = "Invalid username, password, or role.";
            }
        } else {
            $error = "Invalid username, password, or role.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OMSC SSG - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: url('https://mimaropa.ched.gov.ph/wp-content/uploads/2023/05/Watch-Video-Thumbnail-Link-Video-HL-1536x864.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }
        .login-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
        }
        .login-header {
            background: rgba(106, 17, 203, 0.85);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .login-body {
            padding: 30px;
        }
        .form-control:focus {
            border-color: #6a11cb;
            box-shadow: 0 0 0 0.2rem rgba(106, 17, 203, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            border: none;
            padding: 10px;
            font-weight: bold;
        }
        .btn-login:hover {
            opacity: 0.9;
        }
        .role-option {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .role-option:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        .role-option.selected {
            border-color: #6a11cb !important;
            background-color: rgba(106, 17, 203, 0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="login-card">
                    <div class="login-header">
                        <h2><i class="fas fa-sign-in-alt me-2"></i>OMSC SSG Login</h2>
                        <p class="mb-0">Access your account to continue</p>
                    </div>
                    <div class="login-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <select class="form-select" name="role" required>
                                    <option value="">Select your role</option>
                                    <option value="admin">Administrator</option>
                                    <option value="sas">SAS Coordinator</option>
                                    <option value="campus_director">Campus Director</option>
                                    <option value="adviser">SSG Adviser</option>
                                    <option value="co_adviser">SSG Co-Adviser</option>
                                    <option value="ssg">SSG Officer</option>
                                    <option value="student">Student</option>
                                    <option value="federation_admin">Federation Administrator</option>
                                </select>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-login text-white btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login
                                </button>
                            </div>
                            
                            <?php if (isGoogleAuthConfigured()): ?>
                            <div class="d-grid mb-3">
                                <a href="<?php echo getGoogleLoginUrl(); ?>" class="btn btn-danger btn-lg">
                                    <i class="fab fa-google me-2"></i>Sign in with Google
                                </a>
                            </div>
                            <?php endif; ?>
                            
                            <div class="text-center mt-3">
                                <p class="mb-0">Don't have an account? <a href="register.php">Register here</a></p>
                            </div>
                            
                            <div class="text-center mt-2">
                                <a href="index.php" class="btn btn-secondary">Back to Home</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add visual feedback for role selection
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.querySelector('select[name="role"]');
            const roleOptions = document.querySelectorAll('.role-option');
            
            roleOptions.forEach(option => {
                option.addEventListener('click', function() {
                    roleOptions.forEach(opt => opt.classList.remove('selected'));
                    this.classList.add('selected');
                    roleSelect.value = this.getAttribute('data-role');
                });
            });
        });
    </script>
</body>
</html>