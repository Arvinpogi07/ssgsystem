<?php
require_once '../../includes/auth.php';
require_once '../../includes/db_connect.php';

// Check if user has adviser or co_adviser role BEFORE output
requireAnyRole(['adviser', 'co_adviser', 'sas']);

// Include header after access control so redirects work properly
require_once '../../includes/header.php';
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
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-file-alt"></i> Document Archive</h5>
                <p class="card-text">View archived documents</p>
                <a href="archived_documents.php" class="btn btn-primary">View Archive</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-robot"></i> SSG AI Assistant</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="adviserAiQuestion" class="form-label">Ask me anything about document review or SSG processes:</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="adviserAiQuestion" placeholder="e.g., How do I review a document?">
                                <button class="btn btn-primary" type="button" id="askAdviserAiButton">Ask</button>
                            </div>
                            <div class="form-text">I can help with document reviews, comments, approvals, and SSG workflows.</div>
                        </div>
                        <div id="adviserAiResponse" class="alert alert-info" style="display: none;"></div>
                    </div>
                    <div class="col-md-4">
                        <h6>Quick Help:</h6>
                        <ul>
                            <li>Document review process</li>
                            <li>Adding comments to documents</li>
                            <li>Approval workflow</li>
                            <li>SSG system navigation</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const askAdviserAiButton = document.getElementById('askAdviserAiButton');
    const adviserAiQuestion = document.getElementById('adviserAiQuestion');
    const adviserAiResponse = document.getElementById('adviserAiResponse');
    
    askAdviserAiButton.addEventListener('click', function() {
        const question = adviserAiQuestion.value.trim();
        if (question) {
            // Show loading state
            askAdviserAiButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Thinking...';
            askAdviserAiButton.disabled = true;
            
            // Call chatbot API
            fetch('../../api/chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'message=' + encodeURIComponent(question)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    adviserAiResponse.innerHTML = '<strong>AI Assistant:</strong> ' + data.answer;
                    adviserAiResponse.style.display = 'block';
                } else {
                    adviserAiResponse.innerHTML = '<strong>Error:</strong> ' + (data.error || 'Failed to get response');
                    adviserAiResponse.style.display = 'block';
                }
            })
            .catch(error => {
                adviserAiResponse.innerHTML = '<strong>Error:</strong> Network error - please try again';
                adviserAiResponse.style.display = 'block';
            })
            .finally(() => {
                // Reset button
                askAdviserAiButton.innerHTML = 'Ask';
                askAdviserAiButton.disabled = false;
            });
        }
    });
    
    // Allow Enter key to submit
    adviserAiQuestion.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            askAdviserAiButton.click();
        }
    });
});
</script>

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