<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "stream_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database connection failed");
}

header("Content-Type: application/json");
session_start();
?>
