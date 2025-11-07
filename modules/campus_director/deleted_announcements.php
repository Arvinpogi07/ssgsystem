<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
requireAnyRole(['campus_director', 'admin']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
	$action = $_POST['action'];
	$id = (int)$_POST['id'];
	$own = $conn->prepare("SELECT posted_by FROM announcements WHERE id = ?");
	$own->bind_param("i", $id);
	$own->execute();
	$owner = $own->get_result()->fetch_assoc();
	if ($owner && ((int)$owner['posted_by'] === (int)$user_id || getUserRole()==='admin')) {
		if ($action === 'restore') {
			$r = $conn->prepare("UPDATE announcements SET is_deleted = 0 WHERE id = ?");
			$r->bind_param("i", $id);
			$r->execute();
			$message = 'Restored.';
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
				<h5 class="mb-0"><i class="fas fa-trash"></i> Deleted Announcements</h5>
				<div>
					<a href="my_announcements.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
				</div>
			</div>
			<div class="card-body" style="max-height: 80vh; overflow-y: auto;">
				<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
				<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
				<?php
				$q = $conn->prepare("SELECT id, title, content, created_at FROM announcements WHERE posted_by = ? AND is_deleted = 1 ORDER BY created_at DESC");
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
						echo "<input type='hidden' name='action' value='restore'>";
						echo "<button class='btn btn-sm btn-success'><i class='fas fa-rotate-left'></i> Restore</button>";
						echo "</form>";
						echo "</div>";
						echo "</div>";
					}
				} else {
					echo "<p class='text-muted mb-0'>No deleted announcements.</p>";
				}
				?>
			</div>
		</div>
	</div>
</div>

<?php require_once '../../includes/footer.php'; ?>


