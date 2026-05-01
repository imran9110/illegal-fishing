<?php
session_start();

// ADMIN CHECK - If admin is logged in, show admin sidebar layout
$isLoggedIn = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;

if ($isLoggedIn && $userRole === 'admin') {
    include 'admin_header.php';
    exit();
}

// Regular user code continues below
require_once 'config/database.php';

// Get PDO connection
$conn = Database::getConnection();

// Check if user is logged in (from PHP session, not localStorage)
$isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? null;

// Get statistics from database for display
$statistics = [];
$statsStmt = $conn->query("SELECT stat_title, stat_value, icon_class FROM statistics WHERE is_active = 1 ORDER BY display_order LIMIT 3");
$statistics = $statsStmt->fetchAll();

// If no statistics in DB, use fallback values
if (empty($statistics)) {
    $statistics = [
        ['stat_title' => '20% of Catch', 'stat_value' => '20%', 'icon_class' => '🐟'],
        ['stat_title' => 'Annual Losses', 'stat_value' => '$23 Billion', 'icon_class' => '💰'],
        ['stat_title' => 'Stocks Depleted', 'stat_value' => '90%', 'icon_class' => '🌊']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Stop Illegal Fishing</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Additional styles for hero section */
        .glow-text {
            text-shadow: 0 0 20px rgba(0, 212, 255, 0.5);
        }
        .electric {
            color: #00d4ff;
        }
        .hero {
            padding: 100px 0;
            text-align: center;
            background: linear-gradient(135deg, #0a1928, #0a1a2f);
        }
        .hero-content h1 {
            font-size: 3rem;
            margin-bottom: 20px;
        }
        .hero-content p {
            font-size: 1.2rem;
            color: #94a3b8;
            max-width: 600px;
            margin: 0 auto 30px;
        }
        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
        }
        .btn {
            padding: 12px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            color: #0a1928;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.4);
        }
        .btn-secondary {
            border: 2px solid #00d4ff;
            color: #00d4ff;
        }
        .btn-secondary:hover {
            background: rgba(0, 212, 255, 0.1);
            transform: translateY(-2px);
        }
        .features {
            padding: 60px 0;
        }
        .section-title {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 40px;
        }
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }
        .feature-card {
            background: rgba(15, 42, 63, 0.6);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            text-align: center;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            border-color: #00d4ff;
        }
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        .feature-card h3 {
            color: #00d4ff;
            margin-bottom: 15px;
        }
        .feature-card p {
            color: #94a3b8;
        }
        footer {
            background: #06121e;
            padding: 30px 0;
            text-align: center;
            margin-top: 60px;
        }
        footer p {
            color: #94a3b8;
        }
        .footer-tagline {
            font-size: 0.8rem;
            margin-top: 10px;
        }

        /* NAVIGATION BAR STYLES - FIXED FOR HORIZONTAL LAYOUT */
        .navbar {
            background: rgba(10, 25, 40, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0,212,255,0.3);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 25px;
        }

        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: nowrap;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .logo-img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
        }

        .logo span {
            font-size: 1.3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ffffff, #00d4ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 1.5rem;
            margin: 0;
            padding: 0;
            flex-wrap: nowrap;
        }

        .nav-links li {
            display: inline-block;
        }

        .nav-links a {
            color: #e2e8f0;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .nav-links a:hover, .nav-links a.active {
            color: #00d4ff;
        }

        .hamburger {
            display: none;
            font-size: 1.8rem;
            cursor: pointer;
            color: #00d4ff;
        }

        @media (max-width: 992px) {
            .nav-links {
                gap: 1rem;
            }
            .nav-links a {
                font-size: 0.9rem;
            }
        }

        @media (max-width: 768px) {
            .hamburger {
                display: block;
            }
            .nav-links {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 70px;
                left: 0;
                width: 100%;
                background: #0a1928;
                padding: 20px;
                gap: 15px;
                z-index: 1000;
            }
            .nav-links.show {
                display: flex;
            }
            .nav-links li {
                display: block;
            }
            .hero-content h1 {
                font-size: 2rem;
            }
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            .btn {
                display: inline-block;
                width: 200px;
            }
        }
    </style>
</head>
<body>

    <!-- ============================================ -->
    <!-- LOGIN STATUS - PHP SESSION BASED -->
    <!-- ============================================ -->
    <script>
        // Pass PHP session data to JavaScript
        const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
        const userRole = <?php echo json_encode($userRole); ?>;
        const userName = <?php echo json_encode($userName); ?>;
        
        console.log('Login Status: ' + (isLoggedIn ? 'Logged in as ' + userRole : 'Not logged in'));
        
        // Add role badge to corner ONLY if logged in
        if (isLoggedIn) {
            const roleBadge = document.createElement('div');
            if (userRole === 'admin') {
                roleBadge.innerHTML = '👑 ADMIN MODE';
                roleBadge.style.background = '#00d4ff';
                roleBadge.style.color = '#0a1928';
            } else {
                roleBadge.innerHTML = '👤 USER MODE';
                roleBadge.style.background = '#0f2a3f';
                roleBadge.style.color = '#00d4ff';
            }
            roleBadge.style.position = 'fixed';
            roleBadge.style.bottom = '15px';
            roleBadge.style.right = '15px';
            roleBadge.style.padding = '6px 14px';
            roleBadge.style.borderRadius = '20px';
            roleBadge.style.fontSize = '0.7rem';
            roleBadge.style.fontWeight = 'bold';
            roleBadge.style.zIndex = '9999';
            roleBadge.style.fontFamily = 'monospace';
            roleBadge.style.border = '1px solid #00d4ff';
            document.body.appendChild(roleBadge);
        }
    </script>

    <!-- Navigation Bar - FIXED with horizontal layout -->
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <img src="images/logo.png" alt="Blue Wardens Logo" class="logo-img" onerror="this.src='https://placehold.co/50x50/0a1928/00d4ff?text=BW'">
                <span>BLUE WARDENS</span>
            </div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="problem.php">Problem</a></li>
                <li><a href="statistics.php">Statistics</a></li>
                <li><a href="world-map.php">World Map</a></li>
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="report.php" style="color: #ff6b6b; font-weight: bold;">🚨 Report</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if ($isLoggedIn): ?>
                    <li><a href="logout.php" style="color: #ff6b6b;">🚪 Logout (<?php echo htmlspecialchars($userName); ?>)</a></li>
                <?php else: ?>
                    <li><a href="login.php" style="color: #00d4ff;">🔐 Login</a></li>
                <?php endif; ?>
            </ul>
            <div class="hamburger" id="hamburger">☰</div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container hero-content">
            <h1 class="glow-text">Protect Our <span class="electric">Oceans</span><br>Stop Illegal Fishing</h1>
            <p>Every year, billions of fish are stolen from our oceans. Join the movement to secure marine life for future generations.</p>
            <div class="hero-buttons">
                <a href="problem.php" class="btn btn-primary">Learn More →</a>
                <a href="report.php" class="btn btn-secondary" style="background: linear-gradient(135deg, #ff6b6b, #ff4444); border: none; color: white;">🚨 Report Now</a>
            </div>
        </div>
    </section>

    <!-- Features Section - Dynamic from Database -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">The <span class="electric">Crisis</span> Beneath The Waves</h2>
            <div class="feature-grid">
                <?php foreach ($statistics as $stat): ?>
                <div class="feature-card">
                    <div class="feature-icon"><?php echo htmlspecialchars($stat['icon_class'] ?? '🐟'); ?></div>
                    <h3><?php echo htmlspecialchars($stat['stat_value']); ?></h3>
                    <p><?php echo htmlspecialchars($stat['stat_title']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | United Against Illegal Fishing</p>
            <p class="footer-tagline">Data-driven. Ocean-focused. Action-ready.</p>
        </div>
    </footer>

    <!-- Rain Effect Canvas -->
    <canvas id="rainCanvas" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 9999;"></canvas>

    <script src="js/script.js"></script>
    <script>
        // ============================================
        // RAIN EFFECT
        // ============================================
        (function() {
            const rainCanvas = document.getElementById('rainCanvas');
            if (!rainCanvas) return;
            
            rainCanvas.width = window.innerWidth;
            rainCanvas.height = window.innerHeight;
            
            const ctx = rainCanvas.getContext('2d');
            let raindrops = [];
            const RAIN_COUNT = 150;
            
            class Raindrop {
                constructor() {
                    this.x = Math.random() * rainCanvas.width;
                    this.y = Math.random() * rainCanvas.height;
                    this.length = Math.random() * 15 + 10;
                    this.speed = Math.random() * 8 + 5;
                    this.opacity = Math.random() * 0.4 + 0.2;
                }
                
                draw() {
                    ctx.beginPath();
                    ctx.moveTo(this.x, this.y);
                    ctx.lineTo(this.x, this.y + this.length);
                    ctx.strokeStyle = `rgba(0, 212, 255, ${this.opacity})`;
                    ctx.lineWidth = 1;
                    ctx.stroke();
                }
                
                update() {
                    this.y += this.speed;
                    if (this.y > rainCanvas.height) {
                        this.y = -this.length;
                        this.x = Math.random() * rainCanvas.width;
                    }
                }
            }
            
            for (let i = 0; i < RAIN_COUNT; i++) {
                raindrops.push(new Raindrop());
            }
            
            function animateRain() {
                ctx.clearRect(0, 0, rainCanvas.width, rainCanvas.height);
                for (let drop of raindrops) {
                    drop.draw();
                    drop.update();
                }
                requestAnimationFrame(animateRain);
            }
            
            animateRain();
            
            window.addEventListener('resize', () => {
                rainCanvas.width = window.innerWidth;
                rainCanvas.height = window.innerHeight;
                raindrops = [];
                for (let i = 0; i < RAIN_COUNT; i++) {
                    raindrops.push(new Raindrop());
                }
            });
        })();

        // ============================================
        // HAMBURGER MENU FUNCTIONALITY
        // ============================================
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        
        if (hamburger && navLinks) {
            hamburger.addEventListener('click', function() {
                navLinks.classList.toggle('show');
            });
        }
        
        console.log('Index page loaded - PHP/MySQL version');
    </script>
</body>
</html>