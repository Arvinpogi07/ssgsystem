<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/announcement_comments.php';

// Check if user has student role
requireRole('student');

$message = '';
$error = '';

// Process comment submission
$comment_result = processCommentSubmission($conn, $user_id, $_POST);
if ($comment_result['success'] && $comment_result['message']) {
    $message = $comment_result['message'];
} else if (!$comment_result['success'] && $comment_result['message']) {
    $error = $comment_result['message'];
}
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-bullhorn"></i> Announcements</h5>
            </div>
            <div class="card-body" style="max-height: 70vh; overflow-y: auto;">
                <?php if (isset($message)): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php
                $stmt = $conn->prepare("SELECT a.*, u.first_name, u.last_name, u.id as posted_by FROM announcements a JOIN users u ON a.posted_by = u.id WHERE a.is_active = 1 AND a.is_deleted = 0 ORDER BY a.created_at DESC");
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<div class='card mb-4'>";
                        echo "<div class='card-body'>";
                        echo "<h5 class='card-title'>" . htmlspecialchars($row['title']) . "</h5>";
                        echo "<p class='card-text'>" . nl2br(htmlspecialchars($row['content'])) . "</p>";
                        echo "<p class='text-muted small'>Posted by <a href='../forum/profile.php?id=" . $row['posted_by'] . "'>" . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</a> on " . date('M j, Y g:i A', strtotime($row['created_at'])) . "</p>";
                        
                        // Display comments
                        echo "<hr>";
                        echo "<h6>Comments:</h6>";
                        echo displayAnnouncementComments($conn, $row['id']);
                        echo displayCommentForm($row['id']);
                        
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

<script>
// Add mention functionality
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners to all mention input fields
    const mentionInputs = document.querySelectorAll('.mention-input');
    mentionInputs.forEach(input => {
        // Create suggestions container if it doesn't exist
        let suggestionsContainer = input.nextElementSibling;
        if (!suggestionsContainer || !suggestionsContainer.classList.contains('mention-suggestions')) {
            suggestionsContainer = document.createElement('div');
            suggestionsContainer.className = 'mention-suggestions';
            suggestionsContainer.style.display = 'none';
            input.parentNode.insertBefore(suggestionsContainer, input.nextSibling);
        }
        
        let currentSuggestions = [];
        let selectedIndex = -1;
        
        input.addEventListener('input', function(e) {
            const value = e.target.value;
            const caretPosition = e.target.selectionStart;
            const textBeforeCaret = value.substring(0, caretPosition);
            const mentionMatch = textBeforeCaret.match(/@\w*$/);
            
            if (mentionMatch) {
                const query = mentionMatch[0].substring(1); // Remove the @ symbol
                showSuggestions(query, suggestionsContainer, input);
            } else {
                hideSuggestions(suggestionsContainer);
                currentSuggestions = [];
                selectedIndex = -1;
            }
        });
        
        input.addEventListener('keydown', function(e) {
            if (currentSuggestions.length > 0) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = (selectedIndex + 1) % currentSuggestions.length;
                    updateSelection(suggestionsContainer, selectedIndex);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = (selectedIndex - 1 + currentSuggestions.length) % currentSuggestions.length;
                    updateSelection(suggestionsContainer, selectedIndex);
                } else if (e.key === 'Enter' && selectedIndex >= 0) {
                    e.preventDefault();
                    selectSuggestion(currentSuggestions[selectedIndex], input);
                    hideSuggestions(suggestionsContainer);
                    currentSuggestions = [];
                    selectedIndex = -1;
                } else if (e.key === 'Escape') {
                    hideSuggestions(suggestionsContainer);
                    currentSuggestions = [];
                    selectedIndex = -1;
                }
            }
        });
        
        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!input.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                hideSuggestions(suggestionsContainer);
                currentSuggestions = [];
                selectedIndex = -1;
            }
        });
    });
    
    function showSuggestions(query, container, input) {
        // In a real implementation, this would fetch users from the server
        // For now, we'll simulate with a static list
        fetch('../../api/get_users.php?query=' + encodeURIComponent(query))
            .then(response => response.json())
            .then(users => {
                if (users.length > 0) {
                    currentSuggestions = users;
                    selectedIndex = -1;
                    
                    let html = '<div class="list-group">';
                    users.forEach((user, index) => {
                        html += `<button type="button" class="list-group-item list-group-item-action" data-index="${index}" data-username="${user.username}" data-fullname="${user.first_name} ${user.last_name}">
                                    <strong>${user.first_name} ${user.last_name}</strong> (@${user.username})
                                 </button>`;
                    });
                    html += '</div>';
                    
                    container.innerHTML = html;
                    container.style.display = 'block';
                    
                    // Add event listeners to suggestion items
                    container.querySelectorAll('button').forEach(button => {
                        button.addEventListener('click', function() {
                            selectSuggestion({
                                username: this.dataset.username,
                                first_name: this.dataset.fullname.split(' ')[0],
                                last_name: this.dataset.fullname.split(' ')[1]
                            }, input);
                            hideSuggestions(container);
                            currentSuggestions = [];
                            selectedIndex = -1;
                        });
                    });
                } else {
                    container.innerHTML = '<div class="list-group"><div class="list-group-item text-muted">No users found</div></div>';
                    container.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error fetching users:', error);
            });
    }
    
    function hideSuggestions(container) {
        container.style.display = 'none';
    }
    
    function updateSelection(container, index) {
        const items = container.querySelectorAll('button');
        items.forEach((item, i) => {
            if (i === index) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });
    }
    
    function selectSuggestion(user, input) {
        const value = input.value;
        const caretPosition = input.selectionStart;
        const textBeforeCaret = value.substring(0, caretPosition);
        const textAfterCaret = value.substring(caretPosition);
        
        const mentionMatch = textBeforeCaret.match(/@\w*$/);
        if (mentionMatch) {
            const mentionStart = textBeforeCaret.lastIndexOf(mentionMatch[0]);
            const newText = textBeforeCaret.substring(0, mentionStart) + '@' + user.username + ' ' + textAfterCaret;
            
            input.value = newText;
            const newCaretPosition = mentionStart + user.username.length + 2;
            input.setSelectionRange(newCaretPosition, newCaretPosition);
            input.focus();
        }
    }
});
</script>

<?php
require_once '../../includes/footer.php';
?>