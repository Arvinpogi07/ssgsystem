<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/ai_suggestion.php';

// Check if user has ssg role
requireRole('ssg');

$message = '';
$error = '';
$suggestions = [];
$stats = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['document_text'])) {
    $document_text = $_POST['document_text'];
    
    if (!empty($document_text)) {
        // Analyze document with AI suggestion engine
        $suggestions = AISuggestionEngine::analyzeDocument($document_text);
        $stats = AISuggestionEngine::getDocumentStats($document_text);
        $message = "Document analysis complete. See suggestions below.";
    } else {
        $error = "Please enter document text for analysis.";
    }
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-robot"></i> AI Document Analysis & Chat Assistant</h5>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="document_text" class="form-label">Document Text for Analysis</label>
                        <textarea class="form-control" id="document_text" name="document_text" rows="10" placeholder="Paste your document text here for AI analysis..."><?php echo isset($_POST['document_text']) ? htmlspecialchars($_POST['document_text']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Analyze Document</button>
                </form>
            </div>
        </div>
        
        <?php if (!empty($suggestions) || !empty($stats)): ?>
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-chart-bar"></i> Analysis Results</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($stats)): ?>
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <h5 class="card-title"><?php echo $stats['word_count']; ?></h5>
                                <p class="card-text">Words</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body text-center">
                                <h5 class="card-title"><?php echo $stats['character_count']; ?></h5>
                                <p class="card-text">Characters</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center">
                                <h5 class="card-title"><?php echo $stats['sentence_count']; ?></h5>
                                <p class="card-text">Sentences</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <h5 class="card-title"><?php echo $stats['paragraph_count']; ?></h5>
                                <p class="card-text">Paragraphs</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($suggestions)): ?>
                <div class="alert alert-warning">
                    <h5><i class="fas fa-lightbulb"></i> Suggestions for Improvement</h5>
                    <ul class="mb-0">
                        <?php foreach ($suggestions as $suggestion): ?>
                        <li><?php echo htmlspecialchars($suggestion); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php else: ?>
                <div class="alert alert-success">
                    <h5><i class="fas fa-check-circle"></i> Great Job!</h5>
                    <p class="mb-0">No major issues found in your document. It looks good!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-comments"></i> AI Chat Assistant</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label for="chatInput" class="form-label">Ask me anything about the SSG system:</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="chatInput" placeholder="e.g., How do I upload a document?">
                        <button class="btn btn-primary" type="button" id="chatButton">Ask</button>
                    </div>
                    <div class="form-text">I can help with document submissions, status checks, announcements, feedback, and more.</div>
                </div>
                <div id="chatResponse" class="alert alert-info" style="display: none;"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatButton = document.getElementById('chatButton');
    const chatInput = document.getElementById('chatInput');
    const chatResponse = document.getElementById('chatResponse');
    
    chatButton.addEventListener('click', function() {
        const message = chatInput.value.trim();
        if (message) {
            // Show loading state
            chatButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Thinking...';
            chatButton.disabled = true;
            
            // Call chatbot API
            fetch('../../api/chatbot.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'message=' + encodeURIComponent(message)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    chatResponse.innerHTML = '<strong>Assistant:</strong> ' + data.answer;
                    chatResponse.style.display = 'block';
                } else {
                    chatResponse.innerHTML = '<strong>Error:</strong> ' + (data.error || 'Failed to get response');
                    chatResponse.style.display = 'block';
                }
            })
            .catch(error => {
                chatResponse.innerHTML = '<strong>Error:</strong> Network error - please try again';
                chatResponse.style.display = 'block';
            })
            .finally(() => {
                // Reset button
                chatButton.innerHTML = 'Ask';
                chatButton.disabled = false;
            });
        }
    });
    
    // Allow Enter key to submit
    chatInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            chatButton.click();
        }
    });
});
</script>

<?php
require_once '../../includes/footer.php';
?>