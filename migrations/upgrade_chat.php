<?php
require_once __DIR__ . '/../includes/db_connect.php';
ini_set('display_errors', '1');

function columnExists(mysqli $conn, string $table, string $column): bool {
    $res = $conn->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
    return $res && $res->num_rows > 0;
}

// Add reply_to_message_id to chat_messages if missing
if (!columnExists($conn, 'chat_messages', 'reply_to_message_id')) {
    $conn->query("ALTER TABLE chat_messages ADD COLUMN reply_to_message_id INT NULL AFTER message");
    $conn->query("ALTER TABLE chat_messages ADD CONSTRAINT fk_chat_reply FOREIGN KEY (reply_to_message_id) REFERENCES chat_messages(id) ON DELETE SET NULL");
}

// Create chat_reactions table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS chat_reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_id INT NOT NULL,
    user_id INT NOT NULL,
    reaction VARCHAR(16) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_message (message_id, user_id),
    INDEX idx_message (message_id),
    FOREIGN KEY (message_id) REFERENCES chat_messages(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Table for hiding contacts from a user's list
$conn->query("CREATE TABLE IF NOT EXISTS chat_hidden_contacts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    hidden_user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_hidden (user_id, hidden_user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hidden_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

echo "OK\n";
?>

