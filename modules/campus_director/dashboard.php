<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// Check if user has campus_director role
requireRole('campus_director');
?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-inbox"></i> Pending Reviews</h5>
                <p class="card-text display-4">
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM documents WHERE status = 'pending'");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    echo $row['count'];
                    ?>
                </p>
                <a href="review_inbox.php" class="btn btn-primary">View Inbox</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-check-circle"></i> Approved Documents</h5>
                <p class="card-text display-4">
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM documents WHERE status = 'approved'");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    echo $row['count'];
                    ?>
                </p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-redo"></i> Returned Documents</h5>
                <p class="card-text display-4">
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM documents WHERE status = 'returned'");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    echo $row['count'];
                    ?>
                </p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-file-alt"></i> Recent Document Submissions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Submitted By</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT d.*, u.first_name, u.last_name FROM documents d JOIN users u ON d.submitted_by = u.id ORDER BY d.submitted_at DESC LIMIT 5");
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</td>";
                                    echo "<td>" . date('M j, Y', strtotime($row['submitted_at'])) . "</td>";
                                    echo "<td><span class='badge status-badge " . $row['status'] . "'>" . ucfirst($row['status']) . "</span></td>";
                                    echo "<td><a href='review_document.php?id=" . $row['id'] . "' class='btn btn-sm btn-primary'>Review</a></td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center'>No recent documents</td></tr>";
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