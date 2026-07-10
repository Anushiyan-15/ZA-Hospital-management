<?php
include 'db.php';
include 'toaster.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Only process data IF the login form has been submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {

  $email    = $_POST['email'];
  $password = $_POST['password'];

  // Find user by email
  $sql    = "SELECT * FROM patients WHERE email='$email'";
  $result = mysqli_query($conn, $sql);

  if (mysqli_num_rows($result) == 1) {
    $user = mysqli_fetch_assoc($result);

    // Check hashed password
    if (password_verify($password, $user['password'])) {

      // Save user metrics into global session memory
      $_SESSION['patient_id']   = $user['id'];
      $_SESSION['patient_name'] = $user['fullname'];
      $_SESSION['patient_email'] = $user['email'];

      // Set the success toast message
      $_SESSION['success_message'] = "✅ Login successful! Welcome back, " . $user['fullname'];

      // Wait 3 seconds to display the green toast animation, then redirect to the dashboard

      header("Location: patient_dashboard.php?id=" . $user['id']);
      exit();
    } else {
      $_SESSION['error_message'] = "❌ Invalid password match!";
    }
  } else {
    $_SESSION['error_message'] = "❌ Email not found!";
  }
  // Route back to log.php if passwords/emails fail to avoid form resubmission bugs
  header("Location: login.php");
  exit();
}
