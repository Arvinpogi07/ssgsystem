<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// Check if user has ssg role
requireRole('ssg');
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-folder-open"></i> My Submitted Documents</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Date Submitted</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT * FROM documents WHERE submitted_by = ? ORDER BY submitted_at DESC");
                            $stmt->bind_param("i", $user_id);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                                    echo "<td>" . htmlspecialchars(substr($row['description'], 0, 50)) . (strlen($row['description']) > 50 ? '...' : '') . "</td>";
                                    echo "<td>" . date('M j, Y', strtotime($row['submitted_at'])) . "</td>";
                                    // Compute rollup status from document_reviews
                                    $requiredRoles = ['sas','campus_director'];
                                    $latestByRole = [];
                                    $rs = $conn->prepare("SELECT dr.status, dr.reviewed_at, u.role FROM document_reviews dr JOIN users u ON u.id = dr.reviewer_id WHERE dr.document_id = ? ORDER BY dr.reviewed_at DESC, dr.id DESC");
                                    $did = (int)$row['id'];
                                    $rs->bind_param("i", $did);
                                    $rs->execute();
                                    $rr = $rs->get_result();
                                    while ($r = $rr->fetch_assoc()) {
                                        $role = $r['role'];
                                        if (!isset($latestByRole[$role])) { $latestByRole[$role] = $r['status']; }
                                    }
                                    
                                    $needsChanges = false; 
                                    $approvedCount = 0; 
                                    $totalCount = count($requiredRoles);
                                    
                                    foreach ($requiredRoles as $rrr) {
                                        if (!isset($latestByRole[$rrr])) { 
                                            // Role hasn't reviewed yet, continue
                                            continue; 
                                        } elseif ($latestByRole[$rrr] === 'returned') { 
                                            $needsChanges = true; 
                                            break;
                                        } elseif ($latestByRole[$rrr] === 'approved') {
                                            $approvedCount++;
                                        }
                                    }
                                    
                                    // Determine rollup status
                                    if ($needsChanges) {
                                        echo "<td><span class='badge bg-danger'>Needs Changes</span></td>";
                                    } elseif ($approvedCount == $totalCount) {
                                        echo "<td><span class='badge bg-success'>Approved</span></td>";
                                    } else {
                                        echo "<td><span class='badge bg-warning text-dark'>Pending</span></td>";
                                    }
                                    echo "<td>";
                                    echo "<a href='" . htmlspecialchars($row['file_path']) . "' class='btn btn-sm btn-info me-1' target='_blank'>View</a> ";
                                    echo "<a href='../adviser/document_status.php?id=" . (int)$row['id'] . "' class='btn btn-sm btn-outline-secondary me-1'>Status</a> ";
                                    
                                    // Show latest reviewer comment if present
                                    $review_stmt = $conn->prepare("SELECT comments, screenshot_path FROM document_reviews WHERE document_id = ? AND (comments IS NOT NULL AND comments <> '') ORDER BY reviewed_at DESC LIMIT 1");
                                    $review_stmt->bind_param("i", $row['id']);
                                    $review_stmt->execute();
                                    $review_result = $review_stmt->get_result();
                                    if ($review_result->num_rows > 0) {
                                        $review_row = $review_result->fetch_assoc();
                                        echo "<button class='btn btn-sm btn-warning' data-bs-toggle='modal' data-bs-target='#commentModal" . $row['id'] . "'>View Comments</button>";
                                        echo "<div class='modal fade' id='commentModal" . $row['id'] . "' tabindex='-1' aria-hidden='true'>";
                                        echo "<div class='modal-dialog modal-lg'>";
                                        echo "<div class='modal-content'>";
                                        echo "<div class='modal-header'>";
                                        echo "<h5 class='modal-title'>Reviewer Comments</h5>";
                                        echo "<button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>";
                                        echo "</div>";
                                        echo "<div class='modal-body'>";
                                        echo "<p>" . nl2br(htmlspecialchars($review_row['comments'])) . "</p>";
                                        if (!empty($review_row['screenshot_path'])) {
                                            $shot = htmlspecialchars($review_row['screenshot_path']);
                                            echo "<hr class='my-3'>";
                                            echo "<div class='mb-2 fw-semibold'><i class='fas fa-image me-1'></i> Annotated Screenshot</div>";
                                            echo "<div class='text-center'><img src='".$shot."' alt='Reviewer annotated screenshot' class='img-fluid rounded border' style='max-height:60vh;'></div>";
                                            echo "<div class='mt-2 text-center'><a class='btn btn-sm btn-outline-info' target='_blank' href='".$shot."'><i class='fas fa-external-link-alt'></i> Open Full Size</a></div>";
                                        }
                                        echo "</div>";
                                        echo "<div class='modal-footer'>";
                                        echo "<button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Close</button>";
                                        echo "</div>";
                                        echo "</div>";
                                        echo "</div>";
                                        echo "</div>";
                                    }
                                    
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center'>No documents submitted yet.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3">
                    <a href="documents.php" class="btn btn-primary"><i class="fas fa-file-upload"></i> Submit New Document</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../../includes/footer.php';
?>