<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "za_hospital";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
  die("Connection failed: " . mysqli_connect_error());
}
?>