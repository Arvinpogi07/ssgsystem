<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
requireAnyRole(['sas','campus_director','adviser','co_adviser']);

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'], $_POST['id'])) {
	$action = $_POST['action']; $id = (int)$_POST['id'];
	if ($action==='unarchive') { $u=$conn->prepare("UPDATE documents SET is_archived=0 WHERE id=?"); $u->bind_param("i",$id); $u->execute(); }
	elseif ($action==='delete') { $d=$conn->prepare("UPDATE documents SET is_deleted=1 WHERE id=?"); $d->bind_param("i",$id); $d->execute(); }
	header('Location: archived_documents.php'); exit();
}
?>

<div class="row">
	<div class="col-md-12">
		<div class="card">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h5 class="mb-0"><i class="fas fa-box-archive"></i> Archived Documents</h5>
				<a href="review_inbox.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back to Inbox</a>
			</div>
			<div class="card-body">
				<div class="table-responsive">
					<table class="table table-striped">
						<thead><tr><th>Title</th><th>Owner</th><th>Date</th><th>Actions</th></tr></thead>
						<tbody>
						<?php
						$q = $conn->query("SELECT d.id,d.title,d.submitted_at,u.first_name,u.last_name FROM documents d JOIN users u ON u.id=d.submitted_by WHERE d.is_archived=1 AND d.is_deleted=0 ORDER BY d.submitted_at DESC");
						if ($q && $q->num_rows>0) { while ($r=$q->fetch_assoc()) {
							echo "<tr>";
							echo "<td>".htmlspecialchars($r['title'])."</td>";
							echo "<td>".htmlspecialchars($r['first_name'].' '.$r['last_name'])."</td>";
							echo "<td>".date('M j, Y', strtotime($r['submitted_at']))."</td>";
							echo "<td>";
							echo "<form method='POST' class='d-inline me-1'><input type='hidden' name='id' value='".(int)$r['id']."'><input type='hidden' name='action' value='unarchive'><button class='btn btn-sm btn-success'><i class='fas fa-rotate-left'></i> Unarchive</button></form>";
							echo "<form method='POST' class='d-inline' onsubmit=\"return confirm('Move to Deleted?');\"><input type='hidden' name='id' value='".(int)$r['id']."'><input type='hidden' name='action' value='delete'><button class='btn btn-sm btn-danger'><i class='fas fa-trash'></i> Delete</button></form>";
							echo "</td>";
							echo "</tr>";
						}} else { echo "<tr><td colspan='4' class='text-center'>No archived documents.</td></tr>"; }
						?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<?php require_once '../../includes/footer.php'; ?>


