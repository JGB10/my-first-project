<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "stream_db");
if ($conn->connect_error) {
    die("Database connection failed");
}

$msg = "";

/* ================= HANDLE UPLOAD ================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        $msg = "❌ Upload error";
    } else {

        $title = trim($_POST["title"] ?? "");
        $desc  = trim($_POST["description"] ?? "");

        $file = $_FILES["video"];

        /* ===== SIZE LIMIT ===== */
        if ($file['size'] > 500 * 1024 * 1024) {
            $msg = "❌ Video too large (max 500MB)";
        } else {

            $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
            $allowed = ["mp4", "webm", "ogg"];

            if (!in_array($ext, $allowed)) {
                $msg = "❌ Invalid video format";
            } else {

                /* ===== UPLOAD PATH ===== */
                $uploadDir = __DIR__ . "/uploads/videos/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                if (!is_writable($uploadDir)) {
                    die("❌ uploads/videos folder is not writable");
                }

                $newName  = uniqid("video_", true) . "." . $ext;
                $fullPath = $uploadDir . $newName;

                if (move_uploaded_file($file["tmp_name"], $fullPath)) {

                    /* ===== SAVE RELATIVE PATH ===== */
                    $dbPath = "uploads/videos/" . $newName;

                    $stmt = $conn->prepare(
                        "INSERT INTO videos (title, description, file_url, uploaded_by, created_at)
                         VALUES (?, ?, ?, 1, NOW())"
                    );
                    $stmt->bind_param("sss", $title, $desc, $dbPath);
                    $stmt->execute();

                    $msg = "✅ Video uploaded successfully";
                } else {
                    $msg = "❌ Failed to move uploaded file";
                }
            }
        }
    }
}

/* ================= FETCH VIDEOS ================= */
$videos = $conn->query("SELECT * FROM videos ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Video Upload & View</title>

<style>
body{
    font-family:Arial;
    background:#f2f4f7;
    padding:40px
}
.container{
    max-width:900px;
    margin:auto
}
.box{
    background:#fff;
    padding:25px;
    border-radius:8px;
    box-shadow:0 4px 10px rgba(0,0,0,.1);
    margin-bottom:30px
}
input,textarea,button{
    width:100%;
    margin-top:10px;
    padding:10px
}
button{
    background:#1e88e5;
    color:#fff;
    border:none;
    cursor:pointer
}
.msg{
    margin-top:10px;
    font-weight:bold
}
video{
    width:100%;
    margin-top:10px;
    background:#000;
    border-radius:6px
}
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(280px,1fr));
    gap:20px
}
.card{
    background:#fff;
    padding:15px;
    border-radius:8px;
    box-shadow:0 2px 6px rgba(0,0,0,.1)
}
h4{
    margin:5px 0
}
</style>
</head>

<body>

<div class="container">

<!-- UPLOAD FORM -->
<div class="box">
<h3>Upload Video</h3>

<?php if ($msg): ?>
<div class="msg"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<input name="title" placeholder="Title" required>
<textarea name="description" placeholder="Description"></textarea>
<input type="file" name="video" accept="video/*" required>
<button type="submit">Upload</button>
</form>
</div>

<!-- VIDEO LIST -->
<div class="box">
<h3>Uploaded Videos</h3>

<div class="grid">
<?php while ($row = $videos->fetch_assoc()): ?>
<div class="card">

<h4><?= htmlspecialchars($row['title']) ?></h4>
<p><?= htmlspecialchars($row['description']) ?></p>

<!-- ✅ PATH IS NOW EXPLICIT & CLEAR -->
<video controls preload="metadata">
    <source src="/stream/<?= htmlspecialchars($row['file_url']) ?>" type="video/mp4">
    Your browser does not support video.
</video>

</div>
<?php endwhile; ?>
</div>

</div>

</div>

</body>
</html>
