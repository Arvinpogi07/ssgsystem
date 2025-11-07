<?php
// Make sure session is started at the very beginning
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/db_connect.php';
require_once 'includes/google_auth.php';

$error = '';
$success = '';

// Check if this is a Google registration
$is_google_registration = isset($_SESSION['google_registration_data']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle registration form submission
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $campus = $_POST['campus'];
    $department = $_POST['department'] ?? '';
    $profile_picture_path = null;
    $google_id = '';
    
    // For Google registration, get email from session
    if ($is_google_registration) {
        $email = $_SESSION['google_registration_data']['email'];
        $google_id = $_SESSION['google_registration_data']['google_id'];
    }
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($role) || empty($campus)) {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Handle profile picture upload
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($_FILES['profile_picture']['type'], $allowed_types)) {
                $error = "Only JPG, PNG, and GIF files are allowed for profile pictures.";
            } elseif ($_FILES['profile_picture']['size'] > $max_size) {
                $error = "Profile picture must be less than 5MB.";
            } else {
                $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = 'uploads/profile_pictures/' . $new_filename;
                
                // Check if upload directory exists
                if (!is_dir('uploads/profile_pictures')) {
                    if (!mkdir('uploads/profile_pictures', 0777, true)) {
                        $error = "Failed to create upload directory. Please contact support.";
                    }
                }
                
                if (empty($error) && move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                    $profile_picture_path = $upload_path;
                } elseif (empty($error)) {
                    $error = "Failed to upload profile picture. Please try again.";
                }
            }
        }
        
        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Username already exists. Please choose a different username.";
        } else {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Email address already exists. Please use a different email.";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user into database (without phone verification)
                if ($is_google_registration) {
                    // For Google registration, email is verified and we have Google ID
                    if ($profile_picture_path) {
                        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, email_verified, google_id, username, password, role, campus, department, profile_picture) VALUES (?, ?, ?, TRUE, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("sssssssssss", $first_name, $last_name, $email, $google_id, $username, $hashed_password, $role, $campus, $department, $profile_picture_path);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, email_verified, google_id, username, password, role, campus, department) VALUES (?, ?, ?, TRUE, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("ssssssssss", $first_name, $last_name, $email, $google_id, $username, $hashed_password, $role, $campus, $department);
                    }
                } else {
                    // For regular registration (email not verified by default)
                    if ($profile_picture_path) {
                        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, username, password, role, campus, department, profile_picture) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("sssssssss", $first_name, $last_name, $email, $username, $hashed_password, $role, $campus, $department, $profile_picture_path);
                    } else {
                        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, username, password, role, campus, department) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("ssssssss", $first_name, $last_name, $email, $username, $hashed_password, $role, $campus, $department);
                    }
                }
                
                if ($stmt->execute()) {
                    // Clear Google registration session data
                    if ($is_google_registration) {
                        unset($_SESSION['google_registration_data']);
                    }
                    
                    $success = "Registration successful! You can now login with your credentials.";
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OMSC SSG - Register</title>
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
        .register-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
        }
        .register-header {
            background: rgba(106, 17, 203, 0.85);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .register-body {
            padding: 30px;
        }
        .form-control:focus {
            border-color: #6a11cb;
            box-shadow: 0 0 0 0.2rem rgba(106, 17, 203, 0.25);
        }
        .btn-register {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            border: none;
            padding: 10px;
            font-weight: bold;
        }
        .btn-register:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="register-card">
                    <div class="register-header">
                        <h2><i class="fas fa-user-plus me-2"></i>OMSC SSG Registration</h2>
                        <p class="mb-0">Create an account to access the platform</p>
                    </div>
                    <div class="register-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                            <div class="text-center mt-4">
                                <a href="login.php" class="btn btn-register text-white">Login to Your Account</a>
                            </div>
                        <?php else: ?>
                            <?php if ($is_google_registration): ?>
                            <div class="alert alert-info">
                                <p class="mb-0">You've successfully signed in with Google. Please complete the form below to finish your registration.</p>
                                <p class="mb-0"><strong>Email (from Google):</strong> <?php echo htmlspecialchars($_SESSION['google_registration_data']['email']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="first_name" class="form-label">First Name *</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo $is_google_registration ? htmlspecialchars($_SESSION['google_registration_data']['first_name']) : ''; ?>" placeholder="Enter your first name" required>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="last_name" class="form-label">Last Name *</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo $is_google_registration ? htmlspecialchars($_SESSION['google_registration_data']['last_name']) : ''; ?>" placeholder="Enter your last name" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-user-tag"></i></span>
                                        <input type="text" class="form-control" id="username" name="username" placeholder="Choose a username" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo $is_google_registration ? htmlspecialchars($_SESSION['google_registration_data']['email']) : ''; ?>" placeholder="Enter your email address" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="password" name="password" placeholder="Create a password" required>
                                    </div>
                                    <div class="form-text">Password must be at least 6 characters long.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="role" class="form-label">Role *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-users"></i></span>
                                        <select class="form-select" id="role" name="role" required>
                                            <option value="">Select your role</option>
                                            <option value="student">Student</option>
                                            <option value="ssg">SSG Officer</option>
                                            <option value="adviser">Adviser</option>
                                            <option value="co_adviser">Co-Adviser</option>
                                            <option value="campus_director">Campus Director</option>
                                            <option value="sas">SAS Coordinator</option>
                                            <option value="admin">Federation Admin / MIS Officer</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="campus" class="form-label">Campus *</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-school"></i></span>
                                        <select class="form-select" id="campus" name="campus" required>
                                            <option value="">Select your campus</option>
                                            <option value="Mamburao Campus">Mamburao Campus</option>
                                            <option value="Sablayan Campus">Sablayan Campus</option>
                                            <option value="San Jose Campus">San Jose Campus</option>
                                            <option value="Murtha Campus">Murtha Campus</option>
                                            <option value="Labangan Campus">Labangan Campus</option>
                                            <option value="Lubang Campus">Lubang Campus</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="department" class="form-label">Department</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-building"></i></span>
                                        <input type="text" class="form-control" id="department" name="department" placeholder="Enter your department (optional)">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="profile_picture" class="form-label">Profile Picture</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-image"></i></span>
                                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                                    </div>
                                    <div class="form-text">Upload a profile picture (JPG, PNG, or GIF, max 5MB)</div>
                                </div>
                                
                                <div class="d-grid mb-3">
                                    <button type="submit" class="btn btn-register text-white">Register</button>
                                </div>
                                
                                <div class="text-center">
                                    <p class="mb-0">Already have an account? <a href="login.php">Login here</a></p>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>