<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
require_once '../../includes/announcement_comments.php';

// Only SSG or admin
requireAnyRole(['ssg', 'admin']);

$message = '';
$error = '';

// Process comment submission
$comment_result = processCommentSubmission($conn, $user_id, $_POST);
if ($comment_result['success']) {
    $message = $comment_result['message'];
} else if (!$comment_result['success'] && $comment_result['message']) {
    $error = $comment_result['message'];
}

// Owner actions: archive, delete, update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
	$action = $_POST['action'];
	$announcement_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if (in_array($action, ['archive', 'delete', 'update', 'restore', 'unarchive'], true) && $announcement_id > 0) {
		$own = $conn->prepare("SELECT id, posted_by FROM announcements WHERE id = ?");
		$own->bind_param("i", $announcement_id);
		$own->execute();
		$ownRes = $own->get_result();
		$row = $ownRes->fetch_assoc();
		if ($row && ((int)$row['posted_by'] === (int)$user_id || getUserRole() === 'admin')) {
			if ($action === 'archive') {
				$u = $conn->prepare("UPDATE announcements SET is_active = 0 WHERE id = ?");
				$u->bind_param("i", $announcement_id);
				if ($u->execute()) { $message = 'Announcement archived.'; } else { $error = 'Failed to archive.'; }
            } elseif ($action === 'delete') {
                $d = $conn->prepare("UPDATE announcements SET is_deleted = 1 WHERE id = ?");
                $d->bind_param("i", $announcement_id);
                if ($d->execute()) { $message = 'Announcement moved to Deleted.'; } else { $error = 'Failed to delete.'; }
            } elseif ($action === 'restore') {
                $r = $conn->prepare("UPDATE announcements SET is_deleted = 0 WHERE id = ?");
                $r->bind_param("i", $announcement_id);
                if ($r->execute()) { $message = 'Announcement restored.'; } else { $error = 'Failed to restore.'; }
            } elseif ($action === 'unarchive') {
                $u2 = $conn->prepare("UPDATE announcements SET is_active = 1 WHERE id = ?");
                $u2->bind_param("i", $announcement_id);
                if ($u2->execute()) { $message = 'Announcement unarchived.'; } else { $error = 'Failed to unarchive.'; }
			} elseif ($action === 'update') {
				$title = trim($_POST['title'] ?? '');
				$content = trim($_POST['content'] ?? '');
				if ($title !== '' && $content !== '') {
					$u = $conn->prepare("UPDATE announcements SET title = ?, content = ? WHERE id = ?");
					$u->bind_param("ssi", $title, $content, $announcement_id);
					if ($u->execute()) { $message = 'Announcement updated.'; } else { $error = 'Failed to update.'; }
				} else {
					$error = 'Title and content are required.';
				}
			}
		} else {
			$error = 'Not allowed.';
		}
	}
}
?>

<div class="row">
	<div class="col-md-12">
		<div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
				<h5 class="mb-0"><i class="fas fa-user"></i> My Announcements</h5>
                <div>
                    <a href="archived_announcements.php" class="btn btn-sm btn-outline-warning me-2"><i class="fas fa-box-archive"></i> Archived</a>
                    <a href="deleted_announcements.php" class="btn btn-sm btn-outline-danger me-2"><i class="fas fa-trash"></i> Deleted</a>
                    <a href="manage_announcements.php" class="btn btn-sm btn-outline-primary me-2"><i class="fas fa-gear"></i> Manage All</a>
                    <a href="announcements.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
                </div>
			</div>
			<div class="card-body" style="max-height: 80vh; overflow-y: auto;">
				<?php if ($message): ?>
					<div class="alert alert-success"><?php echo $message; ?></div>
				<?php endif; ?>
				<?php if ($error): ?>
					<div class="alert alert-danger"><?php echo $error; ?></div>
				<?php endif; ?>

				<?php
				$mine = $conn->prepare("SELECT a.id, a.title, a.content, a.is_active, a.created_at FROM announcements a WHERE a.posted_by = ? AND a.is_deleted = 0 ORDER BY a.created_at DESC");
				$mine->bind_param("i", $user_id);
				$mine->execute();
				$mineRes = $mine->get_result();
				if ($mineRes->num_rows > 0) {
					while ($a = $mineRes->fetch_assoc()) {
						echo "<div class='mb-4 p-3 border rounded'>";
						echo "<div class='d-flex justify-content-between align-items-start'>";
						echo "<div>";
						echo "<h6 class='mb-1'>" . htmlspecialchars($a['title']) . "</h6>";
						echo "<div class='small text-muted mb-2'>" . date('M j, Y g:i A', strtotime($a['created_at'])) . " · " . ((int)$a['is_active'] === 1 ? "Active" : "Archived") . "</div>";
						echo "<div>" . nl2br(htmlspecialchars($a['content'])) . "</div>";
						
						// Display comments section
						echo "<hr>";
						echo "<h6>Comments:</h6>";
						echo displayAnnouncementComments($conn, $a['id']);
						echo displayCommentForm($a['id']);
						
						echo "</div>";
						echo "<div class='ms-3'>";
                        echo "<form method='POST' class='d-inline'>";
						echo "<input type='hidden' name='id' value='" . (int)$a['id'] . "'>";
						echo "<input type='hidden' name='action' value='archive'>";
						echo "<button class='btn btn-sm btn-warning me-1'" . ((int)$a['is_active'] === 0 ? " disabled" : "") . "><i class='fas fa-box-archive'></i> Archive</button>";
						echo "</form>";
						echo "<button class='btn btn-sm btn-secondary me-1' onclick=\"document.getElementById('edit-" . (int)$a['id'] . "').style.display='block'\"><i class='fas fa-edit'></i> Edit</button>";
                        echo "<form method='POST' class='d-inline' onsubmit=\"return confirm('Move this announcement to Deleted?');\">";
						echo "<input type='hidden' name='id' value='" . (int)$a['id'] . "'>";
						echo "<input type='hidden' name='action' value='delete'>";
						echo "<button class='btn btn-sm btn-danger'><i class='fas fa-trash'></i> Delete</button>";
						echo "</form>";
						echo "</div>";
						echo "</div>";
						echo "<div id='edit-" . (int)$a['id'] . "' class='mt-3' style='display:none;'>";
						echo "<form method='POST'>";
						echo "<input type='hidden' name='id' value='" . (int)$a['id'] . "'>";
						echo "<input type='hidden' name='action' value='update'>";
						echo "<div class='mb-2'><input type='text' name='title' class='form-control' value='" . htmlspecialchars($a['title'], ENT_QUOTES) . "' required></div>";
						echo "<div class='mb-2'><textarea name='content' rows='4' class='form-control' required>" . htmlspecialchars($a['content']) . "</textarea></div>";
						echo "<button class='btn btn-primary btn-sm'><i class='fas fa-save'></i> Save Changes</button> ";
						echo "<button type='button' class='btn btn-link btn-sm' onclick=\"this.closest('div').style.display='none'\">Cancel</button>";
						echo "</form>";
						echo "</div>";
						echo "</div>";
					}
				} else {
					echo "<p class='text-muted mb-0'>You haven't posted any announcements yet.</p>";
				}
				?>
			</div>
		</div>
	</div>
</div>

<?php
require_once '../../includes/footer.php';
?>