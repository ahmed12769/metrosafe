<?php
// index.php - Metro Safe Interactive Video Landing Page (Main Portal)
header("Content-Type: text/html; charset=UTF-8");
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
$isLoggedIn = isset($_SESSION['user_name']);
$userName = $_SESSION['user_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Metro Safe - AI Powered Safety & Monitoring</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

  <div class="page-frame" id="interactiveHero">

    <video class="bg-video" id="introVideo" autoplay muted loop playsinline preload="metadata" poster="images/1da4154d7016662fb8635dd5ce9e5ad09f005e59.png">
      <source src="images/Metro_train_approaching_camera_f61c40b7.mp4 (2).mp4" type="video/mp4">
    </video>

    <header class="navbar">
      <div class="container nav-container">
        <div class="logo">
          <a href="index.php"><img src="images/IMG.jpg.jpeg" alt="Metro Safe Logo"></a>
        </div>
        <ul class="nav-links">
          <li class="dropdown">
            <a href="index.php" class="dropdown-toggle">
              <i class="fa-solid fa-house"></i>
              <span>Home</span>
            </a>
            <ul class="menu">
              <li><a href="index.php"><i class="fa-solid fa-house"></i> Main Portal</a></li>
              <li><a href="track-people/index.php"><i class="fa-solid fa-person-rays"></i> Tracked People</a></li>
              <li><a href="live-monitoring/index.php"><i class="fa-regular fa-eye"></i> Live AI Camera</a></li>
              <li><a href="metro-track/index.html"><i class="fa-solid fa-clock-rotate-left"></i> Report Status</a></li>
            </ul>
          </li>

          <li class="dropdown">
            <a href="#about" class="dropdown-toggle">
              <i class="fa-solid fa-shield-halved"></i>
              <span>About the system</span>
            </a>
            <ul class="menu">
              <li><a href="metro-how-it-works/index.php"><i class="fa-regular fa-file-lines"></i> Project Overview</a></li>
              <li><a href="view-reports.php"><i class="fa-solid fa-sliders"></i> Control room</a></li>
              <li><a href="metro-how-it-works/index.php"><i class="fa-solid fa-shield-halved"></i> Safety & Security</a></li>
              <li><a href="live-monitoring/index.php"><i class="fa-regular fa-eye"></i> Live Monitoring</a></li>
            </ul>
          </li>

          <li class="dropdown">
            <a href="#features" class="dropdown-toggle">
              <i class="fa-solid fa-star"></i>
              <span>Features</span>
            </a>
            <ul class="menu">
              <li><a href="porject-2/index.html"><i class="fa-solid fa-camera"></i> Report an Incident</a></li>
              <li><a href="metro-track/index.html"><i class="fa-solid fa-triangle-exclamation"></i> Track Report</a></li>
              <li><a href="metro-lines/index.php"><i class="fa-solid fa-train-subway"></i> Metro Lines & Schedule</a></li>
              <li><a href="metro-occupancy/index.php"><i class="fa-solid fa-users"></i> Crowd Status</a></li>
              <li><a href="metro-navigation/index.php"><i class="fa-solid fa-map-location-dot"></i> Indoor Navigation</a></li>
              <li><a href="metro-lines/tickets.php"><i class="fa-solid fa-ticket"></i> Ticket Booking</a></li>
              <li><a href="track-people/index.php"><i class="fa-solid fa-person-rays"></i> Tracked People</a></li>
              <li><a href="metro-trackperson/index.php"><i class="fa-solid fa-location-dot"></i> Live Map & GPS Tracking</a></li>
              <li><a href="live-monitoring/index.php"><i class="fa-solid fa-video"></i> AI Surveillance</a></li>
            </ul>
          </li>

          <li>
            <a href="metro-how-it-works/index.php">
              <i class="fa-solid fa-gear"></i>
              <span>How it works</span>
            </a>
          </li>

          <li class="dropdown">
            <a href="#mobile-app" class="dropdown-toggle">
              <i class="fa-solid fa-mobile-screen"></i>
              <span>Mobile App</span>
            </a>
            <ul class="menu">
              <li><a href="#"><i class="fa-solid fa-download"></i> Download App</a></li>
              <li><a href="#"><i class="fa-solid fa-mobile-screen-button"></i> App Overview</a></li>
            </ul>
          </li>

          <li class="dropdown">
            <a href="#faq" class="dropdown-toggle">
              <i class="fa-solid fa-circle-question"></i>
              <span>FAQ</span>
            </a>
            <ul class="menu">
              <li><a href="#"><i class="fa-solid fa-headset"></i> Customer Service</a></li>
              <li><a href="#"><i class="fa-solid fa-phone-volume"></i> Metro Emergency Number</a></li>
            </ul>
          </li>
        </ul>

        <div class="search-box">
          <input type="text" id="landingSearch" placeholder="Search Person ID or Report...">
          <button onclick="handleQuickSearch()"><i class="fa-solid fa-magnifying-glass"></i></button>
        </div>

        <div class="btn">
          <?php if ($isLoggedIn): ?>
            <span style="color:#04C0FF; font-weight:700; margin-right:8px;">Hi, <?= htmlspecialchars($userName) ?></span>
            <button class="signup" onclick="window.location.href='logout.php'">Logout</button>
          <?php else: ?>
            <button class="login" onclick="window.location.href='login.html'">Log In</button>
            <button class="signup" onclick="window.location.href='signup.html'">Sign Up</button>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <section class="hero bg-1" id="home">
      <div class="container">
        <div class="hero-text">
          <h4>AI-POWERED</h4>
          <h1>SAFETY & <br>MONITORING</h1>
          <h4>For safer journeys</h4>
          <p>AI-powered metro system for safer journeys, smarter operations, and a more sustainable city.</p>
          <div class="bb">
            <button onclick="window.location.href='track-people/index.php'">Explore the system <i class="fa-solid fa-arrow-right-long"></i></button>
          </div>
        </div>
      </div>

      <a href="metro-occupancy/index.php" class="status-card" title="Check Metro Occupancy & Control Room">
        <div class="status-top">
          <i class="fa-solid fa-train"></i>
          <div>
            <h3>Control Room</h3>
            <p>Check Metro Occupancy</p>
          </div>
        </div>
        <div class="progress-bar">
          <div class="progress-fill"></div>
        </div>
      </a>
    </section>

  </div>

  <script src="landing.js" defer></script>
  <script>
    function handleQuickSearch() {
      const q = document.getElementById('landingSearch').value.trim();
      if (!q) return;
      if (q.startsWith('#MS') || q.startsWith('MS-')) {
        window.location.href = `metro-track/index.html?report=${encodeURIComponent(q)}`;
      } else {
        window.location.href = `metro-trackperson/index.php?person=${encodeURIComponent(q)}`;
      }
    }
    document.getElementById('landingSearch').addEventListener('keydown', (e) => {
      if (e.key === 'Enter') handleQuickSearch();
    });
  </script>
</body>
</html>
