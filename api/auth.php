<?php
include "db.php";

$data = json_decode(file_get_contents("php://input"), true);

if ($_GET['action'] === 'register') {

    $name  = $conn->real_escape_string($data['name']);
    $email = $conn->real_escape_string($data['email']);
    $pass  = password_hash($data['password'], PASSWORD_DEFAULT);
    $role  = $conn->real_escape_string($data['role']);

    // Check if email already exists
    $check = $conn->query("SELECT id FROM users WHERE email='$email'");
    if ($check->num_rows > 0) {
        echo json_encode(["success"=>false,"message"=>"Email already exists"]);
        exit;
    }

    // Insert user
    $sql = "INSERT INTO users (name,email,password,role)
            VALUES ('$name','$email','$pass','$role')";

    if ($conn->query($sql)) {
        echo json_encode(["success"=>true]);
    } else {
        echo json_encode(["success"=>false,"message"=>"Registration failed"]);
    }
}
