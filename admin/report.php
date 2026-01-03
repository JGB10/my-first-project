<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "stream_db");
if ($conn->connect_error) {
    die("Database connection failed");
}

/* ============ BASIC AUTH CHECK ============= */
if (!isset($_SESSION['user'])) {
    die("Access denied");
}

/* ================= DATE FILTER (ADDED ONLY) ================= */
$from_date = $_GET['from'] ?? '';
$to_date   = $_GET['to'] ?? '';

$date_sql = '';
if ($from_date && $to_date) {
    $date_sql = " AND DATE(v.created_at) BETWEEN '$from_date' AND '$to_date' ";
}

/* ================= PDF EXPORT (ADDED ONLY) ================= */
if (isset($_GET['pdf'])) {

    /* ✅ ONLY FIX HERE */
    require __DIR__ . '/../lib/fpdf/fpdf.php';

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',14);
    $pdf->Cell(0,10,'System Report',0,1,'C');
    $pdf->Ln(5);

    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(60,8,'Title',1);
    $pdf->Cell(40,8,'Uploader',1);
    $pdf->Cell(40,8,'Date',1);
    $pdf->Cell(30,8,'Status',1);
    $pdf->Ln();

    $result = $conn->query("
        SELECT 
            v.title,
            COALESCE(u.name, 'Unknown User') AS name,
            v.created_at,
            v.status
        FROM videos v
        LEFT JOIN users u ON v.user_id = u.id
        WHERE 1=1 $date_sql
        ORDER BY v.created_at DESC
    ");

    $pdf->SetFont('Arial','',10);
    while ($row = $result->fetch_assoc()) {
        $pdf->Cell(60,8,$row['title'],1);
        $pdf->Cell(40,8,$row['name'],1);
        $pdf->Cell(40,8,$row['created_at'],1);
        $pdf->Cell(30,8,ucfirst($row['status']),1);
        $pdf->Ln();
    }

    $pdf->Output();
    exit;
}

/* ============ REPORT QUERIES ================ */

// total users
$total_users = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'] ?? 0;

// total videos
$total_videos = $conn->query("SELECT COUNT(*) AS total FROM videos")->fetch_assoc()['total'] ?? 0;

// approved videos
$approved_videos = $conn->query("SELECT COUNT(*) AS total FROM videos WHERE status='approved'")->fetch_assoc()['total'] ?? 0;

// pending videos
$pending_videos = $conn->query("SELECT COUNT(*) AS total FROM videos WHERE status='pending'")->fetch_assoc()['total'] ?? 0;

// denied videos
$denied_videos = $conn->query("SELECT COUNT(*) AS total FROM videos WHERE status='denied'")->fetch_assoc()['total'] ?? 0;

/* ================= PAGINATION ================= */
$limit = 10;
$page  = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$total_rows = $conn->query("SELECT COUNT(*) AS total FROM videos")->fetch_assoc()['total'] ?? 0;
$total_pages = max(1, ceil($total_rows / $limit));

/* ================= LATEST VIDEOS ================= */
$latest_videos = $conn->query("
    SELECT 
        v.title,
        COALESCE(u.name, 'Unknown User') AS name,
        v.created_at,
        v.status
    FROM videos v
    LEFT JOIN users u ON v.user_id = u.id
    WHERE 1=1 $date_sql
    ORDER BY v.created_at DESC
    LIMIT $limit OFFSET $offset
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Report</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        background: linear-gradient(135deg, #eef2f7, #f9fbfd);
        padding: 20px;
        color: #333;
    }

    h1 {
        margin-bottom: 25px;
        font-size: 26px;
        color: #2c3e50;
    }

    h2 {
        color: #34495e;
    }

    /* cards */
    .cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 18px;
        margin-bottom: 30px;
    }

    .card {
        background: #ffffff;
        padding: 22px;
        border-radius: 10px;
        box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        text-align: center;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 24px rgba(0,0,0,0.12);
    }

    .card h2 {
        margin: 0;
        font-size: 30px;
        color: #007bff;
    }

    .card p {
        margin-top: 6px;
        font-size: 14px;
        color: #666;
    }

    /* filter form */
    form {
        background: #ffffff;
        padding: 15px;
        border-radius: 8px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        display: inline-block;
    }

    form input[type="date"] {
        padding: 6px 8px;
        border-radius: 4px;
        border: 1px solid #ccc;
    }

    form button {
        padding: 6px 14px;
        border: none;
        background: #007bff;
        color: #fff;
        border-radius: 4px;
        cursor: pointer;
        font-weight: bold;
    }

    form button:hover {
        background: #0056b3;
    }

    form a {
        margin-left: 10px;
        color: #007bff;
        font-weight: bold;
        text-decoration: none;
    }

    form a:hover {
        text-decoration: underline;
    }

    /* table */
    table {
        width: 100%;
        background: #ffffff;
        border-collapse: collapse;
        margin-top: 25px;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(0,0,0,0.08);
    }

    th, td {
        padding: 14px;
        border-bottom: 1px solid #eee;
        text-align: left;
        font-size: 14px;
    }

    th {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: #fff;
        font-weight: bold;
        text-transform: uppercase;
        font-size: 13px;
    }

    tr:hover td {
        background: #f7faff;
    }

    /* status colors */
    .status-approved {
        color: #28a745;
        font-weight: bold;
    }

    .status-pending {
        color: #f39c12;
        font-weight: bold;
    }

    .status-denied {
        color: #e74c3c;
        font-weight: bold;
    }

    /* pagination */
    .pagination {
        margin-top: 20px;
        text-align: center;
    }

    .pagination a {
        padding: 7px 14px;
        margin: 0 4px;
        background: #ffffff;
        border: 1px solid #007bff;
        color: #007bff;
        text-decoration: none;
        border-radius: 6px;
        font-size: 14px;
    }

    .pagination a:hover {
        background: #007bff;
        color: #ffffff;
    }

    .pagination a.active {
        background: #007bff;
        color: #fff;
        font-weight: bold;
    }
</style>

</head>
<body>

<h1>📊 System Report</h1>

<div class="cards">
    <div class="card"><h2><?= $total_users ?></h2><p>Total Users</p></div>
    <div class="card"><h2><?= $total_videos ?></h2><p>Total Videos</p></div>
    <div class="card"><h2><?= $approved_videos ?></h2><p>Approved Videos</p></div>
    <div class="card"><h2><?= $pending_videos ?></h2><p>Pending Videos</p></div>
    <div class="card"><h2><?= $denied_videos ?></h2><p>Denied Videos</p></div>
</div>

<form method="get" style="margin-top:20px;">
    From: <input type="date" name="from" value="<?= $from_date ?>">
    To: <input type="date" name="to" value="<?= $to_date ?>">
    <button type="submit">Filter</button>
    <a href="?pdf=1&from=<?= $from_date ?>&to=<?= $to_date ?>" target="_blank">Export PDF</a>
</form>

<h2 style="margin-top:30px;">Latest Video Uploads</h2>

<table>
    <tr>
        <th>Title</th>
        <th>Uploader</th>
        <th>Date</th>
        <th>Status</th>
    </tr>

    <?php if ($latest_videos && $latest_videos->num_rows > 0): ?>
        <?php while ($row = $latest_videos->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['title']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['created_at']) ?></td>
                <td class="status-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr><td colspan="4">No data available</td></tr>
    <?php endif; ?>
</table>

<div class="pagination">
<?php for ($i = 1; $i <= $total_pages; $i++): ?>
    <a href="?page=<?= $i ?>&from=<?= $from_date ?>&to=<?= $to_date ?>" class="<?= $i === $page ? 'active' : '' ?>">
        <?= $i ?>
    </a>
<?php endfor; ?>
</div>

</body>
</html>
