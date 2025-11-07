<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// Check if user has student role
requireRole('student');

$message = '';
$error = '';

// Process feedback submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject = $_POST['subject'];
    $message_content = $_POST['message'];
    
    if (!empty($subject) && !empty($message_content)) {
        $stmt = $conn->prepare("INSERT INTO feedback (student_id, subject, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $subject, $message_content);
        
        if ($stmt->execute()) {
            // Log activity
            $activity_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
            $action = "Feedback Submitted";
            $description = "Submitted feedback: " . $subject;
            $activity_stmt->bind_param("iss", $user_id, $action, $description);
            $activity_stmt->execute();
            
            $message = "Feedback submitted successfully! We'll get back to you soon.";
        } else {
            $error = "Error submitting feedback.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-comment-dots"></i> Submit Feedback</h5>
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
                        <label for="subject" class="form-label">Subject</label>
                        <input type="text" class="form-control" id="subject" name="subject" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="message" class="form-label">Message</label>
                        <textarea class="form-control" id="message" name="message" rows="6" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Feedback</button>
                    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                </form>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-history"></i> My Feedback History</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Date Submitted</th>
                                <th>Status</th>
                                <th>Response</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT * FROM feedback WHERE student_id = ? ORDER BY created_at DESC");
                            $stmt->bind_param("i", $user_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['subject']) . "</td>";
                                    echo "<td>" . date('M j, Y', strtotime($row['created_at'])) . "</td>";
                                    echo "<td><span class='badge bg-" . ($row['status'] == 'open' ? 'warning' : ($row['status'] == 'in_progress' ? 'primary' : 'success')) . "'>" . ucfirst(str_replace('_', ' ', $row['status'])) . "</span></td>";
                                    echo "<td>" . (!empty($row['response']) ? substr(htmlspecialchars($row['response']), 0, 50) . '...' : 'No response yet') . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='text-center'>No feedback submitted yet.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>