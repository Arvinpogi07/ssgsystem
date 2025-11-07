<?php
require_once 'includes/db_connect.php';
require_once 'includes/email_verification.php';

$message = '';
$message_type = '';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    if (verifyEmailToken($conn, $token)) {
        $message = "Your email has been successfully verified! You can now login to your account.";
        $message_type = "success";
    } else {
        $message = "Invalid or expired verification token. Please try registering again.";
        $message_type = "error";
    }
} else {
    $message = "No verification token provided.";
    $message_type = "error";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - OMSC SSG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: url('https://mimaropa.ched.gov.ph/wp-content/uploads/2023/05/Watch-Video-Thumbnail-Link-Video-HL-1536x864.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }
        .verification-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
        }
        .verification-header {
            background: rgba(106, 17, 203, 0.85);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .verification-body {
            padding: 30px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="verification-card">
                    <div class="verification-header">
                        <h2><i class="fas fa-envelope me-2"></i>Email Verification</h2>
                    </div>
                    <div class="verification-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'danger'; ?>">
                                <?php echo $message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($message_type == 'success'): ?>
                            <div class="text-center mt-4">
                                <a href="login.php" class="btn btn-primary">Login to Your Account</a>
                            </div>
                        <?php else: ?>
                            <div class="text-center mt-4">
                                <a href="register.php" class="btn btn-primary">Register Again</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>