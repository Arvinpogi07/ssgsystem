<?php
require_once '../../includes/auth.php';
require_once '../../includes/db_connect.php';

// Check if user has reviewer role
requireAnyRole(['sas', 'campus_director', 'adviser', 'co_adviser']);

// Handle archive/delete actions BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $action = $_POST['action'];
    $id = (int)$_POST['id'];
    
    if ($action === 'archive') {
        $u = $conn->prepare("UPDATE documents SET is_archived = 1 WHERE id = ?");
        $u->bind_param("i", $id);
        $u->execute();
        
        // Return JSON response for AJAX requests
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Document archived successfully.']);
            exit();
        }
    } elseif ($action === 'delete') {
        $d = $conn->prepare("UPDATE documents SET is_deleted = 1 WHERE id = ?");
        $d->bind_param("i", $id);
        $d->execute();
        
        // Return JSON response for AJAX requests
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Document moved to deleted successfully.']);
            exit();
        }
    }
    
    // For non-AJAX requests, redirect as before
    header("Location: review_inbox.php");
    exit();
}

// Include header only after POST handling to avoid output before redirect
require_once '../../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="d-flex align-items-center justify-content-between"><span><i class="fas fa-inbox"></i> Document Review Inbox</span><span class="small"><a href="archived_documents.php" class="btn btn-sm btn-outline-warning me-2"><i class="fas fa-box-archive"></i> Archived</a><a href="deleted_documents.php" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i> Deleted</a></span></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Submitted By</th>
                                <th>Date Submitted</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT d.*, u.first_name, u.last_name FROM documents d JOIN users u ON d.submitted_by = u.id WHERE d.is_deleted = 0 AND d.is_archived = 0 ORDER BY d.submitted_at DESC");
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</td>";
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
                                    
                                    $isOwner = ((int)$row['submitted_by'] === (int)$user_id);
                                    if ($needsChanges) {
                                        echo $isOwner ? "<td><span class='badge bg-danger'>Needs Changes</span></td>" : "<td><span class='badge bg-warning text-dark'>Pending</span></td>";
                                    } elseif ($approvedCount == $totalCount) {
                                        echo "<td><span class='badge bg-success'>Approved</span></td>";
                                    } else {
                                        echo "<td><span class='badge bg-warning text-dark'>Pending</span></td>";
                                    }
                                    echo "<td>";
                                    echo "<a href='review_document.php?id=" . $row['id'] . "' class='btn btn-sm btn-primary me-1'>Review</a> ";
                                    echo "<a href='document_status.php?id=" . $row['id'] . "' class='btn btn-sm btn-outline-secondary me-1'>Status</a> ";
                                    echo "<a href='" . htmlspecialchars($row['file_path']) . "' class='btn btn-sm btn-info me-1' target='_blank'>View</a>";
                                    // Archive / Delete actions
                                    echo "<form method='POST' class='d-inline me-1 delete-form' data-document-id='".(int)$row['id']."'>";
                                    echo "<input type='hidden' name='action' value='archive'>";
                                    echo "<input type='hidden' name='id' value='".(int)$row['id']."'>";
                                    echo "<button class='btn btn-sm btn-warning' onclick=\"return confirm('Archive this document?');\"><i class='fas fa-box-archive'></i></button>";
                                    echo "</form>";
                                    echo "<form method='POST' class='d-inline delete-form' data-document-id='".(int)$row['id']."'>";
                                    echo "<input type='hidden' name='action' value='delete'>";
                                    echo "<input type='hidden' name='id' value='".(int)$row['id']."'>";
                                    echo "<button class='btn btn-sm btn-danger' onclick=\"return confirm('Move this document to Deleted?');\"><i class='fas fa-trash'></i></button>";
                                    echo "</form>";
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='text-center'>No pending documents for review.</td></tr>";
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle delete/archive forms
    const deleteForms = document.querySelectorAll('.delete-form');
    
    deleteForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const documentId = form.getAttribute('data-document-id');
            const action = form.querySelector('input[name="action"]').value;
            const row = form.closest('tr');
            
            // Confirm action
            const confirmMessage = action === 'delete' 
                ? 'Move this document to Deleted?' 
                : 'Archive this document?';
                
            if (!confirm(confirmMessage)) {
                return;
            }
            
            // Disable buttons during submission
            const buttons = form.querySelectorAll('button');
            buttons.forEach(btn => {
                btn.disabled = true;
                btn.innerHTML = action === 'delete' 
                    ? '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Deleting...'
                    : '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Archiving...';
            });
            
            // Submit form via AJAX
            const formData = new FormData(form);
            
            fetch('review_inbox.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    return response.json();
                } else {
                    throw new Error('Network response was not ok');
                }
            })
            .then(data => {
                if (data.success) {
                    // Remove row from table
                    if (row) {
                        row.style.transition = 'opacity 0.3s';
                        row.style.opacity = '0';
                        setTimeout(() => {
                            row.remove();
                            // Check if table is empty and show message
                            const tbody = document.querySelector('tbody');
                            if (tbody && tbody.children.length === 0) {
                                tbody.innerHTML = '<tr><td colspan="5" class="text-center">No pending documents for review.</td></tr>';
                            }
                        }, 300);
                    }
                    
                    // Show success message
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-success alert-dismissible fade show';
                    alertDiv.role = 'alert';
                    alertDiv.innerHTML = data.message +
                        '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    
                    // Insert alert at the top of the container
                    const container = document.querySelector('.col-md-12');
                    if (container) {
                        container.insertBefore(alertDiv, container.firstChild);
                    }
                } else {
                    throw new Error('Server returned error');
                }
            })
            .catch(error => {
                // Re-enable buttons
                buttons.forEach(btn => {
                    btn.disabled = false;
                    btn.innerHTML = action === 'delete' 
                        ? '<i class="fas fa-trash"></i>' 
                        : '<i class="fas fa-box-archive"></i>';
                });
                
                // Show error message
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-danger alert-dismissible fade show';
                alertDiv.role = 'alert';
                alertDiv.innerHTML = 'Error performing action. Please try again.' +
                    '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                
                const container = document.querySelector('.col-md-12');
                if (container) {
                    container.insertBefore(alertDiv, container.firstChild);
                }
            });
        });
    });
});
</script>