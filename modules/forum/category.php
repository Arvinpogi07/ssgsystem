<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

$category_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($category_id <= 0) {
    header('Location: index.php');
    exit();
}

// Fetch category info
$category_stmt = $conn->prepare("SELECT * FROM forum_categories WHERE id = ?");
$category_stmt->bind_param("i", $category_id);
$category_stmt->execute();
$category_result = $category_stmt->get_result();

if ($category_result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$category = $category_result->fetch_assoc();

// Fetch threads in this category
$threads_stmt = $conn->prepare("SELECT ft.*, u.first_name, u.last_name, u.role, COUNT(fp.id) as post_count FROM forum_threads ft JOIN users u ON ft.user_id = u.id LEFT JOIN forum_posts fp ON ft.id = fp.thread_id WHERE ft.category_id = ? GROUP BY ft.id ORDER BY ft.is_pinned DESC, ft.updated_at DESC");
$threads_stmt->bind_param("i", $category_id);
$threads_stmt->execute();
$threads_result = $threads_stmt->get_result();
?>
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-folder"></i> <?php echo htmlspecialchars($category['name']); ?></h5>
                <div>
                    <a href="new_thread.php?category=<?php echo $category_id; ?>" class="btn btn-primary btn-sm me-2"><i class="fas fa-plus"></i> New Thread</a>
                    <a href="../search.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-search"></i> Search Forum</a>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted"><?php echo htmlspecialchars($category['description']); ?></p>
                
                <?php if ($threads_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Thread</th>
                                    <th>Started By</th>
                                    <th>Replies</th>
                                    <th>Last Post</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($thread = $threads_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <?php if ($thread['is_pinned']): ?>
                                                <span class="badge bg-warning me-1">Pinned</span>
                                            <?php endif; ?>
                                            <?php if ($thread['is_locked']): ?>
                                                <span class="badge bg-secondary me-1">Locked</span>
                                            <?php endif; ?>
                                            <a href="thread.php?id=<?php echo $thread['id']; ?>"><?php echo htmlspecialchars($thread['title']); ?></a>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($thread['first_name'] . ' ' . $thread['last_name']); ?>
                                            <span class="badge bg-secondary ms-1"><?php echo ucfirst(str_replace('_', ' ', $thread['role'])); ?></span>
                                        </td>
                                        <td><?php echo max(0, $thread['post_count'] - 1); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($thread['updated_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No threads in this category yet. <a href="new_thread.php?category=<?php echo $category_id; ?>">Start the first thread</a>.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>