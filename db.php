<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "educore_db";

// Create database connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    error_log("Database Connection Failed: " . $conn->connect_error);
    die("Unable to connect to the database. Please check your XAMPP MySQL service.");
}

// Set character encoding
if (!$conn->set_charset("utf8mb4")) {
    error_log("Character Set Error: " . $conn->error);
    die("Database character encoding could not be configured.");
}

?>