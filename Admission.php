<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

  $patient_name      = $_POST['patient_name'];
  $age               = $_POST['age'];
  $gender            = $_POST['gender'];
  $phone             = $_POST['phone'];
  $ward              = $_POST['ward'];
  $room              = $_POST['room'];
  $doctor            = $_POST['doctor'];
  $department        = $_POST['department'];
  $admission_date    = $_POST['admission_date'];
  $discharge_date    = $_POST['discharge_date'];
  $diagnosis         = $_POST['diagnosis'];
  $emergency_contact = $_POST['emergency_contact'];
  $emergency_phone   = $_POST['emergency_phone'];

  // Generate unique E-Pass ID
  $epass_id = 'ZA-' . str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);

  $sql = "INSERT INTO admissions
          (patient_name, age, gender, phone, ward, room, doctor,
           department, admission_date, discharge_date, diagnosis,
           emergency_contact, emergency_phone, status, epass_id)
          VALUES
          ('$patient_name', '$age', '$gender', '$phone', '$ward', '$room',
           '$doctor', '$department', '$admission_date', '$discharge_date',
           '$diagnosis', '$emergency_contact', '$emergency_phone',
           'Admitted', '$epass_id')";

  if (mysqli_query($conn, $sql)) {
    $admission_id = mysqli_insert_id($conn);
    echo "success:" . $admission_id . ":" . $epass_id;
  } else {
    echo "error:Admission failed! Please try again.";
  }
}
?>