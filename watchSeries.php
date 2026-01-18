<?php
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$seriesTitle = isset($_GET['title']) ? $_GET['title'] : "Series";
$initialVideo = isset($_GET['v']) ? $_GET['v'] : "movie.mp4"; // Default to movie.mp4

// Fetch the resume time for the INITIAL video specifically
$resumeTime = 0;
$stmt = $conn->prepare("SELECT progress_seconds FROM watch_progress WHERE user_id = ? AND content_title = ?");
$trackingKey = $seriesTitle . " - " . $initialVideo;
$stmt->bind_param("is", $user_id, $trackingKey);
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
    <title>Watching Series - MSP</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', sans-serif;}
        body { background: #000; color: white; overflow: hidden; }

        .player-layout { display: flex; height: 100vh; width: 100vw; }
        
        /* Main Video */
        .video-side { flex: 3; background: #000; position: relative; }
        #episodePlayer { width: 100%; height: 100%; outline: none; background: #000; }

        /* Sidebar Episode List */
        .episode-side { flex: 1; background: #050b1a; border-left: 1px solid #222; overflow-y: auto; padding: 20px; }
        .episode-side h2 { font-size: 18px; margin-bottom: 20px; color: #e50914; }
        
        .ep-card { 
            display: flex; gap: 15px; background: #111; padding: 10px; 
            border-radius: 8px; margin-bottom: 12px; cursor: pointer; transition: 0.3s;
            border: 1px solid transparent;
        }
        .ep-card:hover { background: #1a1a1a; border-color: #e50914; }
        .ep-card.active { background: #e509141a; border-color: #e50914; }
        .ep-card img { width: 100px; height: 60px; border-radius: 4px; object-fit: cover; }
        .ep-info b { font-size: 14px; display: block; }
        .ep-info span { font-size: 12px; color: #888; }

        .back-nav { position: absolute; top: 20px; left: 20px; z-index: 100; background: rgba(0,0,0,0.6); padding: 10px; border-radius: 50%; color: white; border: none; cursor: pointer; }
        
        .tracking-status {
            position: absolute; bottom: 20px; left: 20px;
            font-size: 11px; color: rgba(255,255,255,0.4);
            background: rgba(0,0,0,0.6); padding: 5px 12px; border-radius: 4px;
            pointer-events: none;
        }
    </style>
</head>
<body>

    <button onclick="history.back()" class="back-nav"><i class="fa-solid fa-arrow-left"></i></button>

    <div class="player-layout">
        <div class="video-side">
            <video id="episodePlayer" controls autoplay>
                <source id="videoSource" src="<?php echo htmlspecialchars($initialVideo); ?>" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <div class="tracking-status" id="trackStatus">
                <i class="fa-solid fa-circle-notch fa-spin"></i> Syncing Progress...
            </div>
        </div>

        <div class="episode-side">
            <h2 id="seriesName"><?php echo htmlspecialchars($seriesTitle); ?></h2>
            <div id="episodeList"></div>
        </div>
    </div>

    <script>
        const seriesTitle = <?php echo json_encode($seriesTitle); ?>;
        const player = document.getElementById('episodePlayer');
        const videoSource = document.getElementById('videoSource');
        
        let currentVideoFile = <?php echo json_encode($initialVideo); ?>;
        let dbResumeTime = <?php echo (float)$resumeTime; ?>;
        let watchInterval;
        let hasResumed = false;

        // Episode Data (Replace 'id' with your actual .mp4 filenames)
        const episodes = [
            { file: "movie.mp4", title: "Episode 1: The Beginning", thumb: "https://images.unsplash.com/photo-1626814026160-2237a95fc5a0?w=200" },
            { file: "episode2.mp4", title: "Episode 2: The Mystery", thumb: "https://images.unsplash.com/photo-1626814026160-2237a95fc5a0?w=201" },
            { file: "episode3.mp4", title: "Episode 3: The Dark Path", thumb: "https://images.unsplash.com/photo-1626814026160-2237a95fc5a0?w=202" }
        ];

        // 1. Resume Logic for Local Video
        player.addEventListener('loadedmetadata', () => {
            if (!hasResumed && dbResumeTime > 5) {
                player.currentTime = dbResumeTime;
                hasResumed = true;
            }
        });

        // 2. Manage Tracking Interval
        player.onplaying = () => {
            if (!watchInterval) {
                watchInterval = setInterval(updateWatchProgress, 5000);
            }
        };

        player.onpause = () => stopTracking();
        player.onended = () => stopTracking();

        function stopTracking() {
            clearInterval(watchInterval);
            watchInterval = null;
        }

        // 3. Database Sync
        function updateWatchProgress() {
            if (!player.paused && !player.ended) {
                const currentTime = player.currentTime;
                const trackingKey = seriesTitle + " - " + currentVideoFile;

                const formData = new FormData();
                formData.append('title', trackingKey);
                formData.append('progress', currentTime);

                fetch('update_progress.php', { method: 'POST', body: formData })
                .then(() => {
                    const status = document.getElementById('trackStatus');
                    status.innerHTML = `<i class="fa-solid fa-check"></i> Episode Progress Saved`;
                    setTimeout(() => {
                        status.innerHTML = `<i class="fa-solid fa-circle-notch fa-spin"></i> Syncing Progress...`;
                    }, 1500);
                });
            }
        }

        // 4. Switching Episodes
        function playEpisode(file) {
            stopTracking();
            hasResumed = false;
            dbResumeTime = 0; // In a real app, you might fetch this via AJAX here
            
            currentVideoFile = file;
            videoSource.src = file;
            player.load();
            player.play();
            
            renderEpisodes(file);
        }

        function renderEpisodes(currentFile) {
            const list = document.getElementById('episodeList');
            list.innerHTML = "";
            episodes.forEach((ep, index) => {
                const isActive = ep.file === currentFile ? 'active' : '';
                list.innerHTML += `
                    <div class="ep-card ${isActive}" onclick="playEpisode('${ep.file}')">
                        <img src="${ep.thumb}">
                        <div class="ep-info">
                            <b>E${index + 1} - ${ep.title}</b>
                            <span>45 mins</span>
                        </div>
                    </div>
                `;
            });
        }

        window.onload = () => renderEpisodes(currentVideoFile);
    </script>
</body>
</html>