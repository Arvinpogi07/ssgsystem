<?php
require_once __DIR__ . '/../includes/db_connect.php';
ini_set('display_errors', '1');

function columnExists(mysqli $conn, string $table, string $column): bool {
	$res = $conn->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
	return $res && $res->num_rows > 0;
}

if (!columnExists($conn, 'document_reviews', 'screenshot_path')) {
	$conn->query("ALTER TABLE document_reviews ADD COLUMN screenshot_path VARCHAR(255) NULL AFTER comments");
}

echo "OK\n";
?>


