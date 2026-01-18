<?php
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$movieTitle = isset($_GET['title']) ? $_GET['title'] : "Unknown Movie";

// Fetch saved progress from Database for this movie/user
$resumeTime = 0;
$stmt = $conn->prepare("SELECT progress_seconds FROM watch_progress WHERE user_id = ? AND content_title = ?");
$stmt->bind_param("is", $user_id, $movieTitle);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $resumeTime = $row['progress_seconds'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Watching - MSP Streaming</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', sans-serif;}
        body { background-color:#000; color:white; overflow:hidden; }
        .video-container { width: 100vw; height: 100vh; position: relative; background: #000; }
        #fullPlayer { width: 100%; height: 100%; outline: none; }
        .overlay-controls {
            position: absolute; top: 20px; left: 20px; z-index: 10;
            display: flex; align-items: center; gap: 20px;
            background: rgba(0,0,0,0.5); padding: 10px 20px; border-radius: 50px;
            transition: opacity 0.3s;
        }
        .back-btn { color: white; text-decoration: none; font-size: 18px; }
        .tracking-status {
            position: absolute; bottom: 20px; right: 20px;
            font-size: 12px; color: rgba(255,255,255,0.5);
            background: rgba(0,0,0,0.6); padding: 5px 15px; border-radius: 4px;
            pointer-events: none;
        }
    </style>
</head>
<body>

    <div class="video-container">
        <div class="overlay-controls" id="topControls">
            <a href="movie.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i></a>
            <span id="movieTitleDisplay"><?php echo htmlspecialchars($movieTitle); ?></span>
        </div>

        <video id="fullPlayer" controls autoplay>
            <source src="movie.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>

        <div class="tracking-status" id="trackStatus">
            <i class="fa-solid fa-circle-notch fa-spin"></i> Tracking Watch Time...
        </div>
    </div>

    <script>
        const movieTitle = <?php echo json_encode($movieTitle); ?>;
        const dbResumeTime = <?php echo (float)$resumeTime; ?>;
        const player = document.getElementById('fullPlayer');
        let watchInterval;
        let hasResumed = false;

        // 1. Resume Playback Logic
        player.addEventListener('loadedmetadata', () => {
            if (!hasResumed && dbResumeTime > 5) {
                player.currentTime = dbResumeTime;
                hasResumed = true;
            }
        });

        // 2. Track Progress when playing
        player.onplaying = () => {
            if (!watchInterval) {
                watchInterval = setInterval(updateWatchProgress, 5000);
            }
        };

        // 3. Stop tracking when paused or ended
        player.onpause = () => {
            stopTracking();
        };

        player.onended = () => {
            stopTracking();
            // Optional: Mark as finished in DB or redirect
        };

        function stopTracking() {
            clearInterval(watchInterval);
            watchInterval = null;
        }

        // 4. AJAX Sync function
        function updateWatchProgress() {
            if (!player.paused && !player.ended) {
                const currentTime = player.currentTime;

                const formData = new FormData();
                formData.append('title', movieTitle);
                formData.append('progress', currentTime);

                fetch('update_progress.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    const status = document.getElementById('trackStatus');
                    status.innerHTML = `<i class="fa-solid fa-check"></i> Cloud Synced`;
                    setTimeout(() => {
                        status.innerHTML = `<i class="fa-solid fa-circle-notch fa-spin"></i> Tracking Watch Time...`;
                    }, 1500);
                })
                .catch(err => console.error('Sync Error:', err));
            }
        }

        // Hide controls on idle (Optional UI polish)
        let timeout;
        const topControls = document.getElementById('topControls');
        document.onmousemove = () => {
            topControls.style.opacity = "1";
            clearTimeout(timeout);
            timeout = setTimeout(() => { topControls.style.opacity = "0"; }, 3000);
        };
    </script>
</body>
</html>