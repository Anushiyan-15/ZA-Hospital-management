<?php if(session_status() === PHP_SESSION_NONE) { session_start(); } ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZA-Hospital Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <!-- QR Code Generator Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <!-- QR Code Scanner Library -->
    <!-- <script src="https://unpkg.com/html5-qrcode"></script> -->
</head>
<body>
<nav>
    <h2><a href="index.php">🏥 ZA Hospital</a></h2>
    <div>
        <?php if(isset($_SESSION['user_id'])): ?>
            <span style="margin-right: 15px;">Hello, <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
            <a href="<?php echo $_SESSION['role']; ?>_dashboard.php">Dashboard</a>
            <a href="logout.php" style="background: var(--danger); padding: 0.5rem 1rem; border-radius: 4px;">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>
<div class="container">