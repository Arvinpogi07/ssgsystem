<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/announcement_comments.php';

// Check if user has admin role
requireRole('admin');

$message = '';
$error = '';

// Process comment submission
$comment_result = processCommentSubmission($conn, $user_id, $_POST);
if ($comment_result['success'] && $comment_result['message']) {
    $message = $comment_result['message'];
} else if (!$comment_result['success'] && $comment_result['message']) {
    $error = $comment_result['message'];
}

// Process form submission for new announcement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['action']) && !isset($_POST['comment'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];
    
    if (!empty($title) && !empty($content)) {
        $stmt = $conn->prepare("INSERT INTO announcements (title, content, posted_by) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $title, $content, $user_id);
        
        if ($stmt->execute()) {
            // Log activity
            $activity_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
            $action = "Announcement Posted";
            $description = "Posted announcement: " . $title;
            $activity_stmt->bind_param("iss", $user_id, $action, $description);
            $activity_stmt->execute();
            
            $message = "Announcement posted successfully!";
        } else {
            $error = "Error posting announcement.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-bullhorn"></i> Post New Announcement</h5>
                <a href="dashboard.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label">Content</label>
                        <textarea class="form-control" id="content" name="content" rows="6" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Post Announcement</button>
                </form>
            </div>
        </div>
        
        <!-- Display existing announcements with comments -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-list"></i> Recent Announcements</h5>
            </div>
            <div class="card-body" style="max-height: 60vh; overflow-y: auto;">
                <?php
                $stmt = $conn->prepare("SELECT a.*, u.first_name, u.last_name FROM announcements a JOIN users u ON a.posted_by = u.id WHERE a.is_deleted = 0 ORDER BY a.created_at DESC LIMIT 10");
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<div class='mb-4 p-3 border rounded'>";
                        echo "<h6>" . htmlspecialchars($row['title']) . "</h6>";
                        echo "<p class='small text-muted mb-1'>" . date('M j, Y g:i A', strtotime($row['created_at'])) . " by " . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</p>";
                        echo "<p>" . nl2br(htmlspecialchars($row['content'])) . "</p>";
                        
                        // Display comments section
                        echo "<hr>";
                        echo "<h6>Comments:</h6>";
                        echo displayAnnouncementComments($conn, $row['id']);
                        echo displayCommentForm($row['id']);
                        
                        echo "</div>";
                    }
                } else {
                    echo "<p class='text-center'>No announcements yet.</p>";
                }
                ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle"></i> Information</h5>
            </div>
            <div class="card-body">
                <p>As an Administrator, you can post announcements and comment on any announcement.</p>
                <p>Comments are visible to all users with access to announcements.</p>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>