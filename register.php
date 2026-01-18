<?php
session_start();
// If the user is already logged in, don't let them register a new account
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'db.php';
$msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $_POST['username'];
    $email = $_POST['email'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT); // SECURE HASHING

    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $user, $email, $pass);
    if ($stmt->execute()) {
        header("Location: login.php?msg=Registered successfully!");
    } else { $msg = "Error: Email might already exist."; }
}
?>
<!DOCTYPE html>
<html>
<head><title>Register</title><link rel="stylesheet" href="style.css"></head>
<body>
    <div class="box">
        <h2>Register</h2>
        <p style="color:red;"><?php echo $msg; ?></p>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" class="btn">Create Account</button>
        </form>
        <p>Already a member? <a href="login.php">Login</a></p>
    </div>
</body>
</html>