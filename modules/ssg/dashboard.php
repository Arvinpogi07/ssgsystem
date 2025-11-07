<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// Check if user has ssg role
requireRole('ssg');
?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-file-upload"></i> My Documents</h5>
                <p class="card-text display-4">
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM documents WHERE submitted_by = ?");
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    echo $row['count'];
                    ?>
                </p>
                <a href="documents.php" class="btn btn-primary">Submit Document</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-check-circle"></i> Approved</h5>
                <p class="card-text display-4">
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM documents WHERE submitted_by = ? AND status = 'approved'");
                    $stmt->bind_param("i", $user_id);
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
                <h5 class="card-title"><i class="fas fa-redo"></i> Returned</h5>
                <p class="card-text display-4">
                    <?php
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM documents WHERE submitted_by = ? AND status = 'returned'");
                    $stmt->bind_param("i", $user_id);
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
                <h5><i class="fas fa-bullhorn"></i> Latest Announcements</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Date</th>
                                <th>Posted By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT a.*, u.first_name, u.last_name FROM announcements a JOIN users u ON a.posted_by = u.id WHERE a.is_active = 1 ORDER BY a.created_at DESC LIMIT 5");
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                                    echo "<td>" . date('M j, Y', strtotime($row['created_at'])) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3' class='text-center'>No announcements</td></tr>";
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