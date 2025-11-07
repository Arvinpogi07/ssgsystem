<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/forum_functions.php';

$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Fetch categories for the dropdown
$categories_stmt = $conn->prepare("SELECT * FROM forum_categories ORDER BY name");
$categories_stmt->execute();
$categories_result = $categories_stmt->get_result();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = intval($_POST['category']);
    
    // Validate input
    if (empty($title) || empty($content) || $category <= 0) {
        $error = 'Please fill in all fields.';
    } else {
        // Verify category exists
        $category_check_stmt = $conn->prepare("SELECT id FROM forum_categories WHERE id = ?");
        $category_check_stmt->bind_param("i", $category);
        $category_check_stmt->execute();
        $category_check_result = $category_check_stmt->get_result();
        
        if ($category_check_result->num_rows == 0) {
            $error = 'Invalid category selected.';
        } else {
            // Insert new thread
            $insert_stmt = $conn->prepare("INSERT INTO forum_threads (category_id, user_id, title, content) VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("iiss", $category, $user_id, $title, $content);
            
            if ($insert_stmt->execute()) {
                $thread_id = $conn->insert_id;
                // Award reputation points for creating thread
                awardForumReputation($conn, $user_id, 'thread_created', $thread_id);
                $message = 'Thread created successfully!';
                // Redirect to the new thread
                header("Location: thread.php?id=$thread_id");
                exit();
            } else {
                $error = 'Error creating thread. Please try again.';
            }
        }
    }
}
?>
<div class="row">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Forum</a></li>
                <li class="breadcrumb-item active" aria-current="page">New Thread</li>
            </ol>
        </nav>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-plus-circle"></i> Create New Thread</h5>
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
                        <label for="category" class="form-label">Category</label>
                        <select name="category" id="category" class="form-select" required>
                            <option value="">Select a category</option>
                            <?php while ($category = $categories_result->fetch_assoc()): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo ($category_id == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Thread Title</label>
                        <input type="text" name="title" id="title" class="form-control" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label">Content</label>
                        <textarea name="content" id="content" class="form-control" rows="8" required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Create Thread</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>