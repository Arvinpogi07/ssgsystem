<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/forum_functions.php';

$message = '';
$error = '';

// Get current user's profile information
$user_stmt = $conn->prepare("SELECT first_name, last_name, email, campus, department, contact_number, profile_picture FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $campus = $_POST['campus'];
    $department = $_POST['department'];
    $contact_number = $_POST['contact_number'];
    
    // Handle profile picture upload
    $profile_picture_path = $user['profile_picture']; // Keep existing picture by default
    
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
            $upload_path = '../../uploads/profile_pictures/' . $new_filename;
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                // Delete old profile picture if it exists and is not the default
                if (!empty($profile_picture_path) && file_exists('../../' . $profile_picture_path)) {
                    unlink('../../' . $profile_picture_path);
                }
                $profile_picture_path = 'uploads/profile_pictures/' . $new_filename;
            } else {
                $error = "Failed to upload profile picture. Please try again.";
            }
        }
    }
    
    // Update user information if no errors
    if (empty($error)) {
        $update_stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, campus = ?, department = ?, contact_number = ?, profile_picture = ? WHERE id = ?");
        $update_stmt->bind_param("sssssssi", $first_name, $last_name, $email, $campus, $department, $contact_number, $profile_picture_path, $user_id);
        
        if ($update_stmt->execute()) {
            $message = "Profile updated successfully!";
            // Refresh user data
            $user['first_name'] = $first_name;
            $user['last_name'] = $last_name;
            $user['email'] = $email;
            $user['campus'] = $campus;
            $user['department'] = $department;
            $user['contact_number'] = $contact_number;
            $user['profile_picture'] = $profile_picture_path;
        } else {
            $error = "Error updating profile. Please try again.";
        }
    }
}
?>
<div class="row">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Forum</a></li>
                <li class="breadcrumb-item"><a href="profile.php">Profile</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Profile</li>
            </ol>
        </nav>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-user-edit"></i> Edit Profile</h5>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-3 text-center mb-4">
                            <div class="mb-3">
                                <?php if (!empty($user['profile_picture'])): ?>
                                    <img src="../../<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile" class="img-fluid rounded-circle mb-3" style="max-width: 150px;">
                                <?php else: ?>
                                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 150px; height: 150px;">
                                        <span class="text-white" style="font-size: 4rem;"><?php echo strtoupper(substr($user['first_name'], 0, 1)); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label for="profile_picture" class="form-label">Profile Picture</label>
                                <input type="file" class="form-control" id="profile_picture" name="profile_picture" accept="image/*">
                                <div class="form-text">Upload a new profile picture (JPG, PNG, or GIF, max 5MB)</div>
                            </div>
                        </div>
                        
                        <div class="col-md-9">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="first_name" class="form-label">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="last_name" class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="campus" class="form-label">Campus *</label>
                                <select class="form-select" id="campus" name="campus" required>
                                    <option value="">Select your campus</option>
                                    <option value="Mamburao Campus" <?php echo ($user['campus'] == 'Mamburao Campus') ? 'selected' : ''; ?>>Mamburao Campus</option>
                                    <option value="Sablayan Campus" <?php echo ($user['campus'] == 'Sablayan Campus') ? 'selected' : ''; ?>>Sablayan Campus</option>
                                    <option value="San Jose Campus" <?php echo ($user['campus'] == 'San Jose Campus') ? 'selected' : ''; ?>>San Jose Campus</option>
                                    <option value="Murtha Campus" <?php echo ($user['campus'] == 'Murtha Campus') ? 'selected' : ''; ?>>Murtha Campus</option>
                                    <option value="Labangan Campus" <?php echo ($user['campus'] == 'Labangan Campus') ? 'selected' : ''; ?>>Labangan Campus</option>
                                    <option value="Lubang Campus" <?php echo ($user['campus'] == 'Lubang Campus') ? 'selected' : ''; ?>>Lubang Campus</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="department" class="form-label">Department</label>
                                <input type="text" class="form-control" id="department" name="department" value="<?php echo htmlspecialchars($user['department']); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" class="form-control" id="contact_number" name="contact_number" value="<?php echo htmlspecialchars($user['contact_number']); ?>">
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="profile.php" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>