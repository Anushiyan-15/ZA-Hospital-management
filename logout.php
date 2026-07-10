<?php
// 1. Initialize the session framework
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Determine the redirection destination based on active credentials
$redirect_url = 'index.php'; // Default fallback safe landing page

if (isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true) {
    $redirect_url = 'staff_login.php'; // Admins go here
} elseif (isset($_SESSION['doctor_id']) || isset($_SESSION['doctor_logged'])) {
    $redirect_url = 'doctor_login.php'; // Doctors go here
} elseif (isset($_SESSION['patient_id'])) {
    $redirect_url = 'index.php'; // Patients go here
}

// 3. Clear out all active session data array variables 
$_SESSION = array();

// 4. Destroy the tracking cookie on the user's browser completely
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 5. Wipe out the server-side registry token file
session_destroy();

// 6. Hard-reset the browser cache memory (Stops the back-button)
header("Cache-Control: no-cache, no-store, must-revalidate"); 
header("Pragma: no-cache"); 
header("Expires: 0");

// 7. Route the user dynamically to their unique landing destination
header("Location: " . $redirect_url);
exit();
?>