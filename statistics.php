<?php
session_start();

// ADMIN CHECK - If admin is logged in, show admin sidebar layout
$isLoggedInAdmin = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;

if ($isLoggedInAdmin && $userRole === 'admin') {
    include 'admin_header.php';
    exit();
}

// Simple session check without database dependency
$isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? null;

// Static statistics data (works without database)
$statsCards = [
    ['stat_title' => 'Annual Global Losses', 'stat_value' => '$23 Billion', 'stat_description' => 'Annual Global Losses to Illegal Fishing'],
    ['stat_title' => 'Global Fish Stocks', 'stat_value' => '90%', 'stat_description' => 'Global Fish Stocks Overexploited'],
    ['stat_title' => 'Marine Species', 'stat_value' => '520+', 'stat_description' => 'Marine Species at Risk of Extinction']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Statistics</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.3);
        }

        .logo-icon:hover {
            transform: scale(1.05) rotate(5deg);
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

        /* Page Header */
        .page-header {
            text-align: center;
            padding: 60px 0 40px;
        }

        .page-header h1 {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .electric {
            color: #00d4ff;
        }

        /* Stats Dashboard */
        .stats-dashboard {
            padding: 40px 0;
        }

        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 40px;
            margin-bottom: 60px;
        }

        .chart-card {
            background: rgba(15, 42, 63, 0.6);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s;
        }

        .chart-card:hover {
            transform: translateY(-5px);
            border-color: #00d4ff;
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.2);
        }

        .chart-card h3 {
            color: #00d4ff;
            margin-bottom: 20px;
            text-align: center;
            font-size: 1.4rem;
        }

        .chart-wrapper {
            position: relative;
            height: 350px;
        }

        canvas {
            max-height: 300px;
            width: 100% !important;
        }

        /* Key Stats Cards */
        .key-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .stat-item {
            background: linear-gradient(135deg, #0f2a3f, #0a1928);
            padding: 40px 20px;
            text-align: center;
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.3);
            transition: all 0.3s;
        }

        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 212, 255, 0.2);
            border-color: #00d4ff;
        }

        .stat-value {
            font-size: 3.5rem;
            font-weight: 800;
            color: #00d4ff;
            margin-bottom: 15px;
        }

        .stat-desc {
            color: #e2e8f0;
            font-size: 1rem;
        }

        /* Data Insights Section */
        .insights-section {
            margin: 60px 0;
        }

        .insights-title {
            text-align: center;
            margin-bottom: 40px;
        }

        .insights-title h2 {
            font-size: 2rem;
            color: #00d4ff;
        }

        .insights-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .insight-card {
            background: rgba(15, 42, 63, 0.4);
            padding: 25px;
            border-radius: 15px;
            border-left: 4px solid #00d4ff;
            transition: all 0.3s;
        }

        .insight-card:hover {
            transform: translateX(5px);
            background: rgba(15, 42, 63, 0.6);
        }

        .insight-card h4 {
            color: #00d4ff;
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        /* Footer */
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

        /* Rain Canvas */
        #rainCanvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9999;
        }

        /* Responsive */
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
            .chart-grid {
                grid-template-columns: 1fr;
            }
            .page-header h1 {
                font-size: 2rem;
            }
            .stat-value {
                font-size: 2.5rem;
            }
        }
    </style>
</head>
<body>

    <!-- ============================================ -->
    <!-- LOGIN STATUS - SESSION BASED -->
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

    <!-- Navigation - FIXED: Only shows Login OR Logout, includes Report link -->
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <div class="logo-icon">🌊</div>
                <span>BLUE WARDENS</span>
            </div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li><a href="problem.php">Problem</a></li>
                <li><a href="statistics.php" class="active">Statistics</a></li>
                <li><a href="world-map.php">World Map</a></li>
                <li><a href="solutions.php">Solutions</a></li>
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
            <h1>Facts & <span class="electric">Figures</span></h1>
            <p>Data that demands immediate action</p>
        </div>
    </section>

    <!-- Statistics Dashboard -->
    <section class="stats-dashboard">
        <div class="container">
            <!-- Chart Grid with Animated Bar Graphs -->
            <div class="chart-grid">
                <!-- Chart 1: Illegal Catch by Region -->
                <div class="chart-card">
                    <h3>📊 Illegal Catch by Region</h3>
                    <div class="chart-wrapper">
                        <canvas id="regionChart" width="500" height="300"></canvas>
                    </div>
                    <p style="text-align: center; margin-top: 15px; font-size: 0.8rem; color: #94a3b8;">
                        Percentage of total catch that is illegal
                    </p>
                </div>

                <!-- Chart 2: Economic Losses Over Time -->
                <div class="chart-card">
                    <h3>💰 Economic Losses (USD Billions)</h3>
                    <div class="chart-wrapper">
                        <canvas id="lossesChart" width="500" height="300"></canvas>
                    </div>
                    <p style="text-align: center; margin-top: 15px; font-size: 0.8rem; color: #94a3b8;">
                        Annual losses from 2015 to 2024
                    </p>
                </div>
            </div>

            <!-- Second Row of Charts -->
            <div class="chart-grid">
                <!-- Chart 3: Most Affected Species -->
                <div class="chart-card">
                    <h3>🐟 Most Affected Fish Species</h3>
                    <div class="chart-wrapper">
                        <canvas id="speciesChart" width="500" height="300"></canvas>
                    </div>
                    <p style="text-align: center; margin-top: 15px; font-size: 0.8rem; color: #94a3b8;">
                        Percentage of illegal catch by species
                    </p>
                </div>

                <!-- Chart 4: Vessel Types Engaged in IUU -->
                <div class="chart-card">
                    <h3>🚢 Vessel Types in Illegal Fishing</h3>
                    <div class="chart-wrapper">
                        <canvas id="vesselChart" width="500" height="300"></canvas>
                    </div>
                    <p style="text-align: center; margin-top: 15px; font-size: 0.8rem; color: #94a3b8;">
                        Percentage breakdown by fishing vessel type
                    </p>
                </div>
            </div>

            <!-- Key Stats Cards -->
            <div class="key-stats">
                <?php foreach ($statsCards as $index => $stat): ?>
                <div class="stat-item">
                    <div class="stat-value"><?php echo htmlspecialchars($stat['stat_value']); ?></div>
                    <div class="stat-desc"><?php echo htmlspecialchars($stat['stat_title']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Data Insights -->
            <div class="insights-section">
                <div class="insights-title">
                    <h2>📈 Key Insights & Findings</h2>
                </div>
                <div class="insights-grid">
                    <div class="insight-card">
                        <h4>📊 30% Increase Since 2010</h4>
                        <p>Illegal fishing has grown by 30% over the past decade despite international efforts to combat it.</p>
                    </div>
                    <div class="insight-card">
                        <h4>🌊 85% Bluefin Tuna Decline</h4>
                        <p>Pacific Bluefin tuna populations have declined by 85% due to decades of illegal overfishing.</p>
                    </div>
                    <div class="insight-card">
                        <h4>⚓ Only 3% Ocean Monitored</h4>
                        <p>Vast areas of our oceans remain completely unmonitored, creating safe havens for illegal operations.</p>
                    </div>
                    <div class="insight-card">
                        <h4>🚩 Flags of Convenience</h4>
                        <p>Over 40% of IUU vessels fly flags from countries with poor maritime oversight and regulations.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | United Against Illegal Fishing | Data Sources: FAO, Global Fishing Watch, UNODC</p>
        </div>
    </footer>

    <!-- Rain Effect Canvas -->
    <canvas id="rainCanvas"></canvas>

    <script>
        // ============================================
        // SIMPLE RAIN EFFECT (WORKS ALWAYS)
        // ============================================
        (function() {
            const rainCanvas = document.getElementById('rainCanvas');
            if (!rainCanvas) {
                console.log('Rain canvas not found');
                return;
            }
            
            console.log('🌧️ Starting rain effect...');
            
            function resizeCanvas() {
                rainCanvas.width = window.innerWidth;
                rainCanvas.height = window.innerHeight;
            }
            
            resizeCanvas();
            
            const ctx = rainCanvas.getContext('2d');
            
            let raindrops = [];
            const RAIN_COUNT = 180;
            const WIND = 1.5;
            
            class Raindrop {
                constructor() {
                    this.reset();
                }
                
                reset() {
                    this.x = Math.random() * rainCanvas.width;
                    this.y = Math.random() * rainCanvas.height;
                    this.length = Math.random() * 18 + 12;
                    this.speed = Math.random() * 9 + 6;
                    this.opacity = Math.random() * 0.5 + 0.2;
                    this.windOffset = (Math.random() - 0.5) * WIND;
                    this.thickness = Math.random() * 1.2 + 0.8;
                }
                
                draw() {
                    ctx.beginPath();
                    ctx.moveTo(this.x, this.y);
                    ctx.lineTo(this.x + this.windOffset, this.y + this.length);
                    ctx.strokeStyle = `rgba(0, 212, 255, ${this.opacity})`;
                    ctx.lineWidth = this.thickness;
                    ctx.stroke();
                }
                
                update() {
                    this.y += this.speed;
                    this.x += this.windOffset;
                    
                    if (this.y > rainCanvas.height) {
                        this.reset();
                        this.y = -this.length;
                    }
                    if (this.x > rainCanvas.width) {
                        this.reset();
                        this.x = 0;
                    }
                    if (this.x < 0) {
                        this.reset();
                        this.x = rainCanvas.width;
                    }
                }
            }
            
            // Initialize raindrops
            for (let i = 0; i < RAIN_COUNT; i++) {
                raindrops.push(new Raindrop());
            }
            
            // Animation loop
            function animateRain() {
                ctx.clearRect(0, 0, rainCanvas.width, rainCanvas.height);
                for (let drop of raindrops) {
                    drop.draw();
                    drop.update();
                }
                requestAnimationFrame(animateRain);
            }
            
            animateRain();
            
            // Handle window resize
            window.addEventListener('resize', () => {
                resizeCanvas();
                // Reset all raindrops positions
                for (let drop of raindrops) {
                    drop.reset();
                }
            });
            
            console.log('✅ Rain effect active - ' + RAIN_COUNT + ' raindrops falling');
        })();

        // ============================================
        // ANIMATED BAR GRAPHS WITH GROWING EFFECT
        // ============================================

        // Helper function to animate bar charts
        function createAnimatedBarChart(canvasId, labels, data, labelText, backgroundColor) {
            const ctx = document.getElementById(canvasId)?.getContext('2d');
            if (!ctx) return null;
            
            let animatedData = new Array(data.length).fill(0);
            
            const chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: labelText,
                        data: animatedData,
                        backgroundColor: backgroundColor,
                        borderColor: backgroundColor.replace('0.8', '1'),
                        borderWidth: 1,
                        borderRadius: 8,
                        animation: { duration: 0 }
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { labels: { color: '#e2e8f0', font: { size: 12 } } },
                        tooltip: { 
                            backgroundColor: '#0a1928', 
                            titleColor: '#00d4ff', 
                            bodyColor: '#e2e8f0',
                            callbacks: { label: (context) => `${context.raw}%` }
                        }
                    },
                    scales: {
                        y: { 
                            grid: { color: 'rgba(148, 163, 184, 0.1)' }, 
                            ticks: { color: '#94a3b8', callback: (value) => value + '%' },
                            max: Math.max(...data) + 10
                        },
                        x: { ticks: { color: '#94a3b8' } }
                    }
                }
            });
            
            let currentStep = 0;
            const steps = 60;
            const stepValues = data.map(value => value / steps);
            
            function animateBars() {
                currentStep++;
                if (currentStep <= steps) {
                    const newData = data.map((target, index) => 
                        Math.min(target, stepValues[index] * currentStep)
                    );
                    chart.data.datasets[0].data = newData;
                    chart.update();
                    requestAnimationFrame(animateBars);
                } else {
                    chart.data.datasets[0].data = [...data];
                    chart.update();
                }
            }
            
            setTimeout(animateBars, 100);
            return chart;
        }

        // Create Region Chart
        createAnimatedBarChart(
            'regionChart',
            ['Asia-Pacific', 'Africa', 'South America', 'Europe', 'North America'],
            [35, 40, 22, 15, 8],
            'Illegal Catch (% of total)',
            'rgba(0, 212, 255, 0.8)'
        );

        // Create Losses Chart
        const lossesCtx = document.getElementById('lossesChart')?.getContext('2d');
        if (lossesCtx) {
            let lossesData = [15, 15.8, 16.5, 17.2, 18, 19.5, 21, 22.2, 23, 24.1];
            let animatedLosses = new Array(lossesData.length).fill(0);
            
            const lossesChart = new Chart(lossesCtx, {
                type: 'bar',
                data: {
                    labels: ['2015', '2016', '2017', '2018', '2019', '2020', '2021', '2022', '2023', '2024'],
                    datasets: [{
                        label: 'Losses (USD Billion)',
                        data: animatedLosses,
                        backgroundColor: 'rgba(0, 212, 255, 0.7)',
                        borderColor: '#00d4ff',
                        borderWidth: 2,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { labels: { color: '#e2e8f0' } },
                        tooltip: { 
                            backgroundColor: '#0a1928', 
                            titleColor: '#00d4ff', 
                            bodyColor: '#e2e8f0',
                            callbacks: { label: (context) => `$${context.raw} Billion` }
                        }
                    },
                    scales: {
                        y: { 
                            grid: { color: 'rgba(148, 163, 184, 0.1)' }, 
                            ticks: { color: '#94a3b8', callback: (value) => '$' + value + 'B' }
                        },
                        x: { ticks: { color: '#94a3b8' } }
                    }
                }
            });
            
            let lossStep = 0;
            const lossSteps = 60;
            const lossStepValues = lossesData.map(value => value / lossSteps);
            
            function animateLosses() {
                lossStep++;
                if (lossStep <= lossSteps) {
                    const newData = lossesData.map((target, index) => 
                        Math.min(target, lossStepValues[index] * lossStep)
                    );
                    lossesChart.data.datasets[0].data = newData;
                    lossesChart.update();
                    requestAnimationFrame(animateLosses);
                }
            }
            setTimeout(animateLosses, 100);
        }

        // Create Species Chart
        createAnimatedBarChart(
            'speciesChart',
            ['Tuna', 'Toothfish', 'Cod', 'Shrimp', 'Swordfish', 'Salmon', 'Lobster'],
            [35, 42, 28, 18, 25, 15, 22],
            'Illegal Catch (%)',
            'rgba(0, 212, 255, 0.8)'
        );

        // Create Vessel Chart
        createAnimatedBarChart(
            'vesselChart',
            ['Longliners', 'Trawlers', 'Gillnetters', 'Purse Seiners', 'Other'],
            [38, 28, 18, 12, 4],
            'Vessels Engaged in IUU (%)',
            'rgba(0, 212, 255, 0.8)'
        );

        // ============================================
        // HAMBURGER MENU TOGGLE - FIXED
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
        
        console.log('📊 Statistics Page Loaded - Animated Bar Graphs Active');
    </script>
</body>
</html>