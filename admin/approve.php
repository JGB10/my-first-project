<?php
session_start();

/* ======================================================
   VIDEO STREAMING (RANGE SUPPORT)
====================================================== */
if (isset($_GET['stream'])) {

    $file = "C:/xampp/htdocs" . urldecode($_GET['stream']);

    if (strpos($file, '..') !== false) {
        http_response_code(403);
        exit;
    }

    if (!file_exists($file)) {
        http_response_code(404);
        exit;
    }

    $size  = filesize($file);
    $start = 0;
    $end   = $size - 1;

    header("Content-Type: video/mp4");
    header("Accept-Ranges: bytes");
    header("Cache-Control: no-cache");

    if (isset($_SERVER['HTTP_RANGE'])) {
        preg_match('/bytes=(\d+)-(\d*)/', $_SERVER['HTTP_RANGE'], $m);
        $start = intval($m[1]);
        if (!empty($m[2])) {
            $end = intval($m[2]);
        }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }

    $length = $end - $start + 1;
    header("Content-Length: $length");

    $fp = fopen($file, 'rb');
    fseek($fp, $start);

    while (!feof($fp) && ftell($fp) <= $end) {
        echo fread($fp, 8192);
        flush();
    }

    fclose($fp);
    exit;
}

/* ======================================================
   DATABASE
====================================================== */
$conn = new mysqli("localhost", "root", "", "stream_db");
if ($conn->connect_error) die("Database connection failed");

/* ======================================================
   ADMIN CHECK
====================================================== */
if (
    !isset($_SESSION['user']['id']) ||
    $_SESSION['user']['role'] !== 'admin'
) {
    die("Access denied");
}

/* ======================================================
   ACTIONS
====================================================== */
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['approve'])) {
        $video_id = (int)$_POST['approve'];
        $admin_id = (int)$_SESSION['user']['id'];

        $stmt = $conn->prepare("
            UPDATE videos
            SET status='approved',
                approved_by=?,
                denied_by=NULL
            WHERE id=?
        ");
        $stmt->bind_param("ii", $admin_id, $video_id);
        $stmt->execute();

        $msg = "✅ Video approved";
    }

    if (isset($_POST['deny'])) {
        $video_id = (int)$_POST['deny'];
        $admin_id = (int)$_SESSION['user']['id'];

        $stmt = $conn->prepare("
            UPDATE videos
            SET status='denied',
                denied_by=?,
                approved_by=NULL
            WHERE id=?
        ");
        $stmt->bind_param("ii", $admin_id, $video_id);
        $stmt->execute();

        $msg = "❌ Video denied";
    }

    if (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];

        $row = $conn->query("SELECT file_url FROM videos WHERE id=$id")->fetch_assoc();
        if ($row && file_exists("C:/xampp/htdocs" . $row['file_url'])) {
            unlink("C:/xampp/htdocs" . $row['file_url']);
        }

        $conn->query("DELETE FROM videos WHERE id=$id");
        $msg = "🗑 Video deleted";
    }
}

/* ======================================================
   FETCH VIDEOS
====================================================== */
$videos = $conn->query("
    SELECT 
        v.*,
        u.name AS uploader,
        a.name AS approved_name,
        d.name AS denied_name
    FROM videos v
    LEFT JOIN users u ON u.id = v.uploaded_by
    LEFT JOIN users a ON a.id = v.approved_by
    LEFT JOIN users d ON d.id = v.denied_by
    ORDER BY v.id DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin | Video Moderation</title>

<style>
body{margin:0;font-family:Arial;background:#f2f4f7}
header{background:#1e88e5;color:#fff;padding:16px 30px;font-size:18px}
.container{padding:30px}
.msg{background:#e8f5e9;color:#2e7d32;padding:12px;border-radius:6px;margin-bottom:20px}
table{width:100%;border-collapse:collapse;background:#fff}
th,td{padding:12px;border-bottom:1px solid #ddd;text-align:left}
th{background:#f5f7fa}
.badge{padding:4px 10px;border-radius:4px;color:#fff;font-size:12px}
.pending{background:orange}
.approved{background:green}
.denied{background:red}
button{border:none;padding:6px 10px;border-radius:4px;cursor:pointer;font-size:13px}
.view{background:#1e88e5;color:#fff}
.approve{background:green;color:#fff}
.deny{background:red;color:#fff}
.delete{background:#333;color:#fff}
.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);justify-content:center;align-items:center;z-index:9999}
.modal-box{background:#000;padding:10px;width:95%;max-width:900px;border-radius:8px}
video{width:100%;max-height:80vh;background:#000}
.close{color:#fff;text-align:right;cursor:pointer;font-size:18px}

/* ===== ADDED STYLE ONLY ===== */
table{
    border-radius:8px;
    overflow:hidden;
    box-shadow:0 6px 16px rgba(0,0,0,.08);
}
tr:hover td{
    background:#f7faff;
}
.pagination{
    margin-top:20px;
    display:flex;
    justify-content:center;
    gap:8px;
}
.pagination button{
    padding:8px 14px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    background:#e0e0e0;
    font-weight:bold;
}
.pagination button.active{
    background:#1e88e5;
    color:#fff;
}
</style>
</head>

<body>

<header>🎬 Admin Panel — Video Moderation</header>

<div class="container">

<?php if ($msg): ?><div class="msg"><?= $msg ?></div><?php endif; ?>

<table id="videoTable">
<tr>
    <th>Title</th>
    <th>Description</th>
    <th>Uploaded By</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php while($v = $videos->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($v['title']) ?></td>
<td><?= htmlspecialchars(substr($v['description'],0,80)) ?>...</td>
<td><?= htmlspecialchars($v['uploader'] ?? 'Unknown') ?></td>
<td>
<span class="badge <?= $v['status'] ?>">
<?php
if ($v['status'] === 'approved') {
    echo "Approved by " . htmlspecialchars($v['approved_name']);
} elseif ($v['status'] === 'denied') {
    echo "Denied by " . htmlspecialchars($v['denied_name']);
} else {
    echo "Pending";
}
?>
</span>
</td>
<td>

<button class="view" onclick="openVideo('<?= $v['file_url'] ?>')">👁 View</button>

<?php if ($v['status'] === 'pending'): ?>
<form method="POST" style="display:inline">
<input type="hidden" name="approve" value="<?= $v['id'] ?>">
<button class="approve">✔</button>
</form>

<form method="POST" style="display:inline">
<input type="hidden" name="deny" value="<?= $v['id'] ?>">
<button class="deny">✖</button>
</form>
<?php endif; ?>

<form method="POST" style="display:inline" onsubmit="return confirm('Delete video?')">
<input type="hidden" name="delete" value="<?= $v['id'] ?>">
<button class="delete">🗑</button>
</form>

</td>
</tr>
<?php endwhile; ?>
</table>

<div class="pagination" id="pagination"></div>

</div>

<div class="modal" id="modal" onclick="closeVideo()">
<div class="modal-box" onclick="event.stopPropagation()">
<div class="close" onclick="closeVideo()">✖</div>
<video id="player" controls autoplay muted playsinline preload="metadata">
<source id="videoSource" type="video/mp4">
</video>
</div>
</div>

<script>
function openVideo(file) {
    const modal  = document.getElementById("modal");
    const player = document.getElementById("player");
    const source = document.getElementById("videoSource");

    source.src = "approve.php?stream=" + encodeURI(file);

    player.pause();
    player.currentTime = 0;
    player.load();

    modal.style.display = "flex";

    setTimeout(() => {
        player.play().catch(() => {});
    }, 150);
}

function closeVideo() {
    const modal  = document.getElementById("modal");
    const player = document.getElementById("player");

    player.pause();
    player.currentTime = 0;
    modal.style.display = "none";
}

/* ===== PAGINATION (10 ROWS ONLY, ADDED) ===== */
const rows = [...document.querySelectorAll("#videoTable tr")].slice(1);
const perPage = 10;
const pages = Math.ceil(rows.length / perPage);
const pagination = document.getElementById("pagination");

function showPage(p){
    rows.forEach((r,i)=>{
        r.style.display =
            (i >= (p-1)*perPage && i < p*perPage) ? "" : "none";
    });
    [...pagination.children].forEach(b=>b.classList.remove("active"));
    pagination.children[p-1].classList.add("active");
}

for(let i=1;i<=pages;i++){
    const b=document.createElement("button");
    b.textContent=i;
    b.onclick=()=>showPage(i);
    pagination.appendChild(b);
}
if(pages) showPage(1);
</script>

</body>
</html>
