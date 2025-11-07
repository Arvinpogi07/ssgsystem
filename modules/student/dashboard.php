<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// Check if user has student role
requireRole('student');
?>

<div class="row">
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-bullhorn"></i> Latest Announcements</h5>
            </div>
            <div class="card-body">
                <?php
                $stmt = $conn->prepare("SELECT a.*, u.first_name, u.last_name FROM announcements a JOIN users u ON a.posted_by = u.id WHERE a.is_active = 1 ORDER BY a.created_at DESC LIMIT 5");
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<div class='card mb-3'>";
                        echo "<div class='card-body'>";
                        echo "<h5 class='card-title'>" . htmlspecialchars($row['title']) . "</h5>";
                        echo "<p class='card-text'>" . nl2br(htmlspecialchars($row['content'])) . "</p>";
                        echo "<p class='text-muted small'>Posted by " . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . " on " . date('M j, Y g:i A', strtotime($row['created_at'])) . "</p>";
                        echo "</div>";
                        echo "</div>";
                    }
                } else {
                    echo "<p class='text-center'>No announcements available.</p>";
                }
                ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-comment-dots"></i> Submit Feedback</h5>
                <p class="card-text">Have a concern or suggestion? Let us know!</p>
                <a href="feedback.php" class="btn btn-primary">Submit Feedback</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-comments"></i> Chat Support</h5>
                <p class="card-text">Need help? Chat with our support team.</p>
                <a href="chat.php" class="btn btn-primary">Chat Now</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <h5 class="card-title"><i class="fas fa-robot"></i> AI Assistant</h5>
                <p class="card-text">Get instant help with SSG system questions.</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#aiAssistantModal">Ask AI</button>
            </div>
        </div>
    </div>
</div>

<!-- AI Assistant Modal -->
<div class="modal fade" id="aiAssistantModal" tabindex="-1" aria-labelledby="aiAssistantModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="aiAssistantModalLabel"><i class="fas fa-robot"></i> SSG AI Assistant</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="aiQuestion" class="form-label">What would you like to know?</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="aiQuestion" placeholder="e.g., How do I submit feedback?">
                        <button class="btn btn-primary" type="button" id="askAiButton">Ask</button>
                    </div>
                    <div class="form-text">I can help with announcements, feedback, chat, documents, and more.</div>
                </div>
                <div id="aiResponse" class="alert alert-info" style="display: none;"></div>
                
                <div class="mt-4">
                    <h6>Common Questions:</h6>
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-secondary btn-sm common-question" data-question="How do I submit feedback?">How do I submit feedback?</button>
                        <button class="btn btn-outline-secondary btn-sm common-question" data-question="How do I view announcements?">How do I view announcements?</button>
                        <button class="btn btn-outline-secondary btn-sm common-question" data-question="How do I use the chat system?">How do I use the chat system?</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const askAiButton = document.getElementById('askAiButton');
    const aiQuestion = document.getElementById('aiQuestion');
    const aiResponse = document.getElementById('aiResponse');
    const commonQuestions = document.querySelectorAll('.common-question');
    
    function askAi(question) {
        if (question) {
            // Show loading state
            askAiButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
            askAiButton.disabled = true;
            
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
                    aiResponse.innerHTML = '<strong>AI Assistant:</strong> ' + data.answer;
                    aiResponse.style.display = 'block';
                } else {
                    aiResponse.innerHTML = '<strong>Error:</strong> ' + (data.error || 'Failed to get response');
                    aiResponse.style.display = 'block';
                }
            })
            .catch(error => {
                aiResponse.innerHTML = '<strong>Error:</strong> Network error - please try again';
                aiResponse.style.display = 'block';
            })
            .finally(() => {
                // Reset button
                askAiButton.innerHTML = 'Ask';
                askAiButton.disabled = false;
            });
        }
    }
    
    askAiButton.addEventListener('click', function() {
        askAi(aiQuestion.value.trim());
    });
    
    // Allow Enter key to submit
    aiQuestion.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            askAi(aiQuestion.value.trim());
        }
    });
    
    // Handle common questions
    commonQuestions.forEach(button => {
        button.addEventListener('click', function() {
            const question = this.getAttribute('data-question');
            aiQuestion.value = question;
            askAi(question);
        });
    });
});
</script>
<?php
require_once '../../includes/footer.php';
?>