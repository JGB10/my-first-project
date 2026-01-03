<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="card">
    <h2>Create Account</h2>

    <input type="text" id="name" placeholder="Full Name" required><br><br>
    <input type="email" id="email" placeholder="Email" required><br><br>
    <input type="password" id="password" placeholder="Password" required><br><br>

    <select id="role">
        <option value="viewer">Viewer</option>
        <option value="user">Content Creator</option>
    </select><br><br>

    <button type="button" onclick="register()">Register</button>
    <p id="msg"></p>

    <p>
        Already have an account?
        <a href="login.php">Login</a>
    </p>
</div>

<script>
async function register() {
    const fullname = document.getElementById("name").value;
    const email    = document.getElementById("email").value;
    const password = document.getElementById("password").value;
    const role     = document.getElementById("role").value;
    const msg      = document.getElementById("msg");

    let res = await fetch("api/auth.php?action=register", {
        method: "POST",
        headers: {"Content-Type":"application/json"},
        body: JSON.stringify({
            name: fullname,
            email: email,
            password: password,
            role: role
        })
    });

    let data = await res.json();

    if (data.success) {
        msg.style.color = "green";
        msg.innerHTML = "Registration successful ✔";
        setTimeout(() => location.href = "login.php", 1500);
    } else {
        msg.style.color = "red";
        msg.innerHTML = data.message || "Registration failed";
    }
}
</script>

</body>
</html>
