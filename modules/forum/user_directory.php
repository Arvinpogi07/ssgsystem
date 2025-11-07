<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/forum_functions.php';

// Pagination variables
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20; // Users per page
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query based on search
if (!empty($search)) {
    $stmt = $conn->prepare("SELECT id, username, first_name, last_name, role, campus, profile_picture FROM users WHERE (first_name LIKE ? OR last_name LIKE ? OR username LIKE ?) AND is_active = 1 ORDER BY first_name, last_name LIMIT ? OFFSET ?");
    $searchTerm = "%$search%";
    $stmt->bind_param("ssssi", $searchTerm, $searchTerm, $searchTerm, $limit, $offset);
} else {
    $stmt = $conn->prepare("SELECT id, username, first_name, last_name, role, campus, profile_picture FROM users WHERE is_active = 1 ORDER BY first_name, last_name LIMIT ? OFFSET ?");
    $stmt->bind_param("ii", $limit, $offset);
}

$stmt->execute();
$result = $stmt->get_result();

// Get total count for pagination
if (!empty($search)) {
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE (first_name LIKE ? OR last_name LIKE ? OR username LIKE ?) AND is_active = 1");
    $countStmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
} else {
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE is_active = 1");
}
$countStmt->execute();
$countResult = $countStmt->get_result();
$totalUsers = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalUsers / $limit);
?>

<div class="row">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Forum</a></li>
                <li class="breadcrumb-item active" aria-current="page">User Directory</li>
            </ol>
        </nav>
        
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-users"></i> User Directory</h5>
                <form method="GET" class="d-flex">
                    <input type="text" name="search" class="form-control form-control-sm me-2" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-search"></i></button>
                </form>
            </div>
            <div class="card-body">
                <?php if ($result->num_rows > 0): ?>
                    <div class="row">
                        <?php while ($user = $result->fetch_assoc()): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 user-directory-card">
                                    <div class="card-body text-center">
                                        <div class="profile-picture-container mx-auto mb-2">
                                            <?php if (!empty($user['profile_picture'])): ?>
                                                <img src="../../<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile" class="img-fluid rounded-circle" style="width: 80px; height: 80px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-secondary profile-picture-placeholder d-flex align-items-center justify-content-center rounded-circle">
                                                    <span class="text-white" style="font-size: 2rem;"><?php echo strtoupper(substr($user['first_name'], 0, 1)); ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <h6 class="card-title mb-1"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                                        <p class="card-text small text-muted mb-1">@<?php echo htmlspecialchars($user['username']); ?></p>
                                        <span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span>
                                        <p class="card-text small text-muted mt-1"><?php echo htmlspecialchars($user['campus']); ?></p>
                                        <a href="profile.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary mt-2">View Profile</a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="User directory pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h5>No users found</h5>
                        <p class="text-muted">
                            <?php if (!empty($search)): ?>
                                No users match your search for "<?php echo htmlspecialchars($search); ?>". 
                                <a href="user_directory.php">View all users</a>
                            <?php else: ?>
                                There are no registered users in the system.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>