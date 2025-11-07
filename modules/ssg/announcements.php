<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/announcement_comments.php';

// Check if user has ssg or admin role
requireAnyRole(['ssg', 'admin']);

$message = '';
$error = '';

// Process comment submission
$comment_result = processCommentSubmission($conn, $user_id, $_POST);
if ($comment_result['success']) {
    $message = $comment_result['message'];
} else if (!$comment_result['success'] && $comment_result['message']) {
    $error = $comment_result['message'];
}

// Process form submission for new announcement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['action']) && !isset($_POST['comment'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];
    
    if (!empty($title) && !empty($content)) {
        $stmt = $conn->prepare("INSERT INTO announcements (title, content, posted_by) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $title, $content, $user_id);
        
        if ($stmt->execute()) {
            // Log activity
            $activity_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
            $action = "Announcement Posted";
            $description = "Posted announcement: " . $title;
            $activity_stmt->bind_param("iss", $user_id, $action, $description);
            $activity_stmt->execute();
            
            $message = "Announcement posted successfully!";
        } else {
            $error = "Error posting announcement.";
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-bullhorn"></i> Post New Announcement</h5>
                <a href="my_announcements.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-user"></i> My Announcements</a>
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
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="content" class="form-label">Content</label>
                        <textarea class="form-control" id="content" name="content" rows="6" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Post Announcement</button>
                </form>
            </div>
        </div>
        
        <!-- Display existing announcements with comments -->
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-list"></i> Recent Announcements</h5>
            </div>
            <div class="card-body" style="max-height: 60vh; overflow-y: auto;">
                <?php
                $stmt = $conn->prepare("SELECT a.*, u.first_name, u.last_name, u.id as posted_by FROM announcements a JOIN users u ON a.posted_by = u.id WHERE a.is_deleted = 0 ORDER BY a.created_at DESC LIMIT 10");
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<div class='mb-4 p-3 border rounded'>";
                        echo "<h6>" . htmlspecialchars($row['title']) . "</h6>";
                        echo "<p class='small text-muted mb-1'>" . date('M j, Y g:i A', strtotime($row['created_at'])) . " by <a href='../forum/profile.php?id=" . $row['posted_by'] . "'>" . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</a></p>";
                        echo "<p>" . nl2br(htmlspecialchars($row['content'])) . "</p>";
                        
                        // Display comments section
                        echo "<hr>";
                        echo "<h6>Comments:</h6>";
                        echo displayAnnouncementComments($conn, $row['id']);
                        echo displayCommentForm($row['id']);
                        
                        echo "</div>";
                    }
                } else {
                    echo "<p class='text-center'>No announcements yet.</p>";
                }
                ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle"></i> Information</h5>
            </div>
            <div class="card-body">
                <p>All SSG members can post announcements and comment on any announcement.</p>
                <p>Comments are visible to all users with access to announcements.</p>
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