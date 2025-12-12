<?php // dbconnect.php

$conn = new mysqli('localhost', 'f32ee', 'f32ee', 'nourishntu'); // use database nourishntu

if ($conn->connect_error) {
    echo '<p>Database connection failed: " . $conn->connect_error . "<br>Please try again later.</p>';
    exit;
}

?>