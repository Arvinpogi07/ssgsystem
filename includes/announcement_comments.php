<?php
/**
 * Shared functions for handling announcement comments
 */

/**
 * Display comments for an announcement
 * @param mysqli $conn Database connection
 * @param int $announcement_id The announcement ID
 * @return string HTML for the comments section
 */
function displayAnnouncementComments($conn, $announcement_id) {
    $html = '';
    
    // Fetch comments for this announcement with user role information
    $comment_stmt = $conn->prepare("SELECT ac.*, u.first_name, u.last_name, u.role, u.id as user_id FROM announcement_comments ac JOIN users u ON ac.user_id = u.id WHERE ac.announcement_id = ? ORDER BY ac.created_at ASC");
    $comment_stmt->bind_param("i", $announcement_id);
    $comment_stmt->execute();
    $comment_result = $comment_stmt->get_result();
    
    // Wrap comments in a scrollable container
    $html .= "<div class='comments-container' style='max-height: 300px; overflow-y: auto; padding-right: 10px;'>";
    
    if ($comment_result->num_rows > 0) {
        while ($comment_row = $comment_result->fetch_assoc()) {
            $role_badge = '';
            switch ($comment_row['role']) {
                case 'admin':
                    $role_badge = '<span class="badge bg-danger ms-2">Admin</span>';
                    break;
                case 'campus_director':
                    $role_badge = '<span class="badge bg-success ms-2">Director</span>';
                    break;
                case 'ssg':
                    $role_badge = '<span class="badge bg-primary ms-2">SSG</span>';
                    break;
                case 'adviser':
                case 'co_adviser':
                    $role_badge = '<span class="badge bg-info ms-2">Adviser</span>';
                    break;
                case 'student':
                    $role_badge = '<span class="badge bg-secondary ms-2">Student</span>';
                    break;
                default:
                    $role_badge = '<span class="badge bg-secondary ms-2">' . ucfirst($comment_row['role']) . '</span>';
            }
            
            // Process mentions in comment
            $processed_comment = processCommentMentions($conn, $comment_row['comment']);
            
            $html .= "<div class='mb-2 p-2 bg-light rounded'>";
            $html .= "<div class='d-flex justify-content-between'>";
            $html .= "<div><strong><a href='../forum/profile.php?id=" . $comment_row['user_id'] . "' class='text-decoration-none'>" . htmlspecialchars($comment_row['first_name'] . " " . $comment_row['last_name']) . "</a></strong>" . $role_badge . "</div>";
            $html .= "<small class='text-muted'>" . date('M j, Y g:i A', strtotime($comment_row['created_at'])) . "</small>";
            $html .= "</div>";
            $html .= "<p class='mb-0 mt-1'>" . $processed_comment . "</p>";
            $html .= "</div>";
        }
    } else {
        $html .= "<p class='text-muted small'>No comments yet.</p>";
    }
    
    $html .= "</div>"; // Close scrollable container
    
    return $html;
}

/**
 * Process mentions in a comment and convert them to links
 * @param mysqli $conn Database connection
 * @param string $comment The comment text
 * @return string Processed comment with mention links
 */
function processCommentMentions($conn, $comment) {
    // Find all mentions in the format @username
    $pattern = '/@(\w+)/';
    $callback = function($matches) use ($conn) {
        $username = $matches[1];
        // Check if user exists
        $user_stmt = $conn->prepare("SELECT id, first_name, last_name FROM users WHERE username = ?");
        $user_stmt->bind_param("s", $username);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();
        
        if ($user_result->num_rows > 0) {
            $user = $user_result->fetch_assoc();
            return "<a href='../forum/profile.php?id=" . $user['id'] . "' class='text-primary fw-bold'>@" . htmlspecialchars($user['first_name'] . '_' . $user['last_name']) . "</a>";
        }
        
        // If user not found, return the original mention
        return "@" . htmlspecialchars($username);
    };
    
    return preg_replace_callback($pattern, $callback, htmlspecialchars($comment));
}

/**
 * Extract mentioned users from comment text
 * @param mysqli $conn Database connection
 * @param string $comment The comment text
 * @return array Array of user IDs that were mentioned
 */
function extractMentionedUsers($conn, $comment) {
    $mentioned_users = [];
    $pattern = '/@(\w+)/';
    preg_match_all($pattern, $comment, $matches);
    
    if (!empty($matches[1])) {
        foreach ($matches[1] as $username) {
            $user_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $user_stmt->bind_param("s", $username);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            
            if ($user_result->num_rows > 0) {
                $user = $user_result->fetch_assoc();
                $mentioned_users[] = $user['id'];
            }
        }
    }
    
    return $mentioned_users;
}

/**
 * Save mentions for a comment
 * @param mysqli $conn Database connection
 * @param int $comment_id The comment ID
 * @param array $mentioned_users Array of mentioned user IDs
 */
function saveCommentMentions($conn, $comment_id, $mentioned_users) {
    foreach ($mentioned_users as $user_id) {
        $mention_stmt = $conn->prepare("INSERT IGNORE INTO comment_mentions (comment_id, mentioned_user_id) VALUES (?, ?)");
        $mention_stmt->bind_param("ii", $comment_id, $user_id);
        $mention_stmt->execute();
    }
}

/**
 * Create notifications for mentioned users
 * @param mysqli $conn Database connection
 * @param int $comment_id The comment ID
 * @param int $commenter_id The ID of the user who made the comment
 * @param array $mentioned_users Array of mentioned user IDs
 * @param int $announcement_id The announcement ID
 */
function createMentionNotifications($conn, $comment_id, $commenter_id, $mentioned_users, $announcement_id) {
    // Get commenter info
    $commenter_stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
    $commenter_stmt->bind_param("i", $commenter_id);
    $commenter_stmt->execute();
    $commenter_result = $commenter_stmt->get_result();
    $commenter = $commenter_result->fetch_assoc();
    $commenter_name = $commenter['first_name'] . ' ' . $commenter['last_name'];
    
    // Get announcement title
    $announcement_stmt = $conn->prepare("SELECT title FROM announcements WHERE id = ?");
    $announcement_stmt->bind_param("i", $announcement_id);
    $announcement_stmt->execute();
    $announcement_result = $announcement_stmt->get_result();
    $announcement = $announcement_result->fetch_assoc();
    $announcement_title = $announcement['title'];
    
    foreach ($mentioned_users as $user_id) {
        // Skip if user mentioned themselves
        if ($user_id == $commenter_id) {
            continue;
        }
        
        $title = "You were mentioned in a comment";
        $message = "$commenter_name mentioned you in a comment on the announcement: '$announcement_title'";
        
        $notification_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, related_type, related_id) VALUES (?, ?, ?, 'announcement', ?)");
        $notification_stmt->bind_param("issi", $user_id, $title, $message, $announcement_id);
        $notification_stmt->execute();
    }
}

/**
 * Display comment form for an announcement
 * @param int $announcement_id The announcement ID
 * @return string HTML for the comment form
 */
function displayCommentForm($announcement_id) {
    $html = '';
    $html .= "<form method='POST' class='mt-3'>";
    $html .= "<input type='hidden' name='announcement_id' value='" . $announcement_id . "'>";
    $html .= "<div class='mb-2'>";
    $html .= "<textarea name='comment' class='form-control mention-input' rows='2' placeholder='Add a comment... Use @ to mention users' required></textarea>";
    $html .= "<div class='mention-suggestions mt-1' style='display: none; position: absolute; background: white; border: 1px solid #ddd; z-index: 1000; max-height: 200px; overflow-y: auto; width: calc(100% - 30px);'></div>";
    $html .= "</div>";
    $html .= "<button type='submit' class='btn btn-sm btn-primary'>Post Comment</button>";
    $html .= "</form>";
    
    return $html;
}

/**
 * Process comment submission
 * @param mysqli $conn Database connection
 * @param int $user_id The user ID
 * @param array $post_data The $_POST data
 * @return array ['success' => bool, 'message' => string]
 */
function processCommentSubmission($conn, $user_id, $post_data) {
    // Only process comment submission if comment data is present
    if (isset($post_data['comment']) && isset($post_data['announcement_id'])) {
        $announcement_id = intval($post_data['announcement_id']);
        $comment = trim($post_data['comment']);
        
        if (!empty($comment)) {
            $stmt = $conn->prepare("INSERT INTO announcement_comments (announcement_id, user_id, comment) VALUES (?, ?, ?)");
            $stmt->bind_param("iis", $announcement_id, $user_id, $comment);
            
            if ($stmt->execute()) {
                $comment_id = $conn->insert_id;
                
                // Extract and save mentions
                $mentioned_users = extractMentionedUsers($conn, $comment);
                saveCommentMentions($conn, $comment_id, $mentioned_users);
                
                // Create notifications for mentioned users
                createMentionNotifications($conn, $comment_id, $user_id, $mentioned_users, $announcement_id);
                
                return ['success' => true, 'message' => 'Comment posted successfully!'];
            } else {
                return ['success' => false, 'message' => 'Error posting comment.'];
            }
        } else {
            return ['success' => false, 'message' => 'Please enter a comment.'];
        }
    }
    
    // Return success with no message if not a comment submission request
    return ['success' => true, 'message' => ''];
}

/**
 * Get all registered users for mention suggestions
 * @param mysqli $conn Database connection
 * @return array Array of users
 */
function getAllUsersForMentions($conn) {
    $users = [];
    $stmt = $conn->prepare("SELECT id, username, first_name, last_name FROM users WHERE is_active = 1 ORDER BY first_name, last_name");
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    
    return $users;
}
?>