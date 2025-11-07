<?php
require_once __DIR__ . '/../includes/db_connect.php';
ini_set('display_errors', '1');

function columnExists(mysqli $conn, string $table, string $column): bool {
	$res = $conn->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
	return $res && $res->num_rows > 0;
}

if (!columnExists($conn, 'documents', 'is_archived')) {
	$conn->query("ALTER TABLE documents ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
	$conn->query("CREATE INDEX idx_docs_archived ON documents(is_archived)");
}

if (!columnExists($conn, 'documents', 'is_deleted')) {
	$conn->query("ALTER TABLE documents ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER is_archived");
	$conn->query("CREATE INDEX idx_docs_deleted ON documents(is_deleted)");
}

echo "OK\n";
?>


