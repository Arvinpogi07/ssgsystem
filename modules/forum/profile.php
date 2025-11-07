<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/forum_functions.php';

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// If no user ID specified, show current user's profile
if ($user_id <= 0) {
    $user_id = getUserId();
}

// Fetch user info
$user_stmt = $conn->prepare("SELECT id, username, first_name, last_name, role, campus, department, profile_picture, created_at FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();

if ($user_result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$user = $user_result->fetch_assoc();
$reputation = getUserReputation($conn, $user_id);

// Fetch user's forum activity stats
$stats_stmt = $conn->prepare("SELECT 
    (SELECT COUNT(*) FROM forum_threads WHERE user_id = ?) as thread_count,
    (SELECT COUNT(*) FROM forum_posts WHERE user_id = ?) as post_count,
    (SELECT COUNT(*) FROM forum_post_votes fpv JOIN forum_posts fp ON fpv.post_id = fp.id WHERE fp.user_id = ? AND fpv.vote_type = 'upvote') as upvotes_received,
    (SELECT COUNT(*) FROM forum_post_votes WHERE user_id = ?) as votes_given");
$stats_stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();

// Fetch user's recent forum activity
$activity_stmt = $conn->prepare("(
    SELECT 'thread' as type, id, title as content, created_at 
    FROM forum_threads 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
) UNION (
    SELECT 'post' as type, id, SUBSTRING(content, 1, 100) as content, created_at 
    FROM forum_posts 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
) ORDER BY created_at DESC LIMIT 10");
$activity_stmt->bind_param("ii", $user_id, $user_id);
$activity_stmt->execute();
$activity_result = $activity_stmt->get_result();

// Fetch user's recent comments on announcements
$comments_stmt = $conn->prepare("SELECT ac.*, a.title as announcement_title, a.id as announcement_id FROM announcement_comments ac JOIN announcements a ON ac.announcement_id = a.id WHERE ac.user_id = ? ORDER BY ac.created_at DESC LIMIT 5");
$comments_stmt->bind_param("i", $user_id);
$comments_stmt->execute();
$comments_result = $comments_stmt->get_result();
?>
<div class="row">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Forum</a></li>
                <li class="breadcrumb-item active" aria-current="page">User Profile</li>
            </ol>
        </nav>
        
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-user"></i> User Profile</h5>
                <?php if ($user_id == getUserId()): ?>
                    <a href="edit_profile.php" class="btn btn-outline-primary btn-sm">Edit Profile</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center">
                        <?php if (!empty($user['profile_picture'])): ?>
                            <img src="../../<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile" class="img-fluid rounded-circle mb-3" style="max-width: 150px;">
                        <?php else: ?>
                            <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 150px; height: 150px;">
                                <span class="text-white" style="font-size: 4rem;"><?php echo strtoupper(substr($user['first_name'], 0, 1)); ?></span>
                            </div>
                        <?php endif; ?>
                        <h4><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                        <p class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></p>
                        <div class="badge bg-primary fs-6">Reputation: <?php echo formatReputation($reputation); ?></div>
                        
                        <!-- Add a button to view full profile or send message -->
                        <?php if ($user_id != getUserId()): ?>
                            <div class="mt-3">
                                <a href="../<?php echo getUserRole(); ?>/chat.php?recipient=<?php echo $user['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-envelope"></i> Send Message
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-md-9">
                        <h5>User Information</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Username:</strong></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Role:</strong></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Campus:</strong></td>
                                <td><?php echo htmlspecialchars($user['campus']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Department:</strong></td>
                                <td><?php echo htmlspecialchars($user['department']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Member Since:</strong></td>
                                <td><?php echo date('F j, Y', strtotime($user['created_at'])); ?></td>
                            </tr>
                        </table>
                        
                        <h5 class="mt-4">Statistics</h5>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $stats['thread_count']; ?></h5>
                                        <p class="card-text">Threads</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $stats['post_count']; ?></h5>
                                        <p class="card-text">Posts</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $stats['upvotes_received']; ?></h5>
                                        <p class="card-text">Upvotes Received</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $stats['votes_given']; ?></h5>
                                        <p class="card-text">Votes Given</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Forum Activity -->
                <h5 class="mt-4">Recent Forum Activity</h5>
                <?php if ($activity_result->num_rows > 0): ?>
                    <ul class="list-group">
                        <?php while ($activity = $activity_result->fetch_assoc()): ?>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <?php if ($activity['type'] == 'thread'): ?>
                                            <i class="fas fa-comment me-2"></i>
                                            Created thread: <a href="thread.php?id=<?php echo $activity['id']; ?>"><?php echo htmlspecialchars($activity['content']); ?></a>
                                        <?php else: ?>
                                            <i class="fas fa-reply me-2"></i>
                                            Posted reply: <?php echo htmlspecialchars($activity['content']); ?>...
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></small>
                                </div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">No recent forum activity.</p>
                <?php endif; ?>
                
                <!-- Recent Announcement Comments -->
                <h5 class="mt-4">Recent Announcement Comments</h5>
                <?php if ($comments_result->num_rows > 0): ?>
                    <ul class="list-group">
                        <?php while ($comment = $comments_result->fetch_assoc()): ?>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <i class="fas fa-comment-dots me-2"></i>
                                        Commented on: <a href="../<?php echo getUserRole(); ?>/announcements.php#announcement-<?php echo $comment['announcement_id']; ?>"><?php echo htmlspecialchars($comment['announcement_title']); ?></a>
                                        <div class="mt-1">
                                            <em><?php echo htmlspecialchars(substr($comment['comment'], 0, 100)) . (strlen($comment['comment']) > 100 ? '...' : ''); ?></em>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?></small>
                                </div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted">No recent announcement comments.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>