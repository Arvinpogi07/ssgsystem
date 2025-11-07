<?php
require_once '../includes/header.php';
require_once '../includes/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit();
}

$user_id = getUserId();

// Handle unhide action
if (isset($_POST['action']) && $_POST['action'] === 'unhide' && isset($_POST['contact_id'])) {
    $contact_id = intval($_POST['contact_id']);
    
    $stmt = $conn->prepare("DELETE FROM chat_hidden_contacts WHERE user_id = ? AND hidden_user_id = ?");
    $stmt->bind_param("ii", $user_id, $contact_id);
    
    if ($stmt->execute()) {
        $success_message = "Contact unhidden successfully!";
    } else {
        $error_message = "Failed to unhide contact.";
    }
}

// Get list of hidden contacts
$hidden_contacts = [];
$stmt = $conn->prepare("
    SELECT chc.hidden_user_id, u.first_name, u.last_name, u.role 
    FROM chat_hidden_contacts chc 
    JOIN users u ON chc.hidden_user_id = u.id 
    WHERE chc.user_id = ?
    ORDER BY u.first_name, u.last_name
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $hidden_contacts[] = $row;
}
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-user-slash"></i> Manage Hidden Contacts</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
                    <?php endif; ?>
                    
                    <?php if (count($hidden_contacts) > 0): ?>
                        <p>Click the "Unhide" button next to any contact to make them visible in your chat list again.</p>
                        
                        <div class="list-group">
                            <?php foreach ($hidden_contacts as $contact): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($contact['first_name'] . ' ' . $contact['last_name']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $contact['role'])); ?></small>
                                    </div>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="contact_id" value="<?php echo $contact['hidden_user_id']; ?>">
                                        <input type="hidden" name="action" value="unhide">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Unhide</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">You don't have any hidden contacts.</p>
                    <?php endif; ?>
                    
                    <div class="mt-3">
                        <a href="./<?php echo getUserRole(); ?>/chat.php" class="btn btn-primary">
                            <i class="fas fa-comments"></i> Back to Chat
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../includes/footer.php';
?>