<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/forum_functions.php';

$thread_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($thread_id <= 0) {
    header('Location: index.php');
    exit();
}

// Fetch thread info
$thread_stmt = $conn->prepare("SELECT ft.*, fc.name as category_name, fc.id as category_id, u.first_name, u.last_name, u.role FROM forum_threads ft JOIN forum_categories fc ON ft.category_id = fc.id JOIN users u ON ft.user_id = u.id WHERE ft.id = ?");
$thread_stmt->bind_param("i", $thread_id);
$thread_stmt->execute();
$thread_result = $thread_stmt->get_result();

if ($thread_result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$thread = $thread_result->fetch_assoc();

// Increment view count
$update_views_stmt = $conn->prepare("UPDATE forum_threads SET views = views + 1 WHERE id = ?");
$update_views_stmt->bind_param("i", $thread_id);
$update_views_stmt->execute();

// Fetch posts in this thread
$posts_stmt = $conn->prepare("SELECT fp.*, u.first_name, u.last_name, u.role, u.profile_picture, (SELECT COUNT(*) FROM forum_post_votes fpv WHERE fpv.post_id = fp.id AND fpv.vote_type = 'upvote') as upvotes, (SELECT COUNT(*) FROM forum_post_votes fpv WHERE fpv.post_id = fp.id AND fpv.vote_type = 'downvote') as downvotes FROM forum_posts fp JOIN users u ON fp.user_id = u.id WHERE fp.thread_id = ? ORDER BY fp.is_accepted_answer DESC, fp.created_at ASC");
$posts_stmt->bind_param("i", $thread_id);
$posts_stmt->execute();
$posts_result = $posts_stmt->get_result();

// Check if user has voted on any posts
$user_votes = [];
if ($posts_result->num_rows > 0) {
    $post_ids = [];
    $posts_temp = [];
    while ($post = $posts_result->fetch_assoc()) {
        $post_ids[] = $post['id'];
        $posts_temp[] = $post;
    }
    
    if (!empty($post_ids)) {
        $placeholders = str_repeat('?,', count($post_ids) - 1) . '?';
        $votes_stmt = $conn->prepare("SELECT post_id, vote_type FROM forum_post_votes WHERE post_id IN ($placeholders) AND user_id = ?");
        $types = str_repeat('i', count($post_ids)) . 'i';
        $params = array_merge($post_ids, [$user_id]);
        $votes_stmt->bind_param($types, ...$params);
        $votes_stmt->execute();
        $votes_result = $votes_stmt->get_result();
        
        while ($vote = $votes_result->fetch_assoc()) {
            $user_votes[$vote['post_id']] = $vote['vote_type'];
        }
    }
    
    // Reset posts result for display
    $posts_result = $posts_temp;
}

// Process new post submission
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $content = trim($_POST['content']);
    
    if (empty($content)) {
        $error = 'Please enter your reply.';
    } else if ($thread['is_locked']) {
        $error = 'This thread is locked and cannot be replied to.';
    } else {
        $post_stmt = $conn->prepare("INSERT INTO forum_posts (thread_id, user_id, content) VALUES (?, ?, ?)");
        $post_stmt->bind_param("iis", $thread_id, $user_id, $content);
        
        if ($post_stmt->execute()) {
            $post_id = $conn->insert_id;
            // Award reputation points for making a post
            awardForumReputation($conn, $user_id, 'post_made', $post_id);
            // Update thread's updated_at timestamp
            $update_thread_stmt = $conn->prepare("UPDATE forum_threads SET updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $update_thread_stmt->bind_param("i", $thread_id);
            $update_thread_stmt->execute();
            
            $message = 'Reply posted successfully!';
            // Refresh the page to show the new post
            header("Location: thread.php?id=$thread_id");
            exit();
        } else {
            $error = 'Error posting reply. Please try again.';
        }
    }
}
?>
<div class="row">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Forum</a></li>
                <li class="breadcrumb-item"><a href="category.php?id=<?php echo $thread['category_id']; ?>"><?php echo htmlspecialchars($thread['category_name']); ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($thread['title']); ?></li>
            </ol>
        </nav>
        
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><?php echo htmlspecialchars($thread['title']); ?></h5>
                <div>
                    <?php if ($thread['is_pinned']): ?>
                        <span class="badge bg-warning me-1">Pinned</span>
                    <?php endif; ?>
                    <?php if ($thread['is_locked']): ?>
                        <span class="badge bg-secondary me-1">Locked</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php foreach ($posts_result as $post): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex">
                                <div class="flex-shrink-0 me-3">
                                    <?php if (!empty($post['profile_picture'])): ?>
                                        <img src="<?php echo htmlspecialchars($post['profile_picture']); ?>" alt="Profile" class="rounded-circle" width="50" height="50">
                                    <?php else: ?>
                                        <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                            <span class="text-white"><?php echo strtoupper(substr($post['first_name'], 0, 1)); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong><a href="profile.php?id=<?php echo $post['user_id']; ?>" class="text-decoration-none"><?php echo htmlspecialchars($post['first_name'] . ' ' . $post['last_name']); ?></a></strong>
                                            <span class="badge bg-secondary ms-1"><?php echo ucfirst(str_replace('_', ' ', $post['role'])); ?></span>
                                            <?php if ($post['is_accepted_answer']): ?>
                                                <span class="badge bg-success ms-1">Accepted Answer</span>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($post['created_at'])); ?></small>
                                    </div>
                                    
                                    <div class="mt-2">
                                        <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                                    </div>
                                    
                                    <div class="d-flex align-items-center mt-3">
                                        <div class="vote-section me-3">
                                            <form method="POST" action="vote.php" class="d-inline">
                                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                                <input type="hidden" name="vote_type" value="upvote">
                                                <button type="submit" class="btn btn-sm <?php echo (isset($user_votes[$post['id']]) && $user_votes[$post['id']] == 'upvote') ? 'btn-success' : 'btn-outline-success'; ?>">
                                                    <i class="fas fa-thumbs-up"></i> <?php echo $post['upvotes']; ?>
                                                </button>
                                            </form>
                                        </div>
                                        
                                        <div class="vote-section">
                                            <form method="POST" action="vote.php" class="d-inline">
                                                <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                                <input type="hidden" name="vote_type" value="downvote">
                                                <button type="submit" class="btn btn-sm <?php echo (isset($user_votes[$post['id']]) && $user_votes[$post['id']] == 'downvote') ? 'btn-danger' : 'btn-outline-danger'; ?>">
                                                    <i class="fas fa-thumbs-down"></i> <?php echo $post['downvotes']; ?>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if ($thread['is_locked']): ?>
                    <div class="alert alert-warning">This thread is locked. No further replies are allowed.</div>
                <?php else: ?>
                    <div class="card mt-4">
                        <div class="card-header">
                            <h6>Post a Reply</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <textarea name="content" class="form-control" rows="4" placeholder="Write your reply here..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Post Reply</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>