<?php
session_start();

// ADMIN CHECK - If admin is logged in, show admin sidebar layout
$isLoggedIn = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;

if ($isLoggedIn && $userRole === 'admin') {
    include 'admin_header.php';
    exit();
}

require_once 'config/database.php';

// Get PDO connection
$conn = Database::getConnection();

// Check if user is logged in (from PHP session)
$isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? null;

// Get statistics from database for the problem stats section
$statsData = [];
$statsStmt = $conn->query("SELECT stat_title, stat_value FROM statistics WHERE is_active = 1 ORDER BY display_order LIMIT 1");
$stat = $statsStmt->fetch();

// Default value if no stats in database
$illegalRate = $stat ? $stat['stat_value'] : '1 in 5';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | The Problem</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* Additional styles for problem page */
        .electric {
            color: #00d4ff;
        }
        
        .page-header {
            text-align: center;
            padding: 60px 0 40px;
            background: linear-gradient(135deg, #0a1928, #0a1a2f);
        }
        
        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        
        .page-header p {
            color: #94a3b8;
            font-size: 1.1rem;
        }
        
        .problem-content {
            padding: 40px 0;
        }
        
        .problem-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            margin-bottom: 60px;
            align-items: center;
        }
        
        .problem-text h2 {
            color: #00d4ff;
            margin-bottom: 20px;
            font-size: 1.8rem;
        }
        
        .problem-text p {
            line-height: 1.8;
            color: #e2e8f0;
            margin-bottom: 30px;
        }
        
        .problem-stats {
            background: rgba(0, 212, 255, 0.1);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
        }
        
        .stat-bubble {
            text-align: center;
        }
        
        .big-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #00d4ff;
            display: block;
        }
        
        .stat-label {
            color: #94a3b8;
            font-size: 0.9rem;
        }
        
        .problem-image img {
            width: 100%;
            border-radius: 20px;
            border: 2px solid #00d4ff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s;
        }
        
        .problem-image img:hover {
            transform: scale(1.02);
        }
        
        .damage-cards {
            margin-top: 40px;
        }
        
        .damage-cards h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 40px;
        }
        
        .damage-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }
        
        .damage-card {
            background: rgba(15, 42, 63, 0.6);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s;
        }
        
        .damage-card:hover {
            transform: translateY(-5px);
            border-color: #00d4ff;
            box-shadow: 0 10px 25px rgba(0, 212, 255, 0.2);
        }
        
        .damage-card h3 {
            color: #00d4ff;
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        
        .damage-card p {
            color: #94a3b8;
            line-height: 1.6;
        }

        /* Navigation Bar Styles */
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

        footer {
            background: #06121e;
            padding: 30px 0;
            text-align: center;
            margin-top: 60px;
        }
        
        footer p {
            color: #94a3b8;
        }

        /* Responsive Styles */
        @media (max-width: 992px) {
            .nav-links {
                gap: 1rem;
            }
            .nav-links a {
                font-size: 0.9rem;
            }
        }

        @media (max-width: 768px) {
            .problem-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            .page-header h1 {
                font-size: 2rem;
            }
            .damage-grid {
                grid-template-columns: 1fr;
            }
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
            .nav-links a {
                white-space: normal;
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

    <!-- Navigation Bar - Fixed: Only shows Login OR Logout -->
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <img src="images/logo.png" alt="Blue Wardens Logo" class="logo-img" onerror="this.src='https://placehold.co/50x50/0a1928/00d4ff?text=BW'">
                <span>BLUE WARDENS</span>
            </div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li><a href="problem.php" class="active">Problem</a></li>
                <li><a href="statistics.php">Statistics</a></li>
                <li><a href="world-map.php">World Map</a></li>
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="report.php" style="color: #ff6b6b; font-weight: bold;">🚨 Report</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <!-- Only ONE shows - either Login OR Logout -->
                <?php if ($isLoggedIn): ?>
                    <li><a href="logout.php" style="color: #ff6b6b;">🚪 Logout (<?php echo htmlspecialchars($userName); ?>)</a></li>
                <?php else: ?>
                    <li><a href="login.php" style="color: #00d4ff;">🔐 Login</a></li>
                <?php endif; ?>
            </ul>
            <div class="hamburger" id="hamburger">☰</div>
        </div>
    </nav>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>The Deepening <span class="electric">Crisis</span></h1>
            <p>Understanding the true magnitude of illegal, unreported, and unregulated (IUU) fishing</p>
        </div>
    </section>

    <!-- Problem Content -->
    <section class="problem-content">
        <div class="container">
            <div class="problem-grid">
                <div class="problem-text">
                    <h2>What Is IUU Fishing?</h2>
                    <p>Illegal, Unreported, and Unregulated (IUU) fishing includes fishing activities that violate national or international laws, fail to report catches to relevant authorities, or operate without effective conservation measures.</p>
                    <div class="problem-stats">
                        <div class="stat-bubble">
                            <span class="big-number"><?php echo htmlspecialchars($illegalRate); ?></span>
                            <span class="stat-label">Fish is caught illegally</span>
                        </div>
                    </div>
                </div>
                <div class="problem-image">
                    <img src="images/fishing.jpg" alt="Illegal fishing vessel" onerror="this.src='https://placehold.co/500x400/0a1928/00d4ff?text=Illegal+Fishing'">
                </div>
            </div>

            <div class="damage-cards">
                <h2>Three Devastating <span class="electric">Impacts</span></h2>
                <div class="damage-grid">
                    <div class="damage-card">
                        <h3>🐠 Ecosystem Collapse</h3>
                        <p>Destructive practices like bottom trawling destroy seafloor habitats that take centuries to recover.</p>
                    </div>
                    <div class="damage-card">
                        <h3>⚖️ Economic Theft</h3>
                        <p>Small-scale coastal communities lose their primary food source and livelihood to industrial poachers.</p>
                    </div>
                    <div class="damage-card">
                        <h3>🔗 Forced Labor</h3>
                        <p>Modern slavery is rampant on illegal fishing vessels, with thousands of workers trapped at sea for years.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | United Against Illegal Fishing</p>
        </div>
    </footer>

    <!-- Rain Effect Canvas -->
    <canvas id="rainCanvas" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 9999;"></canvas>

    <!-- Scripts -->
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
        // HAMBURGER MENU FUNCTIONALITY - IMPROVED
        // ============================================
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        
        if (hamburger && navLinks) {
            hamburger.addEventListener('click', function() {
                navLinks.classList.toggle('show');
            });
            
            // Close menu when clicking a link (mobile)
            const links = navLinks.querySelectorAll('a');
            links.forEach(link => {
                link.addEventListener('click', () => {
                    navLinks.classList.remove('show');
                });
            });
        }
        
        console.log('Problem page loaded - PHP/MySQL version');
    </script>
</body>
</html>