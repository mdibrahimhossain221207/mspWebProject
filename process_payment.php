<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $method = $_POST['payment_method'];
    $account = $_POST['account_number'];
    $trx_id = $_POST['trx_id'];

    // In a real scenario, you would verify the TrxID with the payment provider API here.
    // For now, we simulate success:
    
    $stmt = $conn->prepare("UPDATE users SET membership = 'premium' WHERE id = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        echo "<script>
                alert('Success! Premium Access Granted.');
                window.location.href = 'index.php';
              </script>";
    } else {
        echo "<script>
                alert('Database Error. Please contact support.');
                window.location.href = 'subscription.php';
              </script>";
    }
    
    $stmt->close();
    $conn->close();
} else {
    header("Location: subscription.php");
    exit();
}
?>