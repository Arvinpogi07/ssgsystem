<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
requireAnyRole(['ssg', 'admin']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
	$action = $_POST['action'];
	$id = (int)$_POST['id'];
	// SSG/Admin can manage any announcement
	if (in_array($action, ['archive','unarchive','delete','restore'], true)) {
		if ($action === 'archive') {
			$u = $conn->prepare("UPDATE announcements SET is_active = 0 WHERE id = ?");
			$u->bind_param("i", $id);
			$u->execute();
			$message = 'Archived.';
		} elseif ($action === 'unarchive') {
			$u = $conn->prepare("UPDATE announcements SET is_active = 1 WHERE id = ?");
			$u->bind_param("i", $id);
			$u->execute();
			$message = 'Unarchived.';
		} elseif ($action === 'delete') {
			$d = $conn->prepare("UPDATE announcements SET is_deleted = 1 WHERE id = ?");
			$d->bind_param("i", $id);
			$d->execute();
			$message = 'Moved to Deleted.';
		} elseif ($action === 'restore') {
			$r = $conn->prepare("UPDATE announcements SET is_deleted = 0 WHERE id = ?");
			$r->bind_param("i", $id);
			$r->execute();
			$message = 'Restored.';
		}
	}
}
?>

<div class="row">
	<div class="col-md-12">
		<div class="card">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h5 class="mb-0"><i class="fas fa-gear"></i> Manage All Announcements</h5>
				<a href="announcements.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
			</div>
			<div class="card-body" style="max-height: 80vh; overflow-y: auto;">
				<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
				<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
				<?php
				$q = $conn->query("SELECT a.id, a.title, a.content, a.is_active, a.is_deleted, a.created_at, u.first_name, u.last_name FROM announcements a JOIN users u ON a.posted_by = u.id ORDER BY a.created_at DESC");
				if ($q && $q->num_rows > 0) {
					while ($a = $q->fetch_assoc()) {
						echo "<div class='mb-4 p-3 border rounded'>";
						echo "<div class='d-flex justify-content-between align-items-start'>";
						echo "<div>";
						echo "<h6 class='mb-1'>" . htmlspecialchars($a['title']) . "</h6>";
						echo "<div class='small text-muted mb-2'>" . htmlspecialchars($a['first_name'].' '.$a['last_name']) . " · " . date('M j, Y g:i A', strtotime($a['created_at'])) . " · " . ((int)$a['is_deleted'] ? 'Deleted' : ((int)$a['is_active'] ? 'Active' : 'Archived')) . "</div>";
						echo "<div>" . nl2br(htmlspecialchars(mb_strimwidth($a['content'], 0, 300, '…'))) . "</div>";
						echo "</div>";
						echo "<div class='ms-3'>";
						echo "<form method='POST' class='d-inline me-1'>";
						echo "<input type='hidden' name='id' value='".(int)$a['id']."'>";
						echo "<input type='hidden' name='action' value='" . ((int)$a['is_active'] ? 'archive' : 'unarchive') . "'>";
						echo "<button class='btn btn-sm btn-warning'><i class='fas fa-box-archive'></i> " . ((int)$a['is_active'] ? 'Archive' : 'Unarchive') . "</button>";
						echo "</form>";
						if ((int)$a['is_deleted']) {
							echo "<form method='POST' class='d-inline me-1'>";
							echo "<input type='hidden' name='id' value='".(int)$a['id']."'>";
							echo "<input type='hidden' name='action' value='restore'>";
							echo "<button class='btn btn-sm btn-success'><i class='fas fa-rotate-left'></i> Restore</button>";
							echo "</form>";
						} else {
							echo "<form method='POST' class='d-inline' onsubmit=\"return confirm('Move to Deleted?');\">";
							echo "<input type='hidden' name='id' value='".(int)$a['id']."'>";
							echo "<input type='hidden' name='action' value='delete'>";
							echo "<button class='btn btn-sm btn-danger'><i class='fas fa-trash'></i> Delete</button>";
							echo "</form>";
						}
						echo "</div>";
						echo "</div>";
						echo "</div>";
					}
				} else {
					echo "<p class='text-muted mb-0'>No announcements.</p>";
				}
				?>
			</div>
		</div>
	</div>
</div>

<?php require_once '../../includes/footer.php'; ?>


