<?php
$host = "localhost";
$user = "root";
$password = ""; // Default is empty in XAMPP
$database = "login_reg_db";

$conn = new mysqli($host, $user, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>