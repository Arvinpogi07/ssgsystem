<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_type = isset($_GET['type']) ? $_GET['type'] : 'all';

$results = [];
$total_results = 0;

if (!empty($search_query)) {
    // Search in threads
    if ($search_type == 'all' || $search_type == 'threads') {
        $threads_stmt = $conn->prepare("SELECT ft.*, fc.name as category_name, u.first_name, u.last_name FROM forum_threads ft JOIN forum_categories fc ON ft.category_id = fc.id JOIN users u ON ft.user_id = u.id WHERE ft.title LIKE ? OR ft.content LIKE ? ORDER BY ft.created_at DESC");
        $search_term = "%$search_query%";
        $threads_stmt->bind_param("ss", $search_term, $search_term);
        $threads_stmt->execute();
        $threads_result = $threads_stmt->get_result();
        
        while ($thread = $threads_result->fetch_assoc()) {
            $results[] = [
                'type' => 'thread',
                'data' => $thread
            ];
        }
    }
    
    // Search in posts
    if ($search_type == 'all' || $search_type == 'posts') {
        $posts_stmt = $conn->prepare("SELECT fp.*, ft.title as thread_title, ft.id as thread_id, u.first_name, u.last_name FROM forum_posts fp JOIN forum_threads ft ON fp.thread_id = ft.id JOIN users u ON fp.user_id = u.id WHERE fp.content LIKE ? ORDER BY fp.created_at DESC");
        $search_term = "%$search_query%";
        $posts_stmt->bind_param("s", $search_term);
        $posts_stmt->execute();
        $posts_result = $posts_stmt->get_result();
        
        while ($post = $posts_result->fetch_assoc()) {
            $results[] = [
                'type' => 'post',
                'data' => $post
            ];
        }
    }
    
    $total_results = count($results);
    
    // Sort results by date
    usort($results, function($a, $b) {
        $date_a = strtotime($a['data']['created_at']);
        $date_b = strtotime($b['data']['created_at']);
        return $date_b - $date_a;
    });
}
?>
<div class="row">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Forum</a></li>
                <li class="breadcrumb-item active" aria-current="page">Search</li>
            </ol>
        </nav>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-search"></i> Forum Search</h5>
            </div>
            <div class="card-body">
                <form method="GET" class="mb-4">
                    <div class="row">
                        <div class="col-md-6">
                            <input type="text" name="q" class="form-control" placeholder="Search forum..." value="<?php echo htmlspecialchars($search_query); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <select name="type" class="form-select">
                                <option value="all" <?php echo ($search_type == 'all') ? 'selected' : ''; ?>>All</option>
                                <option value="threads" <?php echo ($search_type == 'threads') ? 'selected' : ''; ?>>Threads</option>
                                <option value="posts" <?php echo ($search_type == 'posts') ? 'selected' : ''; ?>>Posts</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Search</button>
                        </div>
                    </div>
                </form>
                
                <?php if (!empty($search_query)): ?>
                    <h5><?php echo $total_results; ?> Search Results for "<?php echo htmlspecialchars($search_query); ?>"</h5>
                    
                    <?php if ($total_results > 0): ?>
                        <div class="list-group">
                            <?php foreach ($results as $result): ?>
                                <div class="list-group-item">
                                    <?php if ($result['type'] == 'thread'): ?>
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <i class="fas fa-comment me-2 text-primary"></i>
                                                <a href="thread.php?id=<?php echo $result['data']['id']; ?>" class="fw-bold"><?php echo htmlspecialchars($result['data']['title']); ?></a>
                                                <div class="small text-muted mt-1">
                                                    by <?php echo htmlspecialchars($result['data']['first_name'] . ' ' . $result['data']['last_name']); ?> in <?php echo htmlspecialchars($result['data']['category_name']); ?>
                                                </div>
                                            </div>
                                            <div class="text-muted small">
                                                <?php echo date('M j, Y', strtotime($result['data']['created_at'])); ?>
                                            </div>
                                        </div>
                                        <div class="mt-2">
                                            <?php echo htmlspecialchars(substr($result['data']['content'], 0, 150)) . (strlen($result['data']['content']) > 150 ? '...' : ''); ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <i class="fas fa-reply me-2 text-secondary"></i>
                                                <a href="thread.php?id=<?php echo $result['data']['thread_id']; ?>">Re: <?php echo htmlspecialchars($result['data']['thread_title']); ?></a>
                                                <div class="small text-muted mt-1">
                                                    by <?php echo htmlspecialchars($result['data']['first_name'] . ' ' . $result['data']['last_name']); ?>
                                                </div>
                                            </div>
                                            <div class="text-muted small">
                                                <?php echo date('M j, Y', strtotime($result['data']['created_at'])); ?>
                                            </div>
                                        </div>
                                        <div class="mt-2">
                                            <?php echo htmlspecialchars(substr($result['data']['content'], 0, 150)) . (strlen($result['data']['content']) > 150 ? '...' : ''); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No results found for your search.</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h5>Search the Forum</h5>
                        <p class="text-muted">Enter a search term above to find threads and posts in the forum.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>