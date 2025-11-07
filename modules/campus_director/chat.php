<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';

// Check if user has campus_director role
requireRole('campus_director');

// Handle archive/unarchive actions
if (isset($_POST['action']) && isset($_POST['contact_id'])) {
    $contact_id = intval($_POST['contact_id']);
    $action = $_POST['action'];
    
    if ($action === 'archive') {
        // Archive contact
        $archive_stmt = $conn->prepare("INSERT IGNORE INTO chat_archived_contacts (user_id, archived_user_id) VALUES (?, ?)");
        $archive_stmt->bind_param("ii", $user_id, $contact_id);
        $archive_stmt->execute();
    } else if ($action === 'unarchive') {
        // Unarchive contact
        $unarchive_stmt = $conn->prepare("DELETE FROM chat_archived_contacts WHERE user_id = ? AND archived_user_id = ?");
        $unarchive_stmt->bind_param("ii", $user_id, $contact_id);
        $unarchive_stmt->execute();
    } else if ($action === 'hide') {
        // Hide contact
        $hide_stmt = $conn->prepare("INSERT IGNORE INTO chat_hidden_contacts (user_id, hidden_user_id) VALUES (?, ?)");
        $hide_stmt->bind_param("ii", $user_id, $contact_id);
        $hide_stmt->execute();
    } else if ($action === 'unhide') {
        // Unhide contact
        $unhide_stmt = $conn->prepare("DELETE FROM chat_hidden_contacts WHERE user_id = ? AND hidden_user_id = ?");
        $unhide_stmt->bind_param("ii", $user_id, $contact_id);
        $unhide_stmt->execute();
    }
    
    // Redirect to avoid resubmission
    // If we were chatting with the archived contact, redirect to contact list
    // Otherwise, stay on the current page
    if (isset($_GET['recipient']) && intval($_GET['recipient']) == $contact_id) {
        // We were chatting with the archived contact, redirect to contact list
        header("Location: chat.php" . ($view_archived ? '?archived=1' : ''));
    } else {
        // We were not chatting with this contact, stay on current page
        $current_url = "chat.php";
        $params = [];
        if ($view_archived) {
            $params[] = "archived=1";
        }
        if (isset($_GET['recipient']) && intval($_GET['recipient']) != $contact_id) {
            $params[] = "recipient=" . intval($_GET['recipient']);
        }
        if (!empty($params)) {
            $current_url .= "?" . implode("&", $params);
        }
        header("Location: " . $current_url);
    }
    exit();
}

// Check if we're viewing archived contacts
$view_archived = isset($_GET['archived']) && $_GET['archived'] == '1';

// Get list of users to chat with
if ($view_archived) {
    // Get archived contacts
    $recipients_stmt = $conn->prepare("SELECT u.id, u.first_name, u.last_name, u.role FROM users u JOIN chat_archived_contacts cac ON u.id = cac.archived_user_id WHERE cac.user_id = ? ORDER BY u.role, u.first_name");
    $recipients_stmt->bind_param("i", $user_id);
} else {
    // Get non-archived, non-hidden contacts
    $recipients_stmt = $conn->prepare("SELECT id, first_name, last_name, role FROM users WHERE id != ? AND id NOT IN (SELECT hidden_user_id FROM chat_hidden_contacts WHERE user_id = ?) AND id NOT IN (SELECT archived_user_id FROM chat_archived_contacts WHERE user_id = ?) ORDER BY role, first_name");
    $recipients_stmt->bind_param("iii", $user_id, $user_id, $user_id);
}
$recipients_stmt->execute();
$recipients_result = $recipients_stmt->get_result();
?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-users"></i> <?php echo $view_archived ? 'Archived Contacts' : 'Chat Contacts'; ?></h5>
                <div>
                    <a href="chat.php<?php echo $view_archived ? '' : '?archived=1'; ?>" class="btn btn-sm btn-outline-secondary">
                        <?php echo $view_archived ? 'Active Contacts' : 'Archived Contacts'; ?>
                    </a>
                    <a href="../manage_hidden_contacts.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-cog"></i> Manage Hidden
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="list-group">
                    <?php
                    if ($recipients_result->num_rows > 0) {
                        while ($recipient = $recipients_result->fetch_assoc()) {
                            // Unread messages from contact to student
                            $unread_stmt = $conn->prepare("SELECT COUNT(*) c FROM chat_messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
                            $unread_stmt->bind_param("ii", $recipient['id'], $user_id);
                            $unread_stmt->execute();
                            $unread_count = $unread_stmt->get_result()->fetch_assoc()['c'] ?? 0;

                            // Last message between both
                            $last_stmt = $conn->prepare("SELECT sender_id, message, created_at FROM chat_messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1");
                            $last_stmt->bind_param("iiii", $user_id, $recipient['id'], $recipient['id'], $user_id);
                            $last_stmt->execute();
                            $last = $last_stmt->get_result()->fetch_assoc();
                            $last_preview = '';
                            if ($last) {
                                $who = ((int)$last['sender_id'] === (int)$user_id) ? 'You: ' : '';
                                $last_preview = $who . mb_strimwidth($last['message'], 0, 40, '…') . " · " . date('g:i A', strtotime($last['created_at']));
                            }

                            echo "<div class='list-group-item list-group-item-action'>";
                            echo "<div class='d-flex align-items-start justify-content-between'>";
                            echo "<a href='chat.php?recipient=" . $recipient['id'] . "' class='flex-grow-1 me-2'>";
                            echo "<div class='fw-semibold'>" . htmlspecialchars($recipient['first_name'] . " " . $recipient['last_name']) . "</div>";
                            $roleLabel = ucfirst(str_replace('_', ' ', $recipient['role']));
                            echo "<div class='small text-muted'>" . ($last_preview ? htmlspecialchars($last_preview) : htmlspecialchars($roleLabel)) . "</div>";
                            echo "</a>";
                            echo "<div class='text-end'>";
                            echo "<span class='badge bg-secondary me-2'>" . $roleLabel . "</span>";
                            if ($unread_count > 0) {
                                echo "<span class='badge bg-danger'>" . (int)$unread_count . "</span>";
                            }
                            
                            // Three-dot menu for contact actions
                            echo "<div class='dropdown d-inline-block'>";
                            echo "<button class='btn btn-sm btn-link text-muted dropdown-toggle' type='button' id='contactMenu" . $recipient['id'] . "' data-bs-toggle='dropdown' aria-expanded='false'>";
                            echo "<i class='fas fa-ellipsis-v'></i>";
                            echo "</button>";
                            echo "<ul class='dropdown-menu dropdown-menu-end'>";
                            
                            if ($view_archived) {
                                // Options for archived contacts
                                echo "<li><form method='POST' style='display: inline;'><input type='hidden' name='contact_id' value='" . $recipient['id'] . "'><input type='hidden' name='action' value='unarchive'><button class='dropdown-item' type='submit'><i class='fas fa-archive me-2'></i> Unarchive</button></form></li>";
                            } else {
                                // Options for active contacts
                                echo "<li><form method='POST' style='display: inline;'><input type='hidden' name='contact_id' value='" . $recipient['id'] . "'><input type='hidden' name='action' value='archive'><button class='dropdown-item' type='submit'><i class='fas fa-archive me-2'></i> Archive</button></form></li>";
                            }
                            
                            echo "<li><form method='POST' style='display: inline;'><input type='hidden' name='contact_id' value='" . $recipient['id'] . "'><input type='hidden' name='action' value='hide'><button class='dropdown-item' type='submit'><i class='fas fa-eye-slash me-2'></i> Hide</button></form></li>";
                            echo "<li><hr class='dropdown-divider'></li>";
                            echo "<li><a class='dropdown-item' href='../forum/profile.php?id=" . $recipient['id'] . "'><i class='fas fa-user me-2'></i> View Profile</a></li>";
                            echo "</ul>";
                            echo "</div>";
                            
                            echo "</div>";
                            echo "</div>";
                            echo "</div>";
                        }
                    } else {
                        echo "<p class='text-center'>" . ($view_archived ? "No archived contacts." : "No available contacts.") . "</p>";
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
                    
                    <!-- Typing indicator -->
                    <div id="typingIndicator" class="mb-2 text-start" style="display: none;">
                        <small class="text-muted">
                            <span id="typingUser"></span> is typing...
                            <span class="typing-dots">
                                <span>.</span>
                                <span>.</span>
                                <span>.</span>
                            </span>
                        </small>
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

<script src="../../assets/js/chat_realtime.js"></script>

<?php
require_once '../../includes/footer.php';
?>