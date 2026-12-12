<?php

$host = 'localhost';
$dbname = 'caps';
$username = 'root';
$password = '';

// Create database connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Set character encoding
$conn->set_charset('utf8mb4');

?>
