<?php
session_start();

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "stream_db");
if ($conn->connect_error) die("Database connection failed");

if (!isset($_SESSION['user'])) die("Login required");

$user_id = $_SESSION['user']['id'];
$user    = $_SESSION['user'];

$msg = "";

/* ================= UPLOAD ================= */
if (isset($_POST['upload_video'])) {
    $title = $_POST['title'];
    $desc  = $_POST['description'];
    $file  = $_FILES['video'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['mp4','webm','ogg'])) {

        if (!is_dir("uploads/videos")) mkdir("uploads/videos",0777,true);

        $path = "/stream/uploads/videos/".uniqid().".$ext";
        move_uploaded_file($file['tmp_name'], "C:/xampp/htdocs".$path);

        $stmt = $conn->prepare(
            "INSERT INTO videos (title,description,file_url,status,uploaded_by,created_at)
             VALUES (?,?,?,'pending',?,NOW())"
        );
        $stmt->bind_param("sssi",$title,$desc,$path,$user_id);
        $stmt->execute();

        $msg = "✅ Video uploaded (pending approval)";
    }
}

/* ================= PASSWORD CHANGE ================= */
if (isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];

    $row = $conn->query("SELECT password FROM users WHERE id=$user_id")->fetch_assoc();

    if (password_verify($current, $row['password'])) {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password='$hash' WHERE id=$user_id");
        $msg = "✅ Password updated";
    } else {
        $msg = "❌ Current password incorrect";
    }
}

/* ================= VIDEOS ================= */
$videos = $conn->query("SELECT * FROM videos WHERE uploaded_by=$user_id ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>User Dashboard</title>

<style>
body{margin:0;font-family:Arial;background:#f1f1f1}
header{background:#1e88e5;color:#fff;padding:15px;font-size:20px}
.layout{display:flex}
.sidebar{width:220px;background:#fff;padding:20px}
.sidebar a{display:block;padding:10px;margin-bottom:8px;color:#333;text-decoration:none;border-radius:6px}
.sidebar a:hover{background:#e3f2fd;color:#1e88e5}
.container{flex:1;padding:25px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px}

.card{background:#fff;border-radius:10px;box-shadow:0 4px 10px rgba(0,0,0,.08);cursor:pointer}
.thumb{background:#000;height:160px;position:relative}
.thumb::after{content:"▶";color:#fff;font-size:40px;position:absolute;top:50%;left:50%;transform:translate(-50%,-50%)}
.info{padding:12px}
.status{font-size:12px;font-weight:bold}
.pending{color:orange}.approved{color:green}.denied{color:red}

.modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);justify-content:center;align-items:center;z-index:999}
.modal-box{background:#fff;padding:20px;border-radius:8px;width:420px}
.modal-box input,textarea{width:100%;padding:10px;margin-top:10px}
.modal-box button{margin-top:10px;padding:10px;width:100%}
.close{float:right;cursor:pointer;font-weight:bold}

.msg{background:#e3f2fd;padding:10px;margin-bottom:15px;border-radius:6px}

.preview {
    width: 100%;
    margin-top: 10px;
    display: none;
    background: #000;
    border-radius: 6px;
}
</style>
</head>

<body>

<header>🎥 User Dashboard</header>

<div class="layout">
<aside class="sidebar">
    <a href="#">📹 My Videos</a>
    <a href="#" onclick="openModal('uploadModal')">⬆ Upload</a>
    <a href="#" onclick="openModal('profileModal')">👤 Profile</a>
    <a href="logout.php">🚪 Logout</a>
</aside>

<main class="container">

<?php if ($msg): ?><div class="msg"><?= $msg ?></div><?php endif; ?>

<h2>My Uploaded Videos</h2>

<div class="grid">
<?php while($v=$videos->fetch_assoc()): ?>
<div class="card" onclick="playVideo('<?= $v['file_url'] ?>')"> <!-- ✅ ADDED -->
    <div class="thumb"></div>
    <div class="info">
        <b><?= htmlspecialchars($v['title']) ?></b>
        <div class="status <?= $v['status'] ?>"><?= ucfirst($v['status']) ?></div>
    </div>
</div>
<?php endwhile; ?>
</div>

</main>
</div>

<!-- ✅ VIDEO PLAYER MODAL (ADDED) -->
<div id="playerModal" class="modal">
<div class="modal-box">
<span class="close" onclick="closeModal('playerModal')">✖</span>
<video id="player" controls style="width:100%;background:#000"></video>
</div>
</div>

<div id="uploadModal" class="modal">
<div class="modal-box">
<span class="close" onclick="closeModal('uploadModal')">✖</span>

<h3>Upload Video</h3>

<form method="POST" enctype="multipart/form-data">
<input name="title" placeholder="Title" required>
<textarea name="description" placeholder="Description"></textarea>
<input type="file" name="video" accept="video/*" required onchange="previewVideo(this)">
<video id="videoPreview" class="preview" controls></video>
<button name="upload_video">Upload</button>
</form>
</div>
</div>

<div id="profileModal" class="modal">
<div class="modal-box">
<span class="close" onclick="closeModal('profileModal')">✖</span>
<h3>Profile</h3>

<p><b>Name:</b> <?= htmlspecialchars($user['name']) ?></p>
<p><b>Email:</b> <?= htmlspecialchars($user['email']) ?></p>

<hr>

<form method="POST">
<input type="password" name="current_password" placeholder="Current password" required>
<input type="password" name="new_password" placeholder="New password" required>
<button name="change_password">Change Password</button>
</form>
</div>
</div>

<script>
function openModal(id){document.getElementById(id).style.display="flex"}
function closeModal(id){
    document.getElementById(id).style.display="none";
    if(id==="playerModal"){document.getElementById("player").pause()}
}

function previewVideo(input) {
    const preview = document.getElementById("videoPreview");
    const file = input.files[0];
    if (!file) return preview.style.display="none";
    preview.src = URL.createObjectURL(file);
    preview.style.display = "block";
}

function playVideo(src) {          // ✅ ADDED
    const player = document.getElementById("player");
    player.src = src;
    openModal("playerModal");
}
</script>

</body>
</html>
