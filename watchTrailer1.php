<?php
session_start();
include 'db.php'; 

// 1. Get Parameters from URL
$seriesTitle = isset($_GET['title']) ? $_GET['title'] : "Series Detail";
$type = isset($_GET['type']) ? $_GET['type'] : "free";
$ytId = isset($_GET['v']) ? $_GET['v'] : "Wy1pIFF5imc";

// 2. Safety Check for Session variables
$isLoggedIn = isset($_SESSION['user_id']);
$userEmail = isset($_SESSION['email']) ? $_SESSION['email'] : "Guest User";
$membership = isset($_SESSION['membership']) ? $_SESSION['membership'] : 'free';

// Check if user is premium or admin
$premiumGmails = ["yourname@gmail.com", "admin@msp.com"];
$isPremium = ($membership === 'premium' || in_array($userEmail, $premiumGmails));

// 3. Handle Form Submission to Database
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if ($isPremium) {
        $rating = $_POST['rating'];
        $comment = $_POST['comment'];
        
        $stmt = $conn->prepare("INSERT INTO series_reviews (series_title, user_email, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssis", $seriesTitle, $userEmail, $rating, $comment);
        $stmt->execute();
        
        header("Location: watchTrailer1.php?title=".urlencode($seriesTitle)."&v=".$ytId."&type=".$type."&status=success");
        exit();
    }
}

// 4. Fetch Reviews from Database
$reviews = [];
$avgRating = "0.0";
$revStmt = $conn->prepare("SELECT user_email, rating, comment FROM series_reviews WHERE series_title = ? ORDER BY created_at DESC");
$revStmt->bind_param("s", $seriesTitle);
$revStmt->execute();
$result = $revStmt->get_result();

$totalStars = 0;
while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
    $totalStars += $row['rating'];
}
if (count($reviews) > 0) {
    $avgRating = number_format($totalStars / count($reviews), 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Watch Series - MSP Streaming</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* --- THEME VARIABLES --- */
        :root {
            --bg-body: #020b1f;
            --bg-nav: rgba(2, 11, 31, 0.95);
            --bg-card: #1f2940;
            --bg-meta: rgba(255, 255, 255, 0.03);
            --text-main: white;
            --text-sub: #ccc;
            --border-color: rgba(255, 255, 255, 0.1);
            --input-bg: #020b1f;
        }

        [data-theme="light"] {
            --bg-body: #f0f2f5;
            --bg-nav: rgba(255, 255, 255, 0.95);
            --bg-card: #ffffff;
            --bg-meta: #eef0f3;
            --text-main: #1c1e21;
            --text-sub: #444;
            --border-color: #ddd;
            --input-bg: #ffffff;
        }

        /* --- MSP CINEMATIC STYLING --- */
        * { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;}
        body {background-color: var(--bg-body); color: var(--text-main); overflow-x:hidden; transition: background 0.3s, color 0.3s;}
        
        .navbar {
            display:flex; justify-content: space-between; align-items: center;
            padding:15px 5%; 
            background: var(--bg-nav);
            border-bottom: 1px solid var(--border-color);
        }

        .container { max-width: 1400px; margin: 0 auto; padding: 20px 5% 50px; }

        .back-link {
            color: #e50914; text-decoration: none; 
            display: inline-block; margin-bottom: 15px; font-size: 14px;
        }

        #theme-toggle { cursor: pointer; font-size: 18px; transition: 0.3s; }
        #theme-toggle:hover { color: #e50914; }

        .status-badge {
            display: inline-block; padding: 5px 15px; border-radius: 4px;
            font-size: 12px; font-weight: bold; text-transform: uppercase; margin-bottom: 15px;
        }
        .badge-free { background: #2ecc71; color: white; }
        .badge-paid { background: #f1c40f; color: #000; }

        h1 { font-size: 42px; margin-bottom: 20px; font-weight: 700; }

        .player-section { 
            width: 100%; height: 75vh; margin-bottom: 35px; background: #000;
            border-radius: 15px; overflow: hidden;
            box-shadow: 0 20px 50px rgba(0,0,0,0.8);
            border: 1px solid var(--border-color);
            position: relative;
        }
        #mspPlayer { width: 100%; height: 100%; object-fit: contain; background: #000; }

        .actions { display: flex; gap: 15px; margin-bottom: 40px; }
        .btn {
            padding: 14px 30px; border-radius: 6px; font-weight: bold;
            cursor: pointer; transition: 0.3s; border: none;
            display: flex; align-items: center; gap: 12px; font-size: 16px;
        }
        .btn-main { background: #e50914; color: white; }
        .btn-secondary { background: rgba(255,255,255,0.1); color: var(--text-main); border: 1px solid var(--border-color); }

        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 40px; margin-bottom: 60px; }
        .info-card h3 { color: #e50914; margin-bottom: 15px; font-size: 22px; text-transform: uppercase; }
        .info-card p { color: var(--text-sub); line-height: 1.8; margin-bottom: 25px; }

        .comment-section { background: var(--bg-card); padding: 30px; border-radius: 12px; border: 1px solid var(--border-color); }
        .rating-box {
            display: flex; align-items: center; gap: 15px; margin-bottom: 20px; 
            padding: 15px; background: rgba(0,0,0,0.1); border-radius: 8px;
        }
        .stars-input { color: #f1c40f; font-size: 24px; cursor: pointer; }
        .avg-num { font-size: 24px; font-weight: bold; color: #f1c40f; }
        textarea { 
            width: 100%; height: 100px; background: var(--input-bg); border: 1px solid var(--border-color); 
            border-radius: 8px; color: var(--text-main); padding: 15px; margin: 15px 0; resize: none; 
        }
        .comment-list { margin-top: 20px; max-height: 300px; overflow-y: auto; }
        .comment-item { padding: 12px 0; border-bottom: 1px solid var(--border-color); }
        .comment-item b { color: #e50914; font-size: 14px; }
        .comment-item p { color: var(--text-sub); }

        .suggestion-section { margin-top: 50px; border-top: 1px solid var(--border-color); padding-top: 40px; }
        .suggestion-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .suggest-card { background: var(--bg-card); border-radius: 10px; overflow: hidden; cursor: pointer; transition: 0.3s; border: 1px solid var(--border-color); }
        .suggest-card img { width: 100%; height: 300px; object-fit: cover; }
        .suggest-card-body { padding: 15px; text-align: center; font-weight: 600; color: var(--text-main); }

        .meta-info { display: flex; flex-direction: column; gap: 20px; background: var(--bg-meta); padding: 30px; border-radius: 12px; height: fit-content; border: 1px solid var(--border-color);}
        .meta-item span { display: block; color: #888; font-size: 13px; margin-bottom: 10px; }
        
        .person-item { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
        .person-item img { 
            width: 50px; height: 50px; border-radius: 50%; object-fit: cover; 
            border: 2px solid #e50914; background: #333; 
        }
        .person-item b { font-size: 15px; color: var(--text-main); }

        .premium-lock-msg {
            background: rgba(229, 9, 20, 0.1);
            border: 1px dashed #e50914;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            color: var(--text-main);
            font-size: 14px;
        }

        /* Custom SweetAlert Styles for MSP */
        .swal2-popup {
            background-color: #1f2940 !important;
            color: #fff !important;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .swal2-title, .swal2-content { color: #fff !important; }
        .swal2-confirm { background-color: #e50914 !important; }

        @media(max-width: 992px) {
            .content-grid { grid-template-columns: 1fr; }
            .player-section { height: 45vh; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <img src="logo.png" style="height:35px; cursor:pointer;" alt="MSP" onclick="location.href='index.php'">
        <i class="fa-solid fa-moon" id="theme-toggle"></i>
    </nav>

    <div class="container">
        <a href="series.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Series Explorer</a>
        <div id="badgeContainer">
            <span class="status-badge badge-<?php echo $type; ?>"><?php echo $type; ?></span>
        </div>
        <h1 id="displayTitle"><?php echo htmlspecialchars($seriesTitle); ?></h1>

        <div class="player-section">
            <video id="mspPlayer" controls autoplay muted>
                <source src="trailer.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>

        <div class="actions">
            <button class="btn btn-main" onclick="handleWatchFullSeries()"><i class="fa-solid fa-play"></i> Watch Full Series</button>
            <button class="btn btn-secondary"><i class="fa-solid fa-share-nodes"></i> Share</button>
        </div>

        <div class="content-grid">
            <div class="main-content">
                <div class="info-card">
                    <h3>Series Overview</h3>
                    <p id="seriesDesc">Stream all episodes of this series in Ultra HD 4K. Only on MSP Streaming Platforms.</p>
                </div>

                <div class="comment-section">
                    <h3>Fan Ratings</h3>
                    <div class="rating-box">
                        <div><span>Avg. Rating</span><div class="avg-num" id="avgRating"><?php echo $avgRating; ?></div></div>
                        
                        <?php if($isPremium): ?>
                        <div style="margin-left: auto; text-align: right;">
                            <span>Your Rate:</span>
                            <div class="stars-input" id="starRatingInput">
                                <i class="fa-regular fa-star" data-val="1"></i>
                                <i class="fa-regular fa-star" data-val="2"></i>
                                <i class="fa-regular fa-star" data-val="3"></i>
                                <i class="fa-regular fa-star" data-val="4"></i>
                                <i class="fa-regular fa-star" data-val="5"></i>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if($isPremium): ?>
                    <form method="POST" id="reviewForm" onsubmit="return validateReview()">
                        <input type="hidden" name="rating" id="ratingValue" value="0">
                        <textarea name="comment" id="commentInput" placeholder="Write your review about the series..." required></textarea>
                        <button type="submit" name="submit_review" class="btn btn-main" style="padding: 10px 20px; font-size: 14px;">Post Review</button>
                    </form>
                    <?php else: ?>
                    <div class="premium-lock-msg">
                        <i class="fa-solid fa-crown" style="color: #f1c40f;"></i> 
                        Rating and commenting are available for <b>Premium Members</b> only.
                    </div>
                    <?php endif; ?>

                    <div class="comment-list" id="commentList">
                        <?php foreach($reviews as $rev): ?>
                        <div class="comment-item">
                            <b><?php echo htmlspecialchars($rev['user_email']); ?> (<?php echo $rev['rating']; ?>★)</b>
                            <p><?php echo htmlspecialchars($rev['comment']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="meta-info">
                <div class="meta-item">
                    <span>Creator</span>
                    <div id="seriesCreator"></div>
                </div>
                <div class="meta-item">
                    <span>Leading Cast</span>
                    <div id="seriesCast"></div>
                </div>
                <div class="meta-item"><span>Format</span><b>Full Series (Seasons Included)</b></div>
            </div>
        </div>

        <div class="suggestion-section">
            <h2 style="margin-bottom: 25px;">More Series Like This</h2>
            <div class="suggestion-grid" id="suggestionGrid"></div>
        </div>
    </div>

    <script>
        const seriesTitle = <?php echo json_encode($seriesTitle); ?>;
        const ytId = <?php echo json_encode($ytId); ?>;
        const type = <?php echo json_encode($type); ?>;
        const isPremium = <?php echo json_encode($isPremium); ?>;

        // --- THEME ---
        const themeToggle = document.getElementById('theme-toggle');
        const body = document.body;
        const applyTheme = (t) => {
            if (t === 'light') { body.setAttribute('data-theme', 'light'); themeToggle.classList.replace('fa-moon', 'fa-sun'); }
            else { body.removeAttribute('data-theme'); themeToggle.classList.replace('fa-sun', 'fa-moon'); }
        };
        themeToggle.addEventListener('click', () => {
            const nt = body.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            localStorage.setItem('theme', nt); applyTheme(nt);
        });
        applyTheme(localStorage.getItem('theme'));

        // --- CINEMATIC ALERTS ---
        function handleWatchFullSeries() {
            if (type.toLowerCase() === 'paid' && !isPremium) {
                Swal.fire({
                    icon: 'lock',
                    title: 'Premium Series',
                    text: 'This series is locked. Please upgrade to a Premium Plan to gain access.',
                    confirmButtonText: 'View Plans',
                    showCancelButton: true,
                    cancelButtonText: 'Maybe Later'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'pricing.php';
                    }
                });
            } else {
                window.location.href = `watchSeries.php?title=${encodeURIComponent(seriesTitle)}&v=${ytId}`;
            }
        }

        function validateReview() {
            const rating = document.getElementById('ratingValue').value;
            if (rating == "0") {
                Swal.fire({
                    icon: 'warning',
                    title: 'Wait!',
                    text: 'Please select a star rating before posting your review.',
                    confirmButtonColor: '#e50914'
                });
                return false;
            }
            return true;
        }

        // Check if just posted a review
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.get('status') === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Review Shared!',
                text: 'Your fan rating has been recorded.',
                timer: 2000,
                showConfirmButton: false
            });
        }

        // --- STAR INTERACTION ---
        if (isPremium) {
            const starIcons = document.querySelectorAll('#starRatingInput i');
            starIcons.forEach(s => s.onclick = () => {
                const val = s.getAttribute('data-val');
                document.getElementById('ratingValue').value = val;
                starIcons.forEach(i => {
                    i.classList.replace('fa-solid', 'fa-regular');
                    if(i.getAttribute('data-val') <= val) i.classList.replace('fa-regular', 'fa-solid');
                });
            });
        }

        // --- LOAD METADATA ---
        window.onload = () => {
            loadSuggestions();
            const seriesData = {
                "Stranger Things": { creator: { name: "The Duffer Brothers", img: "https://image.tmdb.org/t/p/w200/96G2322K8YV1O4EwUoFvK6Tq3Yn.jpg" }, cast: [{ name: "Millie Bobby Brown", img: "https://image.tmdb.org/t/p/w200/h66S9S97zI86p6idX3pXWInC7E.jpg" }, { name: "Finn Wolfhard", img: "https://image.tmdb.org/t/p/w200/pe9G5V7684p6idX3pXWInC7E.jpg" }] }
            };
            const defaultImg = "https://cdn-icons-png.flaticon.com/512/149/149071.png";
            const data = seriesData[seriesTitle] || { creator: { name: "Series Creator", img: defaultImg }, cast: [{ name: "Cast N/A", img: defaultImg }] };
            document.getElementById('seriesCreator').innerHTML = `<div class="person-item"><img src="${data.creator.img}" onerror="this.src='${defaultImg}'"><b>${data.creator.name}</b></div>`;
            let castHtml = ""; data.cast.forEach(p => { castHtml += `<div class="person-item"><img src="${p.img}" onerror="this.src='${defaultImg}'"><b>${p.name}</b></div>`; });
            document.getElementById('seriesCast').innerHTML = castHtml;
        };

        function loadSuggestions() {
            const grid = document.getElementById('suggestionGrid');
            const suggestions = [{title: "The Last of Us", v: "uLtkt8BonwM", img: "https://images.unsplash.com/photo-1616530940355-351fabd9524b?w=400"}, {title: "Breaking Bad", v: "HhesaQXLuRY", img: "https://images.unsplash.com/photo-1533488765986-dfa2a9939acd?w=400"}];
            suggestions.forEach(m => { grid.innerHTML += `<div class="suggest-card" onclick="window.location.href='watchTrailer1.php?title=${encodeURIComponent(m.title)}&v=${m.v}&type=free'"><img src="${m.img}"><div class="suggest-card-body">${m.title}</div></div>`; });
        }
    </script>
</body>
</html>