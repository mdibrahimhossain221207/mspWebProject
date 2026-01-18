<?php
session_start();
include 'db.php'; 

// --- AUTH LOGIC ---
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? $_SESSION['username'] : "Guest";
$isPremium = false;

if ($isLoggedIn) {
    $stmt = $conn->prepare("SELECT membership FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    if($user_row = $res->fetch_assoc()){
        $isPremium = ($user_row['membership'] === 'premium');
        $_SESSION['membership'] = $user_row['membership']; 
    }
}

// Get URL Parameters
$movieTitle = isset($_GET['title']) ? $_GET['title'] : "New Release";
$type = isset($_GET['type']) ? $_GET['type'] : "free";
$ytId = isset($_GET['v']) ? $_GET['v'] : "zSWdZVtXT7E"; 

// --- HANDLE REVIEW SUBMISSION (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if ($isPremium) {
        $rating = $_POST['rating'];
        $comment = $_POST['comment'];
        $ins = $conn->prepare("INSERT INTO reviews (movie_title, username, rating, comment) VALUES (?, ?, ?, ?)");
        $ins->bind_param("ssis", $movieTitle, $username, $rating, $comment);
        $ins->execute();
        header("Location: watchTrailer.php?title=".urlencode($movieTitle)."&v=".$ytId."&type=".$type);
        exit();
    }
}

// --- FETCH REVIEWS FROM DATABASE ---
$reviews = [];
$avgRating = 0;
$revStmt = $conn->prepare("SELECT username, rating, comment FROM reviews WHERE movie_title = ? ORDER BY created_at DESC");
$revStmt->bind_param("s", $movieTitle);
$revStmt->execute();
$revRes = $revStmt->get_result();
$totalStars = 0;
while($row = $revRes->fetch_assoc()) {
    $reviews[] = $row;
    $totalStars += $row['rating'];
}
if (count($reviews) > 0) {
    $avgRating = round($totalStars / count($reviews), 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Watch Trailer - MSP Streaming</title>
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
        #mspPlayer { width: 100%; height: 100%; object-fit: cover; }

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

        /* SweetAlert Dark Style Overrides */
        .swal2-popup {
            background: #0b1326 !important;
            color: white !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
        }
        .swal2-title, .swal2-html-container { color: white !important; }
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
        <a href="movie.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Explorer</a>
        <div id="badgeContainer">
            <span class="status-badge badge-<?php echo htmlspecialchars($type); ?>">
                <?php echo htmlspecialchars($type); ?>
            </span>
        </div>
        <h1 id="displayTitle"><?php echo htmlspecialchars($movieTitle); ?></h1>

        <div class="player-section">
            <video id="mspPlayer" controls autoplay muted>
                <source src="trailer.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        </div>

        <div class="actions">
            <button class="btn btn-main" onclick="handleWatchFull()"><i class="fa-solid fa-play"></i> Watch Full Movie</button>
            <button class="btn btn-secondary"><i class="fa-solid fa-share-nodes"></i> Share</button>
        </div>

        <div class="content-grid">
            <div class="main-content">
                <div class="info-card">
                    <h3>Description</h3>
                    <p id="movieDesc">This content is streamed directly from our high-speed global servers. Experience cinematic excellence with MSP.</p>
                </div>

                <div class="comment-section">
                    <h3>Ratings & Community</h3>
                    <div class="rating-box">
                        <div><span>Rating</span><div class="avg-num" id="avgRating"><?php echo $avgRating; ?></div></div>
                        
                        <?php if ($isPremium): ?>
                        <div style="margin-left: auto; text-align: right;">
                            <span>Rate:</span>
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

                    <?php if ($isPremium): ?>
                    <form method="POST" id="reviewForm">
                        <input type="hidden" name="rating" id="ratingValue" value="0">
                        <textarea name="comment" id="commentInput" placeholder="Add a public comment..." required></textarea>
                        <button type="submit" name="submit_review" class="btn btn-main" style="padding: 10px 20px; font-size: 14px;">Post Comment</button>
                    </form>
                    <?php else: ?>
                    <div class="premium-lock-msg">
                        <i class="fa-solid fa-crown" style="color: #f1c40f;"></i> 
                        Rating and commenting are available for <b>Premium Members</b> only.
                    </div>
                    <?php endif; ?>

                    <div class="comment-list" id="commentList">
                        <?php foreach ($reviews as $rev): ?>
                        <div class="comment-item">
                            <b><?php echo htmlspecialchars($rev['username']); ?> (<?php echo $rev['rating']; ?>★)</b>
                            <p><?php echo htmlspecialchars($rev['comment']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="meta-info">
                <div class="meta-item">
                    <span>Director</span>
                    <div id="movieDirector"></div>
                </div>
                <div class="meta-item">
                    <span>Main Cast</span>
                    <div id="movieCast"></div>
                </div>
                <div class="meta-item"><span>Stream Type</span><b>Ultra HD 4K</b></div>
            </div>
        </div>

        <div class="suggestion-section">
            <h2 style="margin-bottom: 25px;">Up Next</h2>
            <div class="suggestion-grid" id="suggestionGrid"></div>
        </div>
    </div>

    <script>
        const movieTitle = <?php echo json_encode($movieTitle); ?>;
        const type = <?php echo json_encode($type); ?>;
        const ytId = <?php echo json_encode($ytId); ?>;
        const isPremiumUser = <?php echo json_encode($isPremium); ?>;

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

        // Improved Alert Design for Restricted Content
        function handleWatchFull() {
            if (type.toLowerCase() === 'paid' && !isPremiumUser) {
                Swal.fire({
                    icon: 'lock',
                    title: 'Subscription Needed',
                    text: 'Please upgrade your plan to watch the full version of ' + movieTitle,
                    showCancelButton: true,
                    confirmButtonText: 'Upgrade Now',
                    cancelButtonText: 'Maybe Later',
                    confirmButtonColor: '#e50914'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'subscription.php';
                    }
                });
            } else {
                window.location.href = `watchMovie.php?title=${encodeURIComponent(movieTitle)}&v=${ytId}`;
            }
        }

        // --- RATING STARS (Premium Only) ---
        if (isPremiumUser) {
            const starIcons = document.querySelectorAll('#starRatingInput i');
            starIcons.forEach(s => s.onclick = () => {
                const val = s.getAttribute('data-val');
                document.getElementById('ratingValue').value = val;
                starIcons.forEach(i => {
                    i.classList.replace('fa-solid', 'fa-regular');
                    if(i.getAttribute('data-val') <= val) i.classList.replace('fa-regular', 'fa-solid');
                });
            });
            
            document.getElementById('reviewForm').onsubmit = (e) => {
                if (document.getElementById('ratingValue').value == "0") {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Wait!',
                        text: 'Please select a star rating before posting your comment.',
                        confirmButtonColor: '#e50914'
                    });
                    return false;
                }
            };
        }

        // --- CAST & SUGGESTIONS ---
        window.onload = () => {
            loadSuggestions();
            const defaultImg = "https://cdn-icons-png.flaticon.com/512/149/149071.png";
            const movieData = {
                "The Batman": { director: { name: "Matt Reeves", img: "https://image.tmdb.org/t/p/w200/98YfVubB5Kk1C7vunvIuN11488I.jpg" }, cast: [{ name: "Robert Pattinson", img: "https://image.tmdb.org/t/p/w200/869mCCuV9X9zw36Cpt77TS9ub9v.jpg" }, { name: "Zoë Kravitz", img: "https://image.tmdb.org/t/p/w200/p79SBy6YmYvNnS2896No58fRpk7.jpg" }] },
                "Dune": { director: { name: "Denis Villeneuve", img: "https://image.tmdb.org/t/p/w200/96G2322K8YV1O4EwUoFvK6Tq3Yn.jpg" }, cast: [{ name: "Timothée Chalamet", img: "https://image.tmdb.org/t/p/w200/BE7pYFshn8mXnS5H5z44k9WlH5.jpg" }, { name: "Zendaya", img: "https://image.tmdb.org/t/p/w200/uY9Y2V1Iu588Y1XmYyG4uYjU6.jpg" }] }
            };
            const data = movieData[movieTitle] || { director: { name: "N/A", img: defaultImg }, cast: [{ name: "N/A", img: defaultImg }] };
            document.getElementById('movieDirector').innerHTML = `<div class="person-item"><img src="${data.director.img}" onerror="this.src='${defaultImg}'"><b>${data.director.name}</b></div>`;
            let cHtml = ""; data.cast.forEach(p => { cHtml += `<div class="person-item"><img src="${p.img}" onerror="this.src='${defaultImg}'"><b>${p.name}</b></div>`; });
            document.getElementById('movieCast').innerHTML = cHtml;
        };

        function loadSuggestions() {
            const grid = document.getElementById('suggestionGrid');
            const ms = [{title: "The Batman", v: "mqqft2Cass0", img: "https://images.unsplash.com/photo-1531259683007-016a7b628fc3?w=400"}, {title: "Dune", v: "8g18jFHCLXk", img: "https://images.unsplash.com/photo-1621955964441-c173e01c1151?w=400"}];
            ms.forEach(m => { grid.innerHTML += `<div class="suggest-card" onclick="window.location.href='watchTrailer.php?title=${encodeURIComponent(m.title)}&v=${m.v}&type=free'"><img src="${m.img}"><div class="suggest-card-body">${m.title}</div></div>`; });
        }
    </script>
</body>
</html>