<?php
session_start();
include 'db.php';

if (isset($_SESSION['user_id']) && isset($_POST['title']) && isset($_POST['progress'])) {
    $uid = $_SESSION['user_id'];
    $title = $_POST['title'];
    $prog = $_POST['progress'];

    // 1. Update/Insert specific movie progress
    $stmt = $conn->prepare("INSERT INTO watch_progress (user_id, content_title, progress_seconds) 
                            VALUES (?, ?, ?) 
                            ON DUPLICATE KEY UPDATE progress_seconds = VALUES(progress_seconds)");
    $stmt->bind_param("isd", $uid, $title, $prog);
    $stmt->execute();

    // 2. Update Global Minutes (5 seconds = 0.083 minutes)
    $stmt2 = $conn->prepare("UPDATE users SET total_minutes_watched = total_minutes_watched + 0.083 WHERE id = ?");
    $stmt2->bind_param("i", $uid);
    $stmt2->execute();
    
    echo "success";
}