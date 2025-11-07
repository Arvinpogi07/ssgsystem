<?php
require_once '../../includes/header.php';
require_once '../../includes/auth.php';
requireAnyRole(['sas', 'campus_director', 'adviser', 'co_adviser', 'ssg', 'student', 'admin']);

$document_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$stmt = $conn->prepare("SELECT d.*, u.first_name, u.last_name FROM documents d JOIN users u ON d.submitted_by = u.id WHERE d.id = ?");
$stmt->bind_param("i", $document_id);
$stmt->execute();
$docRes = $stmt->get_result();
if ($docRes->num_rows === 0) { echo '<div class="alert alert-danger">Document not found.</div>'; require_once '../../includes/footer.php'; exit; }
$doc = $docRes->fetch_assoc();

// Fetch review timeline (latest first)
$timeline = $conn->prepare("SELECT dr.*, u.first_name, u.last_name, u.role FROM document_reviews dr JOIN users u ON u.id = dr.reviewer_id WHERE dr.document_id = ? ORDER BY dr.reviewed_at DESC, dr.id DESC");
$timeline->bind_param("i", $document_id);
$timeline->execute();
$tl = $timeline->get_result();

// Compute rollup
$requiredRoles = ['sas','campus_director'];
$latestByRole = [];
foreach ($tl as $r) {
	$role = $r['role'];
	if (!isset($latestByRole[$role])) { $latestByRole[$role] = $r['status']; }
}
$needsChanges = false; $approvedCount = 0; $totalCount = count($requiredRoles);
foreach ($requiredRoles as $rrr) {
	if (!isset($latestByRole[$rrr])) { 
		// Role hasn't reviewed yet, continue
		continue; 
	} elseif ($latestByRole[$rrr] === 'returned') { 
		$needsChanges = true; 
		break;
	} elseif ($latestByRole[$rrr] === 'approved') {
		$approvedCount++;
	}
}

// Determine rollup status
if ($needsChanges) {
	$rollup = 'Needs Changes';
} elseif ($approvedCount == $totalCount) {
	$rollup = 'Approved';
} else {
	$rollup = 'Pending';
}
// Mask 'Needs Changes' for non-submitters
$visibleRollup = $rollup;
if ($rollup === 'Needs Changes' && (int)$doc['submitted_by'] !== (int)$user_id) {
    $visibleRollup = 'Pending';
}
?>

<div class="row">
	<div class="col-md-12">
		<div class="card">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Document Status</h5>
                <span class="badge <?php echo $visibleRollup==='Approved'?'bg-success':($visibleRollup==='Needs Changes'?'bg-danger':'bg-warning text-dark'); ?>"><?php echo $visibleRollup; ?></span>
			</div>
			<div class="card-body">
				<h6 class="mb-1"><?php echo htmlspecialchars($doc['title']); ?></h6>
				<p class="text-muted small mb-3">Submitted by <?php echo htmlspecialchars($doc['first_name'].' '.$doc['last_name']); ?> · <?php echo date('M j, Y g:i A', strtotime($doc['submitted_at'])); ?></p>

				<div class="row">
					<div class="col-md-6">
						<h6>Approvals Required</h6>
						<ul class="list-group mb-3">
							<?php foreach ($requiredRoles as $role): $status = $latestByRole[$role] ?? 'pending'; ?>
							<li class="list-group-item d-flex justify-content-between align-items-center">
								<span><?php echo ucfirst(str_replace('_',' ',$role)); ?></span>
								<span class="badge <?php echo $status==='approved'?'bg-success':($status==='returned'?'bg-danger':'bg-secondary'); ?> text-uppercase"><?php echo $status; ?></span>
							</li>
							<?php endforeach; ?>
						</ul>
					</div>
					<div class="col-md-6">
						<h6>Review Timeline</h6>
						<div style="max-height: 60vh; overflow-y:auto;">
							<?php 
							$timeline->execute();
							$tl2 = $timeline->get_result();
							if ($tl2->num_rows === 0) { echo '<p class="text-muted">No reviews yet.</p>'; }
							while ($r = $tl2->fetch_assoc()) {
								echo "<div class='mb-3 p-2 border rounded'>";
								echo "<div class='d-flex justify-content-between'><strong>".htmlspecialchars($r['first_name'].' '.$r['last_name'])." (".ucfirst(str_replace('_',' ',$r['role'])).")</strong><span class='small text-muted'>".date('M j, Y g:i A', strtotime($r['reviewed_at']))."</span></div>";
								echo "<div class='small mb-1'>Status: <span class='badge ".($r['status']==='approved'?'bg-success':($r['status']==='returned'?'bg-danger':'bg-secondary'))." text-uppercase'>".htmlspecialchars($r['status'])."</span></div>";
								if (!empty($r['comments'])) { echo "<div>".nl2br(htmlspecialchars($r['comments']))."</div>"; }
								if (!empty($r['screenshot_path'])) { echo "<div class='mt-1'><a class='btn btn-sm btn-outline-info' target='_blank' href='".htmlspecialchars($r['screenshot_path'])."'><i class='fas fa-image'></i> View Screenshot</a></div>"; }
								echo "</div>";
							}
							?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<?php require_once '../../includes/footer.php'; ?>


