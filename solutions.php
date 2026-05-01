<?php
session_start();

// ADMIN CHECK - If admin is logged in, show admin sidebar layout
$isLoggedInAdmin = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;

if ($isLoggedInAdmin && $userRole === 'admin') {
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Solutions</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a1928, #0a1a2f);
            color: #e2e8f0;
            overflow-x: hidden;
        }

        /* Navigation */
        .navbar {
            background: rgba(10, 25, 40, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0, 212, 255, 0.3);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 1rem 0;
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
            letter-spacing: 1px;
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

        .nav-links a:hover,
        .nav-links a.active {
            color: #00d4ff;
        }

        .hamburger {
            display: none;
            font-size: 1.8rem;
            cursor: pointer;
            color: #00d4ff;
        }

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
        
        .solutions-content {
            padding: 60px 0;
        }
        
        .solution-block {
            display: flex;
            gap: 30px;
            align-items: center;
            background: rgba(15, 42, 63, 0.6);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s;
        }
        
        .solution-block:hover {
            transform: translateX(10px);
            border-color: #00d4ff;
            box-shadow: 0 10px 25px rgba(0, 212, 255, 0.2);
        }
        
        .solution-icon {
            font-size: 4rem;
            min-width: 100px;
            text-align: center;
        }
        
        .solution-text h2 {
            color: #00d4ff;
            margin-bottom: 10px;
            font-size: 1.6rem;
        }
        
        .solution-text p {
            color: #94a3b8;
            line-height: 1.6;
        }
        
        .callout {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 136, 170, 0.1));
            padding: 30px;
            border-radius: 20px;
            text-align: center;
            margin-top: 40px;
            border: 2px solid #00d4ff;
        }
        
        .callout p {
            color: #00d4ff;
            font-size: 1.2rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .btn-action {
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
        
        .btn-outline {
            border: 2px solid #00d4ff;
            color: #00d4ff;
            background: transparent;
        }
        
        .btn-outline:hover {
            background: rgba(0, 212, 255, 0.1);
            transform: translateY(-2px);
        }

        footer {
            background: #06121e;
            padding: 30px 0;
            text-align: center;
            margin-top: 60px;
            border-top: 1px solid rgba(0, 212, 255, 0.2);
        }

        footer p {
            color: #94a3b8;
        }

        /* Rain Effect Canvas */
        #rainCanvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9999;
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
            .nav-links a {
                white-space: normal;
            }
            .page-header h1 {
                font-size: 2rem;
            }
            .solution-block {
                flex-direction: column;
                text-align: center;
            }
            .solution-icon {
                font-size: 3rem;
            }
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            .btn-action {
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
        const isLoggedIn = <?php echo json_encode($isLoggedIn); ?>;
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

    <!-- Navigation Bar - FIXED: Only shows Login OR Logout, includes Report link -->
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <img src="images/logo.png" alt="Blue Wardens Logo" class="logo-img" onerror="this.src='https://placehold.co/50x50/0a1928/00d4ff?text=BW'">
                <span>BLUE WARDENS</span>
            </div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li><a href="problem.php">Problem</a></li>
                <li><a href="statistics.php">Statistics</a></li>
                <li><a href="world-map.php">World Map</a></li>
                <li><a href="solutions.php" class="active">Solutions</a></li>
                <li><a href="report.php" style="color: #ff6b6b; font-weight: bold;">🚨 Report</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <!-- FIXED: Only ONE shows - either Login OR Logout -->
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
            <h1>Technology & <span class="electric">Action</span></h1>
            <p>How we can turn the tide against illegal fishing</p>
        </div>
    </section>

    <!-- Solutions Content -->
    <section class="solutions-content">
        <div class="container">
            <div class="solution-block">
                <div class="solution-icon">🛰️</div>
                <div class="solution-text">
                    <h2>Satellite Surveillance</h2>
                    <p>Global Fishing Watch uses AI and satellite data to track vessels in near real-time, identifying suspicious behavior like disabling AIS transponders.</p>
                </div>
            </div>
            <div class="solution-block">
                <div class="solution-icon">🔗</div>
                <div class="solution-text">
                    <h2>Blockchain Traceability</h2>
                    <p>From boat to plate — blockchain ensures every fish can be traced back to legal, sustainable sources.</p>
                </div>
            </div>
            <div class="solution-block">
                <div class="solution-icon">👮</div>
                <div class="solution-text">
                    <h2>Stronger Enforcement</h2>
                    <p>Port State Measures Agreement (PSMA) denies illegal vessels access to ports, making it harder to offload catch.</p>
                </div>
            </div>
            <div class="solution-block">
                <div class="solution-icon">🌱</div>
                <div class="solution-text">
                    <h2>Community Empowerment</h2>
                    <p>Training local communities to monitor and report suspicious fishing activity in their waters.</p>
                </div>
            </div>
            <div class="callout">
                <p>🎯 <strong>Take action today:</strong> Sign petitions, support ocean NGOs, and only buy certified sustainable seafood.</p>
                <div class="action-buttons">
                    <a href="report.php" class="btn-action btn-primary">Report Suspicious Activity →</a>
                    <a href="statistics.php" class="btn-action btn-outline">View Statistics</a>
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
    <canvas id="rainCanvas"></canvas>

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
        // HAMBURGER MENU FUNCTIONALITY - FIXED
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
        
        console.log('Solutions page loaded');
    </script>
</body>
</html>