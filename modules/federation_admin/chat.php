<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// Check if user has proper role
requireAnyRole(['admin', 'sas', 'campus_director', 'adviser', 'co_adviser', 'federation_admin']);

// Get list of users to chat with
$recipients_stmt = $conn->prepare("SELECT id, first_name, last_name, role FROM users WHERE id != ? AND id NOT IN (SELECT hidden_user_id FROM chat_hidden_contacts WHERE user_id = ?) ORDER BY role, first_name");
$recipients_stmt->bind_param("ii", $user_id, $user_id);
$recipients_stmt->execute();
$recipients_result = $recipients_stmt->get_result();
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-users"></i> Chat Contacts</h5>
                <a href="../manage_hidden_contacts.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-cog"></i> Manage Hidden Contacts
                </a>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php
                    if ($recipients_result->num_rows > 0) {
                        while ($recipient = $recipients_result->fetch_assoc()) {
                            $unread_stmt = $conn->prepare("SELECT COUNT(*) c FROM chat_messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
                            $unread_stmt->bind_param("ii", $recipient['id'], $user_id);
                            $unread_stmt->execute();
                            $unread_count = $unread_stmt->get_result()->fetch_assoc()['c'] ?? 0;

                            $last_stmt = $conn->prepare("SELECT sender_id, message, created_at FROM chat_messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1");
                            $last_stmt->bind_param("iiii", $user_id, $recipient['id'], $recipient['id'], $user_id);
                            $last_stmt->execute();
                            $last = $last_stmt->get_result()->fetch_assoc();
                            $last_preview = '';
                            if ($last) {
                                $who = ((int)$last['sender_id'] === (int)$user_id) ? 'You: ' : '';
                                $last_preview = $who . mb_strimwidth($last['message'], 0, 40, '…') . " · " . date('g:i A', strtotime($last['created_at']));
                            }

                            echo "<a href='chat.php?recipient=" . $recipient['id'] . "' class='list-group-item list-group-item-action'>";
                            echo "<div class='d-flex align-items-start justify-content-between'>";
                            echo "<div>";
                            echo "<div class='fw-semibold'>" . htmlspecialchars($recipient['first_name'] . " " . $recipient['last_name']) . "</div>";
                            $roleLabel = ucfirst(str_replace('_', ' ', $recipient['role']));
                            echo "<div class='small text-muted'>" . ($last_preview ? htmlspecialchars($last_preview) : htmlspecialchars($roleLabel)) . "</div>";
                            echo "</div>";
                            echo "<div class='text-end'>";
                            echo "<span class='badge bg-secondary me-2'>" . $roleLabel . "</span>";
                            if ($unread_count > 0) {
                                echo "<span class='badge bg-danger'>" . (int)$unread_count . "</span>";
                            }
                            echo "<button type='button' class='btn btn-sm btn-link text-danger hide-contact' data-user-id='" . (int)$recipient['id'] . "' title='Hide contact'>&times;</button>";
                            echo "</div>";
                            echo "</div>";
                            echo "</a>";
                        }
                    } else {
                        echo "<p class='text-center'>No available contacts.</p>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-comments"></i> Chat</h5>
            </div>
            <div class="card-body">
                <?php if (isset($_GET['recipient'])): 
                    $recipient_id = intval($_GET['recipient']);
                    // Get recipient info
                    $recipient_stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
                    $recipient_stmt->bind_param("i", $recipient_id);
                    $recipient_stmt->execute();
                    $recipient_result = $recipient_stmt->get_result();
                    $recipient = $recipient_result->fetch_assoc();
                    
                    // Mark messages as read
                    $mark_read_stmt = $conn->prepare("UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
                    $mark_read_stmt->bind_param("ii", $recipient_id, $user_id);
                    $mark_read_stmt->execute();
                ?>
                    <div class="chat-header mb-3">
                        <h6>Chat with <?php echo htmlspecialchars($recipient['first_name'] . " " . $recipient['last_name']); ?></h6>
                    </div>
                    
                    <div class="chat-messages mb-3" id="chatMessages" style="height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px;">
                        <?php
                        // Get chat history
                        $chat_stmt = $conn->prepare("SELECT cm.*, u.first_name, u.last_name FROM chat_messages cm JOIN users u ON cm.sender_id = u.id WHERE (cm.sender_id = ? AND cm.receiver_id = ?) OR (cm.sender_id = ? AND cm.receiver_id = ?) ORDER BY cm.created_at ASC");
                        $chat_stmt->bind_param("iiii", $user_id, $recipient_id, $recipient_id, $user_id);
                        $chat_stmt->execute();
                        $chat_result = $chat_stmt->get_result();
                        
                        if ($chat_result->num_rows > 0) {
                            while ($message = $chat_result->fetch_assoc()) {
                                $is_me = $message['sender_id'] == $user_id;
                                echo "<div class='mb-2 " . ($is_me ? "text-end" : "text-start") . "'>";
                                if (!$is_me) {
                                    echo "<small class='text-muted'>" . htmlspecialchars($message['first_name']) . ":</small><br>";
                                }
                                echo "<div class='d-inline-block p-2 rounded " . ($is_me ? "bg-primary text-white" : "bg-light") . "'>";
                                echo nl2br(htmlspecialchars($message['message']));
                                echo "</div>";
                                echo "<br><small class='text-muted'>" . date('g:i A', strtotime($message['created_at'])) . (($is_me && (int)$message['is_read'] === 1) ? " · Seen" : "") . "</small>";
                                echo "</div>";
                            }
                        } else {
                            echo "<p class='text-center text-muted'>No messages yet. Start a conversation!</p>";
                        }
                        ?>
                    </div>
                    
                    <form id="chatForm">
                        <div class="input-group">
                            <input type="text" class="form-control" id="messageInput" placeholder="Type your message..." required>
                            <input type="hidden" id="recipientId" value="<?php echo $recipient_id; ?>">
                            <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Send</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center">
                        <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                        <h5>Select a contact to start chatting</h5>
                        <p class="text-muted">Choose a recipient from the contacts list to begin a conversation.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatForm = document.getElementById('chatForm');
    const messageInput = document.getElementById('messageInput');
    const recipientId = document.getElementById('recipientId');
    const chatMessages = document.getElementById('chatMessages');
    const submitButton = document.querySelector('#chatForm button[type="submit"]');
    
    // Scroll to bottom of chat
    chatMessages.scrollTop = chatMessages.scrollHeight;
    
    // Handle form submission
    if (chatForm) {
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const message = messageInput.value.trim();
            const recipient = recipientId.value;
            
            if (message && recipient) {
                // Send message via AJAX
                fetch('send_message.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'recipient_id=' + encodeURIComponent(recipient) + '&message=' + encodeURIComponent(message)
                })
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(text => {
                            throw new Error(text || 'Network response was not ok');
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Clear input
                        messageInput.value = '';
                        
                        // Add message to chat
                        const messageDiv = document.createElement('div');
                        messageDiv.className = 'mb-2 text-end';
                        messageDiv.innerHTML = `
                            <div class='d-inline-block p-2 rounded bg-primary text-white'>
                                ${message.replace(/\n/g, '<br>')}
                            </div>
                            <br><small class='text-muted'>Just now</small>
                        `;
                        chatMessages.appendChild(messageDiv);
                        
                        // Scroll to bottom
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                        alert('Message delivered successfully.');
                    } else {
                        alert((data && data.error) ? ('Error: ' + data.error) : 'Failed to send message.');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to send message. Please try again.');
                })
                .finally(() => {
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.innerHTML = '<i class="fas fa-paper-plane"></i> Send';
                    }
                });
            }
        });
    }
    // Hide contact
    document.querySelectorAll('.hide-contact').forEach(btn => {
        btn.addEventListener('click', function(e){
            e.preventDefault();
            const id = this.getAttribute('data-user-id');
            if (!confirm('Hide this contact from your list?')) return;
            const params = new URLSearchParams();
            params.append('contact_id', id);
            params.append('action', 'hide');
            fetch('../chat_hide_contact.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: params.toString() })
                .then(r => r.json())
                .then(data => { if (data.success) { this.closest('a.list-group-item').remove(); } else { alert('Failed to hide contact'); } });
        });
    });
});
</script>

<?php
require_once '../../includes/footer.php';
?>