<?php
include "../api/db.php";
$id = $_GET['id'];
$v = $conn->query("SELECT * FROM videos WHERE id=$id")->fetch_assoc();
?>

<h3><?= $v['title'] ?></h3>
<video controls width="600">
  <source src="<?= $v['file_url'] ?>" type="video/mp4">
</video>
