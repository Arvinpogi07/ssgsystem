<?php
require_once '../../includes/auth.php';
require_once '../../includes/db_connect.php';

// Check if user has reviewer role
requireAnyRole(['sas', 'campus_director', 'adviser', 'co_adviser']);

// Process review form BEFORE including header to avoid headers already sent error
if (isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $document_id = intval($_GET['id']);
    $comments = $_POST['comments'];
    $status = $_POST['status'];
    
    // Get user ID from session
    $user_id = getUserId();

    // Handle optional screenshot upload
    $screenshot_path = null;
    if (!empty($_FILES['screenshot']) && isset($_FILES['screenshot']['tmp_name']) && is_uploaded_file($_FILES['screenshot']['tmp_name'])) {
        $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/jpg' => 'jpg', 'image/webp' => 'webp'];
        $mime = mime_content_type($_FILES['screenshot']['tmp_name']);
        if (isset($allowed[$mime]) && $_FILES['screenshot']['size'] <= 5 * 1024 * 1024) {
            $ext = $allowed[$mime];
            $dir = __DIR__ . '/../../uploads/review_screenshots';
            if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
            $name = uniqid('ss_', true) . '.' . $ext;
            $destFs = $dir . '/' . $name;
            if (@move_uploaded_file($_FILES['screenshot']['tmp_name'], $destFs)) {
                $screenshot_path = '/ssgsystem/uploads/review_screenshots/' . $name;
            }
        }
    }
    
    // Fetch document details
    $stmt = $conn->prepare("SELECT d.*, u.first_name, u.last_name FROM documents d JOIN users u ON d.submitted_by = u.id WHERE d.id = ?");
    $stmt->bind_param("i", $document_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $document = $result->fetch_assoc();
        
        // Update document status
        $update_stmt = $conn->prepare("UPDATE documents SET status = ? WHERE id = ?");
        $update_stmt->bind_param("si", $status, $document_id);
        $update_stmt->execute();
        
        // Insert review record (include screenshot_path if column exists)
        $hasShot = $conn->query("SHOW COLUMNS FROM document_reviews LIKE 'screenshot_path'");
        if ($hasShot && $hasShot->num_rows === 1) {
            $review_stmt = $conn->prepare("INSERT INTO document_reviews (document_id, reviewer_id, comments, screenshot_path, status) VALUES (?, ?, ?, ?, ?)");
            $review_stmt->bind_param("iisss", $document_id, $user_id, $comments, $screenshot_path, $status);
        } else {
            $review_stmt = $conn->prepare("INSERT INTO document_reviews (document_id, reviewer_id, comments, status) VALUES (?, ?, ?, ?)");
            $review_stmt->bind_param("iiss", $document_id, $user_id, $comments, $status);
        }
        $review_stmt->execute();
        
        // Send notification to submitter
        $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, related_type, related_id) VALUES (?, ?, ?, ?, ?)");
        $notification_title = "Document " . ucfirst($status);
        $notification_message = "Your document '" . $document['title'] . "' has been " . $status . ".";
        if (!empty($comments)) {
            $notification_message .= " Reviewer comments: " . $comments;
        }
        // Assign array value to variable to pass by reference
        $submitted_by = $document['submitted_by'];
        $related_type = 'document';
        $notification_stmt->bind_param("isssi", $submitted_by, $notification_title, $notification_message, $related_type, $document_id);
        $notification_stmt->execute();
        
        // Redirect back to inbox with success message
        header("Location: review_inbox.php?message=" . urlencode("Document reviewed successfully!"));
        exit();
    }
}

// Now include header and continue with normal page display
require_once '../../includes/header.php';

// Get document ID from URL
$document_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch document details
$stmt = $conn->prepare("SELECT d.*, u.first_name, u.last_name FROM documents d JOIN users u ON d.submitted_by = u.id WHERE d.id = ?");
$stmt->bind_param("i", $document_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: review_inbox.php");
    exit();
}

$document = $result->fetch_assoc();
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-file-alt"></i> Document Review</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h5><?php echo htmlspecialchars($document['title']); ?></h5>
                        <p><?php echo nl2br(htmlspecialchars($document['description'])); ?></p>
                        <p><strong>Submitted by:</strong> <?php echo htmlspecialchars($document['first_name'] . " " . $document['last_name']); ?></p>
                        <p><strong>Submitted on:</strong> <?php echo date('M j, Y g:i A', strtotime($document['submitted_at'])); ?></p>
                        
                        <div class="mt-4">
                            <a href="<?php echo htmlspecialchars($document['file_path']); ?>" class="btn btn-primary" target="_blank">
                                <i class="fas fa-file-pdf"></i> View Document
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h6><i class="fas fa-comment"></i> Review & Actions</h6>
                            </div>
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="comments" class="form-label">Comments</label>
                                        <textarea class="form-control" id="comments" name="comments" rows="4" placeholder="Add your review comments here..."></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="screenshot" class="form-label">Screenshot (optional)</label>
                                        <div id="shotDropZone" class="border border-2 border-secondary rounded p-3 text-center bg-light" style="cursor:pointer;">
                                            <i class="fas fa-images mb-2"></i>
                                            <div class="fw-semibold">Drag & Drop image here</div>
                                            <div class="text-muted small">or click to browse</div>
                                        </div>
                                        <input type="file" class="form-control mt-2" id="screenshot" name="screenshot" accept="image/png,image/jpeg,image/webp" style="display:none;">
                                        <div id="shotFileName" class="small mt-2 text-muted"></div>
                                        <div class="form-text">Max 5MB. PNG, JPG, or WEBP.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Action</label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="">Select action</option>
                                            <option value="approved">Approve</option>
                                            <option value="returned">Return for Revision</option>
                                        </select>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success">Submit Review</button>
                                    <a href="review_inbox.php" class="btn btn-secondary">Cancel</a>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const dz = document.getElementById('shotDropZone');
    const fi = document.getElementById('screenshot');
    const fn = document.getElementById('shotFileName');
    if (!dz || !fi) return;
    const activate = () => dz.classList.add('border-primary');
    const deactivate = () => dz.classList.remove('border-primary');
    const prevent = (e) => { e.preventDefault(); e.stopPropagation(); };
    ['dragenter','dragover'].forEach(ev => dz.addEventListener(ev, e => { prevent(e); activate(); }));
    ['dragleave','drop'].forEach(ev => dz.addEventListener(ev, e => { prevent(e); deactivate(); }));
    dz.addEventListener('click', () => fi.click());
    dz.addEventListener('drop', (e) => { const files = e.dataTransfer.files; if (files && files.length) { fi.files = files; fn.textContent = files[0].name; } });
    fi.addEventListener('change', () => { if (fi.files.length) { fn.textContent = fi.files[0].name; } });
});
</script>