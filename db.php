<?php
$host = 'localhost';
$username = 'root';      // Change if you're using Hostinger or another hosting
$password = '';          // On hosting, usually not empty
$database = 'kobeissi_clinic';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
