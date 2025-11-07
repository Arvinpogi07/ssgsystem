<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// Check if user has ssg role
requireRole('ssg');

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    
    // Handle file upload
    if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $file_type = $_FILES['document']['type'];
        $file_extension = pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION);
        
        if (in_array($file_type, $allowed_types) || in_array(strtolower($file_extension), ['pdf', 'doc', 'docx'])) {
            $upload_dir = '../../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = uniqid() . '_' . basename($_FILES['document']['name']);
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['document']['tmp_name'], $file_path)) {
                // Save document info to database
                $stmt = $conn->prepare("INSERT INTO documents (title, description, file_path, file_type, submitted_by) VALUES (?, ?, ?, ?, ?)");
                
                // Determine file type for database
                if ($file_extension == 'pdf') {
                    $db_file_type = 'pdf';
                } else if ($file_extension == 'doc') {
                    $db_file_type = 'doc';
                } else {
                    $db_file_type = 'docx';
                }
                
                // Prepare the file path for binding (web path)
                $db_file_path = '/ssgsystem/uploads/' . $file_name;
                $stmt->bind_param("ssssi", $title, $description, $db_file_path, $db_file_type, $user_id);
                
                if ($stmt->execute()) {
                    // Log activity
                    $activity_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
                    $action = "Document Submission";
                    $description_log = "Submitted document: " . $title;
                    $activity_stmt->bind_param("iss", $user_id, $action, $description_log);
                    $activity_stmt->execute();
                    
                    $message = "Document submitted successfully!";
                } else {
                    $error = "Error saving document information.";
                }
            } else {
                $error = "Error uploading file.";
            }
        } else {
            $error = "Invalid file type. Please upload PDF, DOC, or DOCX files only.";
        }
    } else {
        $error = "Please select a document to upload.";
    }
}
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-file-upload"></i> Submit New Document</h5>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="title" class="form-label">Document Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="document" class="form-label">Document File</label>
                        <div id="dropZone" class="border border-2 border-secondary rounded p-4 text-center bg-light" style="cursor: pointer;">
                            <i class="fas fa-cloud-upload-alt fa-2x mb-2"></i>
                            <div class="fw-semibold">Drag & Drop file here</div>
                            <div class="text-muted small">or click to browse</div>
                        </div>
                        <input type="file" class="form-control mt-2" id="document" name="document" accept=".pdf,.doc,.docx" required style="display:none;">
                        <div id="fileName" class="small mt-2 text-muted"></div>
                        <div class="form-text">Allowed file types: PDF, DOC, DOCX. Maximum file size: 5MB.</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Document</button>
                    <a href="my_documents.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to My Documents</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('document');
    const fileName = document.getElementById('fileName');
    if (!dropZone || !fileInput) return;
    const activate = () => dropZone.classList.add('border-primary');
    const deactivate = () => dropZone.classList.remove('border-primary');
    const prevent = (e) => { e.preventDefault(); e.stopPropagation(); };
    ['dragenter','dragover'].forEach(ev => dropZone.addEventListener(ev, e => { prevent(e); activate(); }));
    ['dragleave','drop'].forEach(ev => dropZone.addEventListener(ev, e => { prevent(e); deactivate(); }));
    dropZone.addEventListener('click', () => fileInput.click());
    dropZone.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files;
        if (files && files.length) {
            fileInput.files = files;
            fileName.textContent = files[0].name;
        }
    });
    fileInput.addEventListener('change', () => { if (fileInput.files.length) { fileName.textContent = fileInput.files[0].name; } });
});
</script>