<?php
// ================= BACKEND (PHP) =================
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "stream_db");
if ($conn->connect_error) {
    die("Database connection failed");
}

$msg = "";

// Handle login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = $_POST["email"];
    $password = $_POST["password"];

    $sql = "SELECT * FROM users WHERE email='$email' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows === 1) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {

            $_SESSION["user"] = $user;

            // Redirect by role
            if ($user["role"] === "admin") {
                header("Location: admin/dashboard.php");
            } elseif ($user["role"] === "user") {
                header("Location: user/dashboard.php");
            } else {
                header("Location: viewer/dashboard.php");
            }
            exit;

        } else {
            $msg = "❌ Wrong password or email";
        }

    } else {
        $msg = "❌ User not found";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        body {
            background: #eef2f3;
            font-family: Arial;
        }
        .card {
            width: 320px;
            margin: 80px auto;
            background: white;
            padding: 20px;
            border-radius: 6px;
            box-shadow: 0 0 10px #ccc;
        }
        input, button {
            width: 100%;
            padding: 10px;
        }
        button {
            background: #2196f3;
            color: white;
            border: none;
            cursor: pointer;
        }
        .msg {
            color: red;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Login</h2>

    <form method="POST">
        <input type="email" name="email" placeholder="Email" required><br><br>
        <input type="password" name="password" placeholder="Password" required><br><br>
        <button type="submit">Login</button>
    </form>

    <div class="msg"><?= $msg ?></div>

    <p>
        Don't have an account?
        <a href="register.php">Register</a>
    </p>
</div>

</body>
</html>
