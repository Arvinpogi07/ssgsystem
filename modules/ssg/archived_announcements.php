<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
requireAnyRole(['ssg', 'admin']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
	$action = $_POST['action'];
	$id = (int)$_POST['id'];
	// Only allow actions on own or admin
	$own = $conn->prepare("SELECT posted_by FROM announcements WHERE id = ?");
	$own->bind_param("i", $id);
	$own->execute();
	$owner = $own->get_result()->fetch_assoc();
	if ($owner && ((int)$owner['posted_by'] === (int)$user_id || getUserRole()==='admin')) {
		if ($action === 'unarchive') {
			$u = $conn->prepare("UPDATE announcements SET is_active = 1 WHERE id = ?");
			$u->bind_param("i", $id);
			$u->execute();
			$message = 'Unarchived.';
		} elseif ($action === 'delete') {
			$d = $conn->prepare("UPDATE announcements SET is_deleted = 1 WHERE id = ?");
			$d->bind_param("i", $id);
			$d->execute();
			$message = 'Moved to Deleted.';
		}
	} else {
		$error = 'Not allowed.';
	}
}
?>

<div class="row">
	<div class="col-md-12">
		<div class="card">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h5 class="mb-0"><i class="fas fa-box-archive"></i> Archived Announcements</h5>
				<div>
					<a href="my_announcements.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
				</div>
			</div>
			<div class="card-body" style="max-height: 80vh; overflow-y: auto;">
				<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
				<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
				<?php
				$q = $conn->prepare("SELECT id, title, content, created_at FROM announcements WHERE posted_by = ? AND is_active = 0 AND is_deleted = 0 ORDER BY created_at DESC");
				$q->bind_param("i", $user_id);
				$q->execute();
				$res = $q->get_result();
				if ($res->num_rows > 0) {
					while ($a = $res->fetch_assoc()) {
						echo "<div class='mb-4 p-3 border rounded'>";
						echo "<h6 class='mb-1'>" . htmlspecialchars($a['title']) . "</h6>";
						echo "<div class='small text-muted mb-2'>" . date('M j, Y g:i A', strtotime($a['created_at'])) . "</div>";
						echo "<div>" . nl2br(htmlspecialchars($a['content'])) . "</div>";
						echo "<div class='mt-2'>";
						echo "<form method='POST' class='d-inline me-1'>";
						echo "<input type='hidden' name='id' value='".(int)$a['id']."'>";
						echo "<input type='hidden' name='action' value='unarchive'>";
						echo "<button class='btn btn-sm btn-success'><i class='fas fa-rotate-left'></i> Unarchive</button>";
						echo "</form>";
						echo "<form method='POST' class='d-inline' onsubmit=\"return confirm('Move to Deleted?');\">";
						echo "<input type='hidden' name='id' value='".(int)$a['id']."'>";
						echo "<input type='hidden' name='action' value='delete'>";
						echo "<button class='btn btn-sm btn-danger'><i class='fas fa-trash'></i> Delete</button>";
						echo "</form>";
						echo "</div>";
						echo "</div>";
					}
				} else {
					echo "<p class='text-muted mb-0'>No archived announcements.</p>";
				}
				?>
			</div>
		</div>
	</div>
</div>

<?php require_once '../../includes/footer.php'; ?>


