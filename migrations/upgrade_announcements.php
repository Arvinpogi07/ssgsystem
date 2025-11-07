<?php
require_once __DIR__ . '/../includes/db_connect.php';
ini_set('display_errors', '1');

function columnExists(mysqli $conn, string $table, string $column): bool {
	$res = $conn->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
	return $res && $res->num_rows > 0;
}

// Add is_deleted to announcements if missing (soft delete)
if (!columnExists($conn, 'announcements', 'is_deleted')) {
	$conn->query("ALTER TABLE announcements ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active");
	$conn->query("CREATE INDEX idx_ann_deleted ON announcements(is_deleted)");
}

echo "OK\n";
?>


