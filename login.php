<?php
session_start();

// 1. REDIRECT GUARD: If already logged in, go to index.php
if (isset($_SESSION['user_id'])) {
    header("Location: index.php"); 
    exit();
}

require 'db.php';
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $pass = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // 2. PASSWORD VERIFICATION
        if (password_verify($pass, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            
            // Redirect to your main design page
            header("Location: index.php");
            exit();
        } else { 
            $error = "Invalid Password!"; 
        }
    } else { 
        $error = "User not found!"; 
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="box">
        <h2>Login</h2>
        <p style="color: red;"><?php echo $error; ?></p>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" class="btn">Sign In</button>
        </form>
        <p>New here? <a href="register.php">Register</a></p>
    </div>
</body>
</html>