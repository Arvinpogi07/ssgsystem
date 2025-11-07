<?php
require_once '../../includes/auth.php';
require_once '../../includes/forum_functions.php';

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
$vote_type = isset($_POST['vote_type']) ? $_POST['vote_type'] : '';

// Validate input
if ($post_id <= 0 || !in_array($vote_type, ['upvote', 'downvote'])) {
    header('Location: index.php');
    exit();
}

// Check if user has already voted on this post
$check_vote_stmt = $conn->prepare("SELECT id, vote_type FROM forum_post_votes WHERE post_id = ? AND user_id = ?");
$check_vote_stmt->bind_param("ii", $post_id, $user_id);
$check_vote_stmt->execute();
$check_vote_result = $check_vote_stmt->get_result();

// Get post owner
$post_owner_stmt = $conn->prepare("SELECT user_id FROM forum_posts WHERE id = ?");
$post_owner_stmt->bind_param("i", $post_id);
$post_owner_stmt->execute();
$post_owner_result = $post_owner_stmt->get_result();
$post_owner = $post_owner_result->fetch_assoc()['user_id'];

if ($check_vote_result->num_rows > 0) {
    // User has already voted, update or remove vote
    $existing_vote = $check_vote_result->fetch_assoc();
    
    if ($existing_vote['vote_type'] == $vote_type) {
        // Same vote, remove it (toggle off)
        $remove_vote_stmt = $conn->prepare("DELETE FROM forum_post_votes WHERE id = ?");
        $remove_vote_stmt->bind_param("i", $existing_vote['id']);
        $remove_vote_stmt->execute();
        
        // Remove reputation points
        if ($vote_type == 'upvote') {
            awardForumReputation($conn, $post_owner, 'post_downvoted', $post_id);
        }
    } else {
        // Different vote, update it
        $update_vote_stmt = $conn->prepare("UPDATE forum_post_votes SET vote_type = ? WHERE id = ?");
        $update_vote_stmt->bind_param("si", $vote_type, $existing_vote['id']);
        $update_vote_stmt->execute();
        
        // Award/adjust reputation points
        if ($existing_vote['vote_type'] == 'upvote' && $vote_type == 'downvote') {
            // Changed from upvote to downvote
            awardForumReputation($conn, $post_owner, 'post_downvoted', $post_id);
        } else if ($existing_vote['vote_type'] == 'downvote' && $vote_type == 'upvote') {
            // Changed from downvote to upvote
            awardForumReputation($conn, $post_owner, 'post_upvoted', $post_id);
        }
    }
} else {
    // New vote, insert it
    $insert_vote_stmt = $conn->prepare("INSERT INTO forum_post_votes (post_id, user_id, vote_type) VALUES (?, ?, ?)");
    $insert_vote_stmt->bind_param("iis", $post_id, $user_id, $vote_type);
    $insert_vote_stmt->execute();
    
    // Award reputation points
    if ($vote_type == 'upvote') {
        awardForumReputation($conn, $post_owner, 'post_upvoted', $post_id);
    } else if ($vote_type == 'downvote') {
        awardForumReputation($conn, $post_owner, 'post_downvoted', $post_id);
    }
}

// Redirect back to the referring page
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
header("Location: $referer");
exit();
?>