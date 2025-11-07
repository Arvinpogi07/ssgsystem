<?php
/**
 * Forum functions for reputation and voting
 */

/**
 * Update user reputation points
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $points Points to add (can be negative)
 * @return bool Success status
 */
function updateUserReputation($conn, $user_id, $points) {
    // Check if user reputation record exists
    $check_stmt = $conn->prepare("SELECT id, reputation_points FROM user_reputation WHERE user_id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing reputation
        $row = $result->fetch_assoc();
        $new_points = $row['reputation_points'] + $points;
        
        $update_stmt = $conn->prepare("UPDATE user_reputation SET reputation_points = ? WHERE user_id = ?");
        $update_stmt->bind_param("ii", $new_points, $user_id);
        return $update_stmt->execute();
    } else {
        // Create new reputation record
        $new_points = max(0, $points); // Ensure non-negative starting points
        
        $insert_stmt = $conn->prepare("INSERT INTO user_reputation (user_id, reputation_points) VALUES (?, ?)");
        $insert_stmt->bind_param("ii", $user_id, $new_points);
        return $insert_stmt->execute();
    }
}

/**
 * Award reputation points for forum activities
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param string $activity Activity type (thread_created, post_made, post_upvoted, post_downvoted)
 * @param int $related_id Related item ID (thread ID or post ID)
 */
function awardForumReputation($conn, $user_id, $activity, $related_id = null) {
    $points = 0;
    
    switch ($activity) {
        case 'thread_created':
            $points = 5; // Points for creating a thread
            break;
        case 'post_made':
            $points = 2; // Points for making a post
            break;
        case 'post_upvoted':
            $points = 1; // Points for receiving an upvote
            break;
        case 'post_downvoted':
            $points = -1; // Deduct points for receiving a downvote
            break;
        case 'post_accepted':
            $points = 10; // Points for having a post accepted as answer
            break;
    }
    
    if ($points != 0) {
        updateUserReputation($conn, $user_id, $points);
    }
}

/**
 * Get user reputation points
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return int Reputation points
 */
function getUserReputation($conn, $user_id) {
    $stmt = $conn->prepare("SELECT reputation_points FROM user_reputation WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['reputation_points'];
    }
    
    return 0;
}

/**
 * Format reputation points for display
 * @param int $points Reputation points
 * @return string Formatted reputation string
 */
function formatReputation($points) {
    if ($points >= 1000) {
        return round($points / 1000, 1) . 'k';
    }
    return $points;
}
?>