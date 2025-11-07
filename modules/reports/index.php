<?php
require_once '../../includes/auth.php';
require_once '../../includes/db_connect.php';

// Allow core roles to view reports
requireAnyRole(['admin','sas','campus_director','adviser','co_adviser']);

// Process filters
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$from = isset($_GET['from']) ? $_GET['from'] : '';
$to = isset($_GET['to']) ? $_GET['to'] : '';
$q = "SELECT d.*, u.first_name, u.last_name, u.role AS submitter_role FROM documents d JOIN users u ON u.id = d.submitted_by WHERE 1=1";
$params = [];
$types = '';
if ($status !== '') { $q .= " AND d.status = ?"; $params[] = $status; $types .= 's'; }
if ($from !== '') { $q .= " AND d.submitted_at >= ?"; $params[] = $from . ' 00:00:00'; $types .= 's'; }
if ($to !== '') { $q .= " AND d.submitted_at <= ?"; $params[] = $to . ' 23:59:59'; $types .= 's'; }
$q .= " ORDER BY d.submitted_at DESC";

$stmt = $conn->prepare($q);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$result = $stmt->get_result();

// Summary counts (within filters)
function countByStatus($conn, $status, $from, $to) {
    $sql = "SELECT COUNT(*) c FROM documents WHERE status = ?";
    $p = [$status]; $t = 's';
    if ($from !== '') { $sql .= " AND submitted_at >= ?"; $p[] = $from . ' 00:00:00'; $t .= 's'; }
    if ($to !== '') { $sql .= " AND submitted_at <= ?"; $p[] = $to . ' 23:59:59'; $t .= 's'; }
    $st = $conn->prepare($sql);
    $st->bind_param($t, ...$p);
    $st->execute();
    return (int)($st->get_result()->fetch_assoc()['c'] ?? 0);
}
$countApproved = countByStatus($conn, 'approved', $from, $to);
$countPending = countByStatus($conn, 'pending', $from, $to);
$countReturned = countByStatus($conn, 'returned', $from, $to);

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="ssg_documents_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Title','Submitted By','Role','Date','Status','File']);
    if ($result) { $result->data_seek(0); }
    while ($row = $result->fetch_assoc()) {
        fputcsv($out, [
            $row['title'],
            $row['first_name'] . ' ' . $row['last_name'],
            $row['submitter_role'],
            $row['submitted_at'],
            $row['status'],
            $row['file_path']
        ]);
    }
    fclose($out);
    exit();
}

// DOCX export (minimal docx using ZipArchive)
if (isset($_GET['export']) && $_GET['export'] === 'docx') {
    if (!class_exists('ZipArchive')) {
        http_response_code(500);
        echo 'DOCX export requires ZipArchive PHP extension.';
        exit();
    }
    if ($result) { $result->data_seek(0); }
    $rows = [];
    while ($r = $result->fetch_assoc()) { $rows[] = $r; }

    $docXmlRows = '';
    foreach ($rows as $r) {
        $cells = [
            htmlspecialchars($r['title']),
            htmlspecialchars($r['first_name'] . ' ' . $r['last_name']),
            htmlspecialchars($r['submitter_role']),
            date('M j, Y', strtotime($r['submitted_at'])),
            ucfirst($r['status'])
        ];
        $docXmlRows .= '<w:tr>';
        foreach ($cells as $c) {
            $docXmlRows .= '<w:tc><w:p><w:r><w:t>'.str_replace('&','&amp;', $c).'</w:t></w:r></w:p></w:tc>';
        }
        $docXmlRows .= '</w:tr>';
    }

    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<w:document xmlns:wpc="http://schemas.microsoft.com/office/word/2010/wordprocessingCanvas" '
    .'xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006" '
    .'xmlns:o="urn:schemas-microsoft-com:office:office" '
    .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
    .'xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math" '
    .'xmlns:v="urn:schemas-microsoft-com:vml" '
    .'xmlns:wp14="http://schemas.microsoft.com/office/word/2010/wordprocessingDrawing" '
    .'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
    .'xmlns:w10="urn:schemas-microsoft-com:office:word" '
    .'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
    .'xmlns:w14="http://schemas.microsoft.com/office/word/2010/wordml" '
    .'xmlns:wpg="http://schemas.microsoft.com/office/word/2010/wordprocessingGroup" '
    .'xmlns:wpi="http://schemas.microsoft.com/office/word/2010/wordprocessingInk" '
    .'xmlns:wne="http://schemas.microsoft.com/office/word/2006/wordml" '
    .'xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape" mc:Ignorable="w14 wp14">'
    .'<w:body>'
    .'<w:p><w:r><w:t>SSG Documents Report</w:t></w:r></w:p>'
    .'<w:tbl>'
    .'<w:tr>'
    .'<w:tc><w:p><w:r><w:t>Title</w:t></w:r></w:p></w:tc>'
    .'<w:tc><w:p><w:r><w:t>Submitted By</w:t></w:r></w:p></w:tc>'
    .'<w:tc><w:p><w:r><w:t>Role</w:t></w:r></w:p></w:tc>'
    .'<w:tc><w:p><w:r><w:t>Date</w:t></w:r></w:p></w:tc>'
    .'<w:tc><w:p><w:r><w:t>Status</w:t></w:r></w:p></w:tc>'
    .'</w:tr>'
    .$docXmlRows
    .'</w:tbl>'
    .'<w:p/>'
    .'</w:body></w:document>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
    .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
    .'<Default Extension="xml" ContentType="application/xml"/>'
    .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
    .'</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>';

    $zip = new ZipArchive();
    $tmp = tempnam(sys_get_temp_dir(), 'docx');
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/document.xml', $documentXml);
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="ssg_documents_report.docx"');
    readfile($tmp);
    @unlink($tmp);
    exit();
}

// Print-friendly PDF (via browser print dialog)
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    if ($result) { $result->data_seek(0); }
    ?><!DOCTYPE html><html><head><meta charset="utf-8"><title>SSG Report</title>
    <style>
        body { font-family: Arial, sans-serif; }
        h1 { margin: 0 0 10px; }
        .meta { color: #666; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 8px; font-size: 12px; }
        th { background: #f3f3f3; text-align: left; }
        @media print { .no-print { display: none; } }
    </style></head><body>
    <div class="no-print" style="text-align:right; margin-bottom:8px"><button onclick="window.print()">Print / Save as PDF</button></div>
    <h1>SSG Documents Report</h1>
    <div class="meta">Status: <?php echo $status?:'All'; ?> | From: <?php echo $from?:'—'; ?> | To: <?php echo $to?:'—'; ?></div>
    <table><thead><tr><th>Title</th><th>Submitted By</th><th>Role</th><th>Date</th><th>Status</th></tr></thead><tbody>
    <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo htmlspecialchars($row['first_name'].' '.$row['last_name']); ?></td>
            <td><?php echo htmlspecialchars($row['submitter_role']); ?></td>
            <td><?php echo date('M j, Y', strtotime($row['submitted_at'])); ?></td>
            <td><?php echo ucfirst($row['status']); ?></td>
        </tr>
    <?php endwhile; ?></tbody></table></body></html><?php
    exit();
}

require_once '../../includes/header.php';
?>
<style>
/* Keep reports table compact with scrolling */
.report-table-wrapper { max-height: 65vh; overflow: auto; }
.report-table-wrapper thead th { position: sticky; top: 0; background: #f8f9fa; z-index: 1; }
.report-table-wrapper table { margin-bottom: 0; }
</style>
<?php
?>

<div class="row">
    <div class="col-12">
        <div class="card mb-3">
            <div class="card-header"><i class="fas fa-filter me-2"></i>Filters</div>
            <div class="card-body">
                <form class="row g-3" method="GET">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="" <?php echo $status===''?'selected':''; ?>>All</option>
                            <option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option>
                            <option value="approved" <?php echo $status==='approved'?'selected':''; ?>>Approved</option>
                            <option value="returned" <?php echo $status==='returned'?'selected':''; ?>>Returned</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">From</label>
                        <input type="date" class="form-control" name="from" value="<?php echo htmlspecialchars($from); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To</label>
                        <input type="date" class="form-control" name="to" value="<?php echo htmlspecialchars($to); ?>">
                    </div>
                    <div class="col-md-6 d-flex align-items-end justify-content-end gap-2">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-sync"></i> Apply</button>
                        <a class="btn btn-outline-secondary" target="_blank" href="?<?php echo http_build_query(array_merge($_GET,['export'=>'pdf'])); ?>"><i class="fas fa-file-pdf"></i> Export PDF</a>
                        <a class="btn btn-outline-primary" href="?<?php echo http_build_query(array_merge($_GET,['export'=>'docx'])); ?>"><i class="fas fa-file-word"></i> Export DOCX</a>
                        <a class="btn btn-success" href="?<?php echo http_build_query(array_merge($_GET,['export'=>'csv'])); ?>"><i class="fas fa-file-csv"></i> Export CSV</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="text-muted">Approved</div>
                        <div class="display-6 fw-bold text-success"><?php echo $countApproved; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="text-muted">Pending</div>
                        <div class="display-6 fw-bold text-warning"><?php echo $countPending; ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="text-muted">Returned</div>
                        <div class="display-6 fw-bold text-danger"><?php echo $countReturned; ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-table me-2"></i>Documents</div>
            <div class="card-body">
                <div class="table-responsive report-table-wrapper">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Submitted By</th>
                                <th>Role</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>File</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['submitter_role']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($row['submitted_at'])); ?></td>
                                <td><span class="badge <?php echo $row['status']==='approved'?'bg-success':($row['status']==='returned'?'bg-danger':'bg-warning text-dark'); ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                <td><a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?php echo htmlspecialchars($row['file_path']); ?>">Open</a></td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="6" class="text-center text-muted">No results.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

