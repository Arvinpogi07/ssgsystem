<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/announcement_comments.php';

// Check if user has adviser role
requireAnyRole(['adviser', 'co_adviser']);

$message = '';
$error = '';

// Process comment submission
$comment_result = processCommentSubmission($conn, $user_id, $_POST);
if ($comment_result['success'] && $comment_result['message']) {
    $message = $comment_result['message'];
} else if (!$comment_result['success'] && $comment_result['message']) {
    $error = $comment_result['message'];
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-bullhorn"></i> Announcements</h5>
            </div>
            <div class="card-body" style="max-height: 70vh; overflow-y: auto;">
                <?php if (isset($message)): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php
                $stmt = $conn->prepare("SELECT a.*, u.first_name, u.last_name FROM announcements a JOIN users u ON a.posted_by = u.id WHERE a.is_active = 1 AND a.is_deleted = 0 ORDER BY a.created_at DESC");
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<div class='card mb-4'>";
                        echo "<div class='card-body'>";
                        echo "<h5 class='card-title'>" . htmlspecialchars($row['title']) . "</h5>";
                        echo "<p class='card-text'>" . nl2br(htmlspecialchars($row['content'])) . "</p>";
                        echo "<p class='text-muted small'>Posted by " . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . " on " . date('M j, Y g:i A', strtotime($row['created_at'])) . "</p>";
                        
                        // Display comments
                        echo "<hr>";
                        echo "<h6>Comments:</h6>";
                        echo displayAnnouncementComments($conn, $row['id']);
                        echo displayCommentForm($row['id']);
                        
                        echo "</div>";
                        echo "</div>";
                    }
                } else {
                    echo "<p class='text-center'>No announcements available.</p>";
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>