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

// Get impact statistics from database
$impactStats = [];
try {
    $impactStmt = $conn->query("SELECT stat_title, stat_value FROM statistics WHERE stat_category = 'global' AND is_active = 1 LIMIT 3");
    $impactStats = $impactStmt->fetchAll();
} catch (PDOException $e) {
    // Table doesn't exist yet, use default values
    $impactStats = [];
}

// Default values if no stats
if (empty($impactStats)) {
    $impactStats = [
        ['stat_title' => 'Vessels Tracked', 'stat_value' => '10,000+'],
        ['stat_title' => 'Community Monitors', 'stat_value' => '500+'],
        ['stat_title' => 'IUU Reduction', 'stat_value' => '18%']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | About Us</title>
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
        
        .about-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            margin: 60px 0;
            align-items: center;
        }
        
        .about-text h2 {
            color: #00d4ff;
            margin: 30px 0 15px;
            font-size: 1.8rem;
        }
        
        .about-text h2:first-of-type {
            margin-top: 0;
        }
        
        .about-text p {
            line-height: 1.8;
            color: #e2e8f0;
        }
        
        .about-image img {
            width: 100%;
            border-radius: 20px;
            border: 2px solid #00d4ff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s;
        }
        
        .about-image img:hover {
            transform: scale(1.02);
        }
        
        .values {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
            margin: 50px 0;
        }
        
        .value-item {
            background: linear-gradient(135deg, #0f2a3f, #0a1928);
            padding: 15px 25px;
            border-radius: 50px;
            border: 1px solid rgba(0, 212, 255, 0.3);
            font-weight: 600;
            color: #00d4ff;
            transition: all 0.3s;
            cursor: default;
        }
        
        .value-item:hover {
            transform: translateY(-3px);
            border-color: #00d4ff;
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.2);
        }
        
        /* Impact Stats Section */
        .impact-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
            margin: 40px 0;
        }
        
        .impact-stat-card {
            background: linear-gradient(135deg, #0f2a3f, #0a1928);
            padding: 30px;
            text-align: center;
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.3);
            transition: all 0.3s;
        }
        
        .impact-stat-card:hover {
            transform: translateY(-5px);
            border-color: #00d4ff;
        }
        
        .impact-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #00d4ff;
        }
        
        .impact-label {
            color: #94a3b8;
            margin-top: 10px;
        }
        
        /* Register Section */
        .register-section {
            background: linear-gradient(135deg, rgba(0, 212, 255, 0.1), rgba(0, 136, 170, 0.1));
            border-radius: 25px;
            padding: 40px;
            margin: 50px 0;
            text-align: center;
            border: 1px solid rgba(0, 212, 255, 0.3);
        }
        
        .register-section h2 {
            color: #00d4ff;
            margin-bottom: 20px;
            font-size: 1.8rem;
        }
        
        .register-section p {
            color: #94a3b8;
            margin-bottom: 25px;
        }
        
        .register-form {
            max-width: 500px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .register-form input {
            padding: 14px 18px;
            background: rgba(10, 25, 40, 0.8);
            border: 1px solid rgba(0, 212, 255, 0.3);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .register-form input:focus {
            outline: none;
            border-color: #00d4ff;
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.3);
        }
        
        .register-form button {
            padding: 14px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border: none;
            border-radius: 12px;
            color: #0a1928;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .register-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.4);
        }
        
        .register-message {
            margin-top: 15px;
            font-size: 0.9rem;
            display: none;
        }
        
        .register-message.success {
            color: #6bcb77;
            display: block;
        }
        
        .register-message.error {
            color: #ff6b6b;
            display: block;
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
            .about-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            .values {
                gap: 12px;
            }
            .value-item {
                padding: 10px 18px;
                font-size: 0.9rem;
            }
            .page-header h1 {
                font-size: 2rem;
            }
            .register-section {
                padding: 25px;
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
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="report.php" style="color: #ff6b6b; font-weight: bold;">🚨 Report</a></li>
                <li><a href="about.php" class="active">About</a></li>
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
            <h1>Our <span class="electric">Mission</span></h1>
            <p>Data, transparency, and action to protect our oceans</p>
        </div>
    </section>

    <!-- About Content -->
    <section class="about-content">
        <div class="container">
            <div class="about-grid">
                <div class="about-text">
                    <h2>Who We Are</h2>
                    <p>Blue Wardens is a coalition of marine scientists, data analysts, and policy advocates united against illegal fishing. We provide open-source intelligence and tools to governments, NGOs, and citizens.</p>
                    
                    <h2>What We Believe</h2>
                    <p>We believe in a future where oceans are transparent, fish stocks are sustainable, and fishing communities thrive without fear of poachers.</p>
                    
                    <h2>Our Impact</h2>
                    <p>Since our founding, we have helped track over 10,000 vessels, trained 500+ community monitors, and reduced IUU fishing by 18% in partner regions.</p>
                </div>
                <div class="about-image">
                    <img src="images/ocean.jpg" alt="Healthy Ocean" onerror="this.src='https://placehold.co/500x400/0a1928/00d4ff?text=Protect+Our+Oceans'">
                </div>
            </div>
            
            <!-- Impact Stats -->
            <div class="impact-stats">
                <?php foreach ($impactStats as $stat): ?>
                <div class="impact-stat-card">
                    <div class="impact-number"><?php echo htmlspecialchars($stat['stat_value']); ?></div>
                    <div class="impact-label"><?php echo htmlspecialchars($stat['stat_title']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="values">
                <div class="value-item">🔍 Transparency</div>
                <div class="value-item">🌍 Global Cooperation</div>
                <div class="value-item">⚡ Data-Driven Action</div>
                <div class="value-item">🐟 Ocean Justice</div>
                <div class="value-item">📊 Open Data</div>
                <div class="value-item">🤝 Community First</div>
            </div>
        </div>
    </section>

    <!-- Register Section - Saves to Database -->
    <div class="container">
        <div class="register-section">
            <h2>📝 Register as a Volunteer Monitor</h2>
            <p>Join our global network of ocean guardians. Report suspicious activity and help protect our seas.</p>
            
            <?php
            $volunteer_success = '';
            $volunteer_error = '';
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['volunteer_submit'])) {
                $v_name = trim($_POST['volunteer_name']);
                $v_email = trim($_POST['volunteer_email']);
                $v_location = trim($_POST['volunteer_location']);
                $v_password = $_POST['volunteer_password'];
                
                if (empty($v_name) || empty($v_email) || empty($v_location) || empty($v_password)) {
                    $volunteer_error = "Please fill in all fields.";
                } elseif (!filter_var($v_email, FILTER_VALIDATE_EMAIL)) {
                    $volunteer_error = "Please enter a valid email address.";
                } elseif (strlen($v_password) < 6) {
                    $volunteer_error = "Password must be at least 6 characters.";
                } else {
                    $hashed_password = password_hash($v_password, PASSWORD_DEFAULT);
                    
                    try {
                        // Create volunteers table if not exists
                        $conn->exec("CREATE TABLE IF NOT EXISTS volunteers (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            name VARCHAR(100) NOT NULL,
                            email VARCHAR(100) UNIQUE NOT NULL,
                            location VARCHAR(100) NOT NULL,
                            password VARCHAR(255) NOT NULL,
                            status ENUM('pending', 'active', 'inactive') DEFAULT 'pending',
                            registered_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                        )");
                        
                        $insertStmt = $conn->prepare("INSERT INTO volunteers (name, email, location, password, status) VALUES (?, ?, ?, ?, 'pending')");
                        $insertStmt->execute([$v_name, $v_email, $v_location, $hashed_password]);
                        $volunteer_success = "Thank you! Your registration has been submitted.";
                    } catch (PDOException $e) {
                        if ($e->getCode() == 23000) {
                            $volunteer_error = "Email already registered!";
                        } else {
                            $volunteer_error = "Registration failed. Please try again.";
                        }
                    }
                }
            }
            ?>
            
            <?php if ($volunteer_success): ?>
                <div class="register-message success" style="display: block;">✅ <?php echo $volunteer_success; ?></div>
            <?php elseif ($volunteer_error): ?>
                <div class="register-message error" style="display: block;">⚠️ <?php echo $volunteer_error; ?></div>
            <?php endif; ?>
            
            <form class="register-form" method="POST" action="">
                <input type="text" name="volunteer_name" placeholder="Full Name" required>
                <input type="email" name="volunteer_email" placeholder="Email Address" required>
                <input type="password" name="volunteer_password" placeholder="Create Password" required>
                <input type="text" name="volunteer_location" placeholder="Your Location (Country/City)" required>
                <button type="submit" name="volunteer_submit">Register as Volunteer →</button>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | United Against Illegal Fishing</p>
        </div>
    </footer>

    <!-- Rain Effect Canvas -->
    <canvas id="rainCanvas"></canvas>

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
        
        console.log('About page loaded - PHP/MySQL version');
    </script>
    
    <script src="js/script.js"></script>
</body>
</html>