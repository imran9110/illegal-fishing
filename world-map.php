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

// Fetch hotspots from database for the cards
$hotspots = [];
$hotspotStmt = $conn->query("SELECT id, name, severity, iuu_rate, annual_loss, vessel_count, description FROM hotspots WHERE is_active = 1 ORDER BY iuu_rate DESC");
$hotspots = $hotspotStmt->fetchAll();

// If no hotspots in database, use default values
if (empty($hotspots)) {
    $hotspots = [
        ['id' => 1, 'name' => 'West Africa', 'severity' => 'critical', 'iuu_rate' => 40, 'annual_loss' => 2300000000, 'vessel_count' => 500, 'description' => 'One of the world\'s most dangerous regions for illegal fishing. Foreign trawlers exploit weak enforcement.'],
        ['id' => 2, 'name' => 'Southeast Asia', 'severity' => 'critical', 'iuu_rate' => 48, 'annual_loss' => 3100000000, 'vessel_count' => 800, 'description' => 'World\'s largest illegal fishing hub. Transshipment at sea, forced labor, and counterfeit documentation.'],
        ['id' => 3, 'name' => 'South Pacific', 'severity' => 'high', 'iuu_rate' => 28, 'annual_loss' => 1800000000, 'vessel_count' => 300, 'description' => 'Vast ocean areas with limited surveillance. Tuna poaching threatens island nations.'],
        ['id' => 4, 'name' => 'Indian Ocean', 'severity' => 'high', 'iuu_rate' => 25, 'annual_loss' => 2500000000, 'vessel_count' => 400, 'description' => 'High-seas pockets with minimal oversight. Illegal longlining targets tuna and sharks.'],
        ['id' => 5, 'name' => 'South America', 'severity' => 'medium', 'iuu_rate' => 22, 'annual_loss' => 3800000000, 'vessel_count' => 200, 'description' => 'Ecuadorian and Peruvian waters targeted. Foreign vessels catch mahi-mahi and tuna.'],
        ['id' => 6, 'name' => 'Caribbean Sea', 'severity' => 'medium', 'iuu_rate' => 18, 'annual_loss' => 900000000, 'vessel_count' => 150, 'description' => 'Small island nations struggle to patrol EEZs. Illegal lobster and conch fishing.']
    ];
}

// Format currency
function formatCurrency($amount) {
    if ($amount >= 1000000000) {
        return '$' . ($amount / 1000000000) . 'B';
    } elseif ($amount >= 1000000) {
        return '$' . ($amount / 1000000) . 'M';
    }
    return '$' . $amount;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | 3D Interactive Globe - Illegal Fishing Hotspots</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <script type="importmap">
        {
            "imports": {
                "three": "https://unpkg.com/three@0.128.0/build/three.module.js"
            }
        }
    </script>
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
            min-height: 100vh;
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
            padding: 40px 0 20px;
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .page-header p {
            color: #94a3b8;
            font-size: 1.1rem;
        }

        .electric {
            color: #00d4ff;
        }

        /* Globe Container */
        .globe-container-wrapper {
            position: relative;
            margin: 20px auto;
            transition: all 0.5s ease;
        }

        .globe-container {
            position: relative;
            width: 100%;
            height: 500px;
            background: linear-gradient(135deg, #05141f, #0a1a2f);
            border-radius: 25px;
            overflow: hidden;
            border: 1px solid rgba(0, 212, 255, 0.3);
            transition: all 0.5s ease;
        }

        .globe-container.minimized {
            height: 80px;
        }

        .globe-container.minimized canvas {
            display: none;
        }

        /* Globe Controls */
        .globe-controls {
            position: absolute;
            bottom: 15px;
            right: 15px;
            z-index: 20;
            display: flex;
            gap: 10px;
        }

        .globe-btn {
            background: rgba(0, 212, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(0, 212, 255, 0.5);
            color: #00d4ff;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .globe-btn:hover {
            background: rgba(0, 212, 255, 0.4);
            transform: scale(1.1);
        }

        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
            margin: 40px 0;
        }

        .stat-card {
            background: linear-gradient(135deg, #0f2a3f, #0a1928);
            padding: 25px;
            text-align: center;
            border-radius: 20px;
            border: 1px solid rgba(0, 212, 255, 0.3);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #00d4ff;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: #00d4ff;
        }

        .stat-label {
            color: #94a3b8;
            margin-top: 10px;
            font-size: 0.85rem;
        }

        /* Hotspots Grid */
        .hotspots-title {
            font-size: 1.8rem;
            margin: 40px 0 20px;
            color: #00d4ff;
        }

        .hotspots-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .hotspot-card {
            background: rgba(15, 42, 63, 0.6);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .hotspot-card.critical { border-left: 5px solid #ff0000; }
        .hotspot-card.high { border-left: 5px solid #ff6b00; }
        .hotspot-card.medium { border-left: 5px solid #ffcc00; }

        .hotspot-card:hover {
            transform: translateY(-5px);
            background: rgba(15, 42, 63, 0.8);
        }

        .hotspot-rank {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 2rem;
            font-weight: 800;
            opacity: 0.3;
        }

        .hotspot-name {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #00d4ff;
        }

        .hotspot-percent {
            font-size: 1.5rem;
            font-weight: 800;
            margin: 10px 0;
        }

        .hotspot-percent.critical { color: #ff4444; }
        .hotspot-percent.high { color: #ff8c42; }
        .hotspot-percent.medium { color: #ffd93d; }

        .hotspot-details {
            display: flex;
            gap: 15px;
            margin: 15px 0;
            flex-wrap: wrap;
        }

        .hotspot-detail {
            background: rgba(0, 212, 255, 0.1);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .risk-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 10px;
        }

        .risk-critical { background: #ff0000; color: white; }
        .risk-high { background: #ff6b00; color: white; }
        .risk-medium { background: #ffcc00; color: #0a1928; }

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
            .page-header h1 {
                font-size: 1.5rem;
            }
            .hotspots-grid {
                grid-template-columns: 1fr;
            }
            .globe-container {
                height: 350px;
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
                <li><a href="statistics.php">Statistics</a></li>
                <li><a href="world-map.php" class="active">World Map</a></li>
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
            <h1>3D Interactive <span class="electric">World Globe</span></h1>
            <p>Rotate, zoom, and explore illegal fishing hotspots around the world</p>
        </div>
    </section>

    <div class="container">
        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($hotspots); ?></div>
                <div class="stat-label">Major Hotspot Regions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">40%+</div>
                <div class="stat-label">IUU Rate in Critical Areas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">$10B+</div>
                <div class="stat-label">Lost Annually in Hotspots</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">2000+</div>
                <div class="stat-label">Active Pirate Vessels</div>
            </div>
        </div>

        <!-- 3D Globe Container with Minimize/Maximize -->
        <div class="globe-container-wrapper">
            <div class="globe-container" id="globeContainer">
                <div class="globe-controls">
                    <button class="globe-btn" id="minimizeBtn" title="Minimize">−</button>
                    <button class="globe-btn" id="maximizeBtn" title="Maximize">□</button>
                    <button class="globe-btn" id="resetViewBtn" title="Reset View">⟳</button>
                </div>
            </div>
        </div>

        <!-- Hotspots Information - Dynamic from Database -->
        <h2 class="hotspots-title">🔥 Top Illegal Fishing Hotspots</h2>
        <div class="hotspots-grid">
            <?php foreach ($hotspots as $index => $hotspot): ?>
            <div class="hotspot-card <?php echo $hotspot['severity']; ?>">
                <div class="hotspot-rank">#<?php echo $index + 1; ?></div>
                <div class="hotspot-name">🌍 <?php echo htmlspecialchars($hotspot['name']); ?></div>
                <div class="hotspot-percent <?php echo $hotspot['severity']; ?>"><?php echo $hotspot['iuu_rate']; ?>% IUU Rate</div>
                <div class="hotspot-details">
                    <span class="hotspot-detail"><?php echo formatCurrency($hotspot['annual_loss']); ?> Lost/Year</span>
                    <span class="hotspot-detail"><?php echo number_format($hotspot['vessel_count']); ?>+ Vessels</span>
                </div>
                <div class="hotspot-desc">
                    <?php echo htmlspecialchars($hotspot['description']); ?>
                </div>
                <span class="risk-badge risk-<?php echo $hotspot['severity']; ?>">
                    <?php echo strtoupper($hotspot['severity']); ?> RISK
                </span>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Call to Action -->
        <div style="background: linear-gradient(135deg, rgba(0,212,255,0.1), rgba(0,136,170,0.1)); padding: 35px; border-radius: 20px; margin: 40px 0; text-align: center; border: 1px solid #00d4ff;">
            <h3 style="color: #00d4ff; margin-bottom: 15px;">🚨 Help Monitor These Hotspots</h3>
            <p>Report suspicious vessel activity or support our monitoring programs to protect vulnerable waters.</p>
            <div style="margin-top: 25px;">
                <a href="report.php" style="display: inline-block; padding: 12px 35px; background: linear-gradient(135deg, #ff6b6b, #ff4444); color: white; text-decoration: none; border-radius: 30px; font-weight: 600;">Report Suspicious Activity →</a>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | United Against Illegal Fishing | Interactive 3D Globe</p>
        </div>
    </footer>

    <!-- Rain Effect Canvas -->
    <canvas id="rainCanvas"></canvas>

    <!-- 3D Globe Script -->
    <script type="module">
        import * as THREE from 'three';
        import { OrbitControls } from 'https://unpkg.com/three@0.128.0/examples/jsm/controls/OrbitControls.js';

        const container = document.getElementById('globeContainer');
        const scene = new THREE.Scene();
        scene.background = new THREE.Color(0x05141f);
        
        const camera = new THREE.PerspectiveCamera(45, container.clientWidth / container.clientHeight, 0.1, 1000);
        camera.position.set(0, 0, 3.5);
        
        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(container.clientWidth, container.clientHeight);
        renderer.setPixelRatio(window.devicePixelRatio);
        container.appendChild(renderer.domElement);
        
        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;
        controls.dampingFactor = 0.05;
        controls.autoRotate = true;
        controls.autoRotateSpeed = 1.5;
        controls.enableZoom = true;
        controls.enablePan = false;
        controls.zoomSpeed = 1.2;
        controls.rotateSpeed = 1.0;
        
        const geometry = new THREE.SphereGeometry(1.2, 64, 64);
        const textureLoader = new THREE.TextureLoader();
        const earthMap = textureLoader.load('https://threejs.org/examples/textures/planets/earth_atmos_2048.jpg');
        const earthSpecularMap = textureLoader.load('https://threejs.org/examples/textures/planets/earth_specular_2048.jpg');
        const earthNormalMap = textureLoader.load('https://threejs.org/examples/textures/planets/earth_normal_2048.jpg');
        const cloudMap = textureLoader.load('https://threejs.org/examples/textures/planets/earth_clouds_1024.png');
        
        const material = new THREE.MeshPhongMaterial({
            map: earthMap,
            specularMap: earthSpecularMap,
            specular: new THREE.Color('grey'),
            shininess: 5,
            normalMap: earthNormalMap,
            normalScale: new THREE.Vector2(0.8, 0.8)
        });
        
        const earth = new THREE.Mesh(geometry, material);
        scene.add(earth);
        
        const cloudGeometry = new THREE.SphereGeometry(1.21, 64, 64);
        const cloudMaterial = new THREE.MeshPhongMaterial({
            map: cloudMap,
            transparent: true,
            opacity: 0.15
        });
        const clouds = new THREE.Mesh(cloudGeometry, cloudMaterial);
        scene.add(clouds);
        
        const starGeometry = new THREE.BufferGeometry();
        const starCount = 2000;
        const starPositions = new Float32Array(starCount * 3);
        for (let i = 0; i < starCount; i++) {
            starPositions[i*3] = (Math.random() - 0.5) * 2000;
            starPositions[i*3+1] = (Math.random() - 0.5) * 2000;
            starPositions[i*3+2] = (Math.random() - 0.5) * 500 - 100;
        }
        starGeometry.setAttribute('position', new THREE.BufferAttribute(starPositions, 3));
        const starMaterial = new THREE.PointsMaterial({ color: 0xffffff, size: 0.5 });
        const stars = new THREE.Points(starGeometry, starMaterial);
        scene.add(stars);
        
        const ambientLight = new THREE.AmbientLight(0x404060);
        scene.add(ambientLight);
        
        const directionalLight = new THREE.DirectionalLight(0xffffff, 1.2);
        directionalLight.position.set(5, 3, 5);
        scene.add(directionalLight);
        
        const backLight = new THREE.DirectionalLight(0x88aaff, 0.5);
        backLight.position.set(-3, -1, -4);
        scene.add(backLight);
        
        const hotspotMarkers = [
            { lat: 12, lon: -15, name: "West Africa", color: 0xff0000, size: 0.05 },
            { lat: 10, lon: 110, name: "Southeast Asia", color: 0xff0000, size: 0.05 },
            { lat: -20, lon: -150, name: "South Pacific", color: 0xff6b00, size: 0.04 },
            { lat: -10, lon: 75, name: "Indian Ocean", color: 0xff6b00, size: 0.04 },
            { lat: -15, lon: -70, name: "South America", color: 0xffcc00, size: 0.03 },
            { lat: 15, lon: -70, name: "Caribbean", color: 0xffcc00, size: 0.03 }
        ];
        
        function addMarker(lat, lon, color, size) {
            const phi = (90 - lat) * Math.PI / 180;
            const theta = lon * Math.PI / 180;
            const r = 1.22;
            
            const x = r * Math.sin(phi) * Math.cos(theta);
            const y = r * Math.cos(phi);
            const z = r * Math.sin(phi) * Math.sin(theta);
            
            const markerGeometry = new THREE.SphereGeometry(size, 16, 16);
            const markerMaterial = new THREE.MeshStandardMaterial({ color: color, emissive: color, emissiveIntensity: 0.5 });
            const marker = new THREE.Mesh(markerGeometry, markerMaterial);
            marker.position.set(x, y, z);
            scene.add(marker);
            
            const glowGeometry = new THREE.SphereGeometry(size * 1.8, 16, 16);
            const glowMaterial = new THREE.MeshBasicMaterial({ color: color, transparent: true, opacity: 0.4 });
            const glow = new THREE.Mesh(glowGeometry, glowMaterial);
            marker.add(glow);
            
            function animatePulse() {
                let scale = 1;
                let growing = true;
                setInterval(() => {
                    if (growing) {
                        scale += 0.02;
                        if (scale >= 1.5) growing = false;
                    } else {
                        scale -= 0.02;
                        if (scale <= 0.8) growing = true;
                    }
                    glow.scale.set(scale, scale, scale);
                    glow.material.opacity = 0.4 - (scale - 1) * 0.5;
                }, 50);
            }
            animatePulse();
        }
        
        // Add all hotspot markers
        hotspotMarkers.forEach(marker => addMarker(marker.lat, marker.lon, marker.color, marker.size));
        
        // Animation loop
        function animate() {
            requestAnimationFrame(animate);
            controls.update();
            clouds.rotation.y += 0.0005;
            stars.rotation.y += 0.0002;
            renderer.render(scene, camera);
        }
        
        animate();
        
        // Handle window resize
        window.addEventListener('resize', () => {
            const width = container.clientWidth;
            const height = container.clientHeight;
            camera.aspect = width / height;
            camera.updateProjectionMatrix();
            renderer.setSize(width, height);
        });
        
        // Minimize/Maximize functionality
        const globeContainer = document.getElementById('globeContainer');
        const minimizeBtn = document.getElementById('minimizeBtn');
        const maximizeBtn = document.getElementById('maximizeBtn');
        const resetViewBtn = document.getElementById('resetViewBtn');
        
        let isMinimized = false;
        
        minimizeBtn.addEventListener('click', () => {
            if (!isMinimized) {
                globeContainer.classList.add('minimized');
                isMinimized = true;
            }
        });
        
        maximizeBtn.addEventListener('click', () => {
            if (isMinimized) {
                globeContainer.classList.remove('minimized');
                isMinimized = false;
                setTimeout(() => {
                    const width = container.clientWidth;
                    const height = container.clientHeight;
                    camera.aspect = width / height;
                    camera.updateProjectionMatrix();
                    renderer.setSize(width, height);
                }, 100);
            }
        });
        
        resetViewBtn.addEventListener('click', () => {
            camera.position.set(0, 0, 3.5);
            controls.target.set(0, 0, 0);
            controls.update();
        });
        
        console.log('3D Globe Loaded - Hotspots marked');
    </script>

    <!-- Rain Effect Script -->
    <script>
        // Initialize Rain Effect
        (function() {
            const rainCanvas = document.getElementById('rainCanvas');
            if (!rainCanvas) return;
            
            console.log('🌧️ Rain Effect Starting on World Map Page');
            
            rainCanvas.width = window.innerWidth;
            rainCanvas.height = window.innerHeight;
            
            const ctx = rainCanvas.getContext('2d');
            
            let raindrops = [];
            const RAIN_COUNT = 200;
            const WIND = 1.5;
            
            class Raindrop {
                constructor() {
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
                        this.y = -this.length;
                        this.x = Math.random() * rainCanvas.width;
                    }
                    if (this.x > rainCanvas.width) this.x = 0;
                    if (this.x < 0) this.x = rainCanvas.width;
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
            
            console.log('✅ Rain Effect Active - ' + RAIN_COUNT + ' raindrops falling');
        })();

        // Hamburger Menu - FIXED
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
    </script>
</body>
</html>