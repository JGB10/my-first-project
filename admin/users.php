<?php
session_start();

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "stream_db");
if ($conn->connect_error) die("DB connection failed");

/* ================= ADMIN CHECK ================= */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Access denied");
}

$msg = "";

/* ================= ADD USER ================= */
if (isset($_POST['add_user'])) {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role  = $_POST['role'];
    $pass  = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare(
        "INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)"
    );
    $stmt->bind_param("ssss", $name, $email, $pass, $role);
    $stmt->execute();

    $msg = "✅ User added successfully";
}

/* ================= UPDATE ROLE ================= */
if (isset($_POST['update_user'])) {
    $id   = (int)$_POST['user_id'];
    $role = $_POST['role'];

    $conn->query("UPDATE users SET role='$role' WHERE id=$id");
    $msg = "✅ User updated";
}

/* ================= DELETE USER ================= */
if (isset($_POST['delete_user'])) {
    $id = (int)$_POST['user_id'];

    if ($id == $_SESSION['user']['id']) {
        $msg = "❌ You cannot delete yourself";
    } else {
        $conn->query("DELETE FROM users WHERE id=$id");
        $msg = "🗑 User deleted";
    }
}

/* ================= PAGINATION ================= */
$limit = 6;
$page  = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$start = ($page - 1) * $limit;

$totalUsers = $conn->query("SELECT COUNT(*) AS t FROM users")->fetch_assoc()['t'];
$totalPages = ceil($totalUsers / $limit);

/* ================= FETCH USERS ================= */
$users = $conn->query("SELECT * FROM users ORDER BY id DESC LIMIT $start,$limit");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin | User Management</title>

<style>
body{
    margin:0;
    font-family:Arial;
    background:#f1f1f1
}
header{
    background:#1e88e5;
    color:#fff;
    padding:15px;
    font-size:20px
}
.container{
    padding:25px
}
.msg{
    background:#e3f2fd;
    padding:10px;
    border-radius:6px;
    margin-bottom:15px
}
.card{
    background:#fff;
    border-radius:8px;
    padding:15px
}

/* ===== TABLE ===== */
table{
    width:100%;
    border-collapse:collapse
}
th,td{
    padding:12px;
    border-bottom:1px solid #ddd;
    text-align:left
}
th{
    background:#f5f7fa
}

/* ===== BADGES ===== */
.badge{
    padding:5px 10px;
    border-radius:4px;
    font-size:12px;
    color:#fff
}
.admin{background:#673ab7}
.user{background:#607d8b}

/* ===== ACTION ===== */
.action-select{
    padding:8px;
    width:120px;
    font-size:14px
}
button{
    padding:8px 12px;
    border:none;
    border-radius:4px;
    cursor:pointer
}
.save{background:#4caf50;color:#fff}
.delete{background:#e53935;color:#fff}
.add{background:#1e88e5;color:#fff;margin-bottom:15px}

/* ===== MODAL ===== */
.modal{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.6);
    justify-content:center;
    align-items:center;
    z-index:999
}
.modal-box{
    background:#fff;
    padding:30px;
    border-radius:10px;
    width:500px;
    max-width:95%
}
.modal-box h3{
    margin-top:0
}
.modal-box input,
.modal-box select{
    width:100%;
    padding:14px;
    margin-top:12px;
    font-size:15px
}
.close{
    float:right;
    cursor:pointer;
    font-weight:bold
}

/* ===== PAGINATION ===== */
.pagination{
    margin-top:15px;
    text-align:center
}
.pagination a{
    padding:8px 12px;
    margin:0 3px;
    background:#fff;
    border:1px solid #ddd;
    text-decoration:none;
    color:#333
}
.pagination a.active{
    background:#1e88e5;
    color:#fff
}
</style>
</head>

<body>

<header>👮 Admin Panel — User Management</header>

<div class="container">

<?php if($msg): ?>
<div class="msg"><?= $msg ?></div>
<?php endif; ?>

<button class="add" onclick="openModal()">➕ Add New User</button>

<div class="card">
<table>
<tr>
    <th>#</th>
    <th>Name</th>
    <th>Email</th>
    <th>Priority</th>
    <th>Action</th>
</tr>

<?php $no = $start + 1; ?>
<?php while($u = $users->fetch_assoc()): ?>
<tr>
<td><?= $no++ ?></td>
<td><?= htmlspecialchars($u['name']) ?></td>
<td><?= htmlspecialchars($u['email']) ?></td>
<td>
<span class="badge <?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span>
</td>
<td>

<form method="POST" style="display:inline">
<input type="hidden" name="user_id" value="<?= $u['id'] ?>">

<select name="role" class="action-select">
    <option value="user" <?= $u['role']=='user'?'selected':'' ?>>User</option>
    <option value="admin" <?= $u['role']=='admin'?'selected':'' ?>>Admin</option>
</select>

<button name="update_user" class="save">Save</button>
</form>

<form method="POST" style="display:inline" onsubmit="return confirm('Delete user?')">
<input type="hidden" name="user_id" value="<?= $u['id'] ?>">
<button name="delete_user" class="delete">Delete</button>
</form>

</td>
</tr>
<?php endwhile; ?>
</table>

<div class="pagination">
<?php for($i=1;$i<=$totalPages;$i++): ?>
<a href="?page=<?= $i ?>" class="<?= $i==$page?'active':'' ?>"><?= $i ?></a>
<?php endfor; ?>
</div>

</div>
</div>

<!-- ===== ADD USER MODAL ===== -->
<div class="modal" id="userModal">
<div class="modal-box">
<span class="close" onclick="closeModal()">✖</span>
<h3>Add New User</h3>

<form method="POST">
<input name="name" placeholder="Name" required>
<input name="email" placeholder="Email" required>
<input name="password" type="password" placeholder="Password" required>

<select name="role">
    <option value="user">User</option>
    <option value="admin">Admin</option>
</select>

<button name="add_user" class="save" style="width:100%;margin-top:15px">
Create User
</button>
</form>
</div>
</div>

<script>
function openModal(){
    document.getElementById("userModal").style.display="flex";
}
function closeModal(){
    document.getElementById("userModal").style.display="none";
}
</script>

</body>
</html>
