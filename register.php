 <?php
  include 'db.php';
  include 'toaster.php'; 

  
  if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = $_POST['fullname'];
    $email    = $_POST['email'];
    $phone    = $_POST['phone'];
    $dob      = $_POST['dob'];
    $gender   = $_POST['gender'];
    $password = $_POST['password'];

    // Encrypt password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Check if email already exists
    $check = mysqli_query($conn, "SELECT * FROM patients WHERE email='$email'");

    if (mysqli_num_rows($check) > 0) {
      $_SESSION['error_message'] = "error:Email already registered!";
    } else {
      $sql = "INSERT INTO patients (fullname, email, phone, dob, gender, password)
            VALUES ('$fullname', '$email', '$phone', '$dob', '$gender', '$hashed_password')";

      if (mysqli_query($conn, $sql)) {
        $_SESSION['success_message'] = "✅ Account Created Successfully! Redirecting...";
        header("Location: login.php");
        echo '<meta http-equiv="refresh" content="2;url=login.php">';
        exit();
      } else {
        $_SESSION['error_message'] =  "error:Registration failed!";
      }
    }
  }
  ?>