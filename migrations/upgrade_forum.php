<?php
/**
 * Forum Upgrade Script
 * Adds forum tables to existing database
 */

require_once '../includes/db_connect.php';

echo "Upgrading database with forum tables...\n";

// Create forum_categories table
$sql = "CREATE TABLE IF NOT EXISTS forum_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Table forum_categories created successfully\n";
} else {
    echo "Error creating forum_categories table: " . $conn->error . "\n";
}

// Create forum_threads table
$sql = "CREATE TABLE IF NOT EXISTS forum_threads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    views INT DEFAULT 0,
    is_pinned BOOLEAN DEFAULT FALSE,
    is_locked BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Table forum_threads created successfully\n";
} else {
    echo "Error creating forum_threads table: " . $conn->error . "\n";
}

// Create forum_posts table
$sql = "CREATE TABLE IF NOT EXISTS forum_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    upvotes INT DEFAULT 0,
    downvotes INT DEFAULT 0,
    is_accepted_answer BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Table forum_posts created successfully\n";
} else {
    echo "Error creating forum_posts table: " . $conn->error . "\n";
}

// Create forum_post_votes table
$sql = "CREATE TABLE IF NOT EXISTS forum_post_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    vote_type ENUM('upvote', 'downvote') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES forum_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_post_vote (post_id, user_id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table forum_post_votes created successfully\n";
} else {
    echo "Error creating forum_post_votes table: " . $conn->error . "\n";
}

// Create user_reputation table
$sql = "CREATE TABLE IF NOT EXISTS user_reputation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reputation_points INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_reputation (user_id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table user_reputation created successfully\n";
} else {
    echo "Error creating user_reputation table: " . $conn->error . "\n";
}

// Insert sample forum categories if they don't exist
$sample_categories = [
    ['General Discussion', 'General topics and discussions for all students'],
    ['Academic Support', 'Questions and discussions about courses, exams, and academic matters'],
    ['Campus Life', 'Discussions about campus events, activities, and student life'],
    ['Technical Support', 'Help with technical issues related to the platform or campus systems'],
    ['Feedback & Suggestions', 'Share your feedback and suggestions for improving the SSG platform']
];

$stmt = $conn->prepare("INSERT IGNORE INTO forum_categories (name, description) VALUES (?, ?)");
foreach ($sample_categories as $category) {
    $stmt->bind_param("ss", $category[0], $category[1]);
    if ($stmt->execute()) {
        echo "Inserted category: " . $category[0] . "\n";
    } else {
        echo "Error inserting category " . $category[0] . ": " . $stmt->error . "\n";
    }
}

$conn->close();
echo "Forum upgrade complete!\n";
?>