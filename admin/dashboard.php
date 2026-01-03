<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>

    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", Arial, Helvetica, sans-serif;
            background: #f1f3f8;
            color: #333;
        }

        /* ================= SIDEBAR ================= */
        .sidebar {
            width: 240px;
            height: 100vh;
            background: linear-gradient(180deg, #1f1f3a, #16162b);
            position: fixed;
            padding-top: 25px;
            box-shadow: 3px 0 15px rgba(0,0,0,0.15);
        }

        .sidebar h2 {
            color: #ffffff;
            text-align: center;
            margin-bottom: 35px;
            font-size: 20px;
            letter-spacing: 0.5px;
        }

        .sidebar a {
            display: block;
            color: #bfc3ff;
            padding: 14px 22px;
            text-decoration: none;
            font-size: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .sidebar a:hover {
            background: rgba(255,255,255,0.08);
            color: #ffffff;
            border-left: 4px solid #6c7bff;
        }

        /* ================= LOGOUT ================= */
        .logout {
            position: absolute;
            bottom: 25px;
            width: 100%;
        }

        .logout a {
            background: linear-gradient(135deg, #ff5252, #e53935);
            color: #ffffff;
            display: block;
            margin: 0 20px;
            padding: 12px;
            text-align: center;
            border-radius: 6px;
            font-weight: bold;
            transition: 0.3s;
        }

        .logout a:hover {
            background: linear-gradient(135deg, #e53935, #c62828);
        }

        /* ================= MAIN ================= */
        .main {
            margin-left: 240px;
            padding: 30px;
        }

        /* ================= HEADER ================= */
        .header {
            background: #ffffff;
            padding: 20px 25px;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .header h2 {
            margin: 0;
            font-size: 22px;
            color: #2c2f5a;
        }

        .header p {
            margin-top: 6px;
            color: #777;
        }

        /* ================= CARDS ================= */
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
        }

        .card {
            background: #ffffff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 35px rgba(0,0,0,0.12);
        }

        .card h3 {
            margin: 10px 0;
            font-size: 18px;
            color: #2c2f5a;
        }

        .card p {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
        }

        .card a {
            display: inline-block;
            margin-top: 10px;
            padding: 10px 18px;
            background: linear-gradient(135deg, #6c7bff, #4f5dff);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            transition: 0.3s;
        }

        .card a:hover {
            background: linear-gradient(135deg, #4f5dff, #3a45d8);
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>🎬 Stream Admin</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="approve.php">Approve Videos</a>
    <a href="users.php">Manage Users</a>
    <a href="report.php">Reports</a>

    <div class="logout">
        <a href="../login.php">Logout</a>
    </div>
</div>

<!-- Main Content -->
<div class="main">

    <div class="header">
        <h2>Admin Dashboard</h2>
        <p>Welcome back, Admin 👋</p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>🎥 Pending Videos</h3>
            <p>Approve or reject uploaded videos</p>
            <a href="approve.php">Review</a>
        </div>

        <div class="card">
            <h3>👥 Users</h3>
            <p>Manage registered users</p>
            <a href="users.php">View Users</a>
        </div>

        <div class="card">
            <h3>📊 Reports</h3>
            <p>System analytics and data</p>
            <a href="report.php">View Reports</a>
        </div>

    </div>

</div>

</body>
</html>
