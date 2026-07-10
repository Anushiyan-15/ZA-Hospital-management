<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

  $patient_name      = $_POST['patient_name'];
  $phone             = $_POST['phone'];
  $department        = $_POST['department'];
  $doctor            = $_POST['doctor'];
  $appointment_date  = $_POST['appointment_date'];
  $appointment_time  = $_POST['appointment_time'];
  $reason            = $_POST['reason'];

  // Save to database
  $sql = "INSERT INTO appointments 
          (patient_name, phone, department, doctor, appointment_date, appointment_time, reason)
          VALUES 
          ('$patient_name', '$phone', '$department', '$doctor', '$appointment_date', '$appointment_time', '$reason')";

  if (mysqli_query($conn, $sql)) {
    $id = mysqli_insert_id($conn);
    echo "success:" . $id;
  } else {
    echo "error:Booking failed! Please try again.";
  }
}
?>