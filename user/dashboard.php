<?php
session_start();

// Protect page
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .dashboard {
            max-width: 1000px;
            margin: 40px auto;
        }

        .header {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .header h2 {
            margin: 0;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
            transition: transform 0.2s ease;
            text-align: center;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card h3 {
            margin-bottom: 10px;
            color: #333;
        }

        .card p {
            color: #777;
            font-size: 14px;
        }

        .card a {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            background: #2196f3;
            color: white;
            border-radius: 5px;
            text-decoration: none;
        }

        .card a:hover {
            background: #1976d2;
        }

        .logout {
            text-align: right;
            margin-bottom: 10px;
        }

        .logout a {
            color: white;
            text-decoration: none;
            background: #e53935;
            padding: 8px 12px;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<div class="dashboard">

    <div class="logout">
        <a href="../logout.php">Logout</a>
    </div>

    <div class="header">
        <h2>Welcome, <?= htmlspecialchars($user['name']) ?> 👋</h2>
        <p>Manage your videos and uploads</p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>📤 Upload Video</h3>
            <p>Upload new video content to your channel</p>
            <a href="upload.php">Upload Now</a>
        </div>

        <div class="card">
            <h3>🎬 My Videos</h3>
            <p>View and manage all your uploaded videos</p>
            <a href="my_videos.php">View Videos</a>
        </div>

    </div>
</div>

</body>
</html>
