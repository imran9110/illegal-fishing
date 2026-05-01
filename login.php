<?php
session_start();
require_once 'config/database.php';

$error = '';
$userType = 'user'; // Default to user

// Get PDO connection
$conn = Database::getConnection();

// Redirect if already logged in
if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $userType = $_POST['user_type'] ?? 'user';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter username/email and password.';
    } else {
        try {
            // Check in database
            $stmt = $conn->prepare("SELECT id, name, email, username, password, role FROM users WHERE (email = ? OR username = ?)");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Check if trying to login as admin but user is not admin
                    if ($userType === 'admin' && $user['role'] !== 'admin') {
                        $error = 'This account does not have admin privileges. Please login as User.';
                    } 
                    // Check if trying to login as user but user is admin
                    else if ($userType === 'user' && $user['role'] === 'admin') {
                        $error = 'Admin account detected. Please login as Admin.';
                    }
                    else {
                        // Set session variables
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_username'] = $user['username'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['is_logged_in'] = true;
                        
                        // Redirect based on role
                        if ($user['role'] === 'admin') {
                            header('Location: admin_dashboard.php');
                        } else {
                            header('Location: index.php');
                        }
                        exit();
                    }
                } else {
                    $error = 'Invalid password. Please try again.';
                }
            } else {
                $error = 'User not found. Please check your username/email.';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 20% 50%, #0a1928, #050d18);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Animated Background */
        .animated-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(125deg, rgba(0,212,255,0.08) 0%, rgba(0,136,170,0.05) 25%, rgba(107,203,119,0.03) 50%, rgba(255,107,107,0.02) 75%, rgba(212,175,55,0.04) 100%);
            animation: gradientShift 15s ease infinite;
            z-index: 0;
        }

        @keyframes gradientShift {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        /* Floating Orbs */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.3;
            z-index: 0;
            animation: floatOrb 20s infinite ease-in-out;
        }

        .orb-1 { width: 300px; height: 300px; background: #00d4ff; top: -100px; right: -100px; }
        .orb-2 { width: 250px; height: 250px; background: #6bcb77; bottom: -80px; left: -80px; }
        .orb-3 { width: 200px; height: 200px; background: #ffd93d; bottom: 20%; right: 10%; }

        @keyframes floatOrb {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 30px) scale(0.9); }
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

        /* Login Container */
        .login-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 480px;
            padding: 20px;
            margin: 20px;
        }

        /* Logo */
        .logo {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 20px;
            box-shadow: 0 0 30px rgba(0,212,255,0.5);
            animation: pulse 3s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 30px rgba(0,212,255,0.4); }
            50% { box-shadow: 0 0 70px rgba(0,212,255,0.8); }
        }

        .logo h1 {
            font-size: 2rem;
            background: linear-gradient(135deg, #ffffff, #00d4ff, #6bcb77);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .logo p {
            color: #94a3b8;
            margin-top: 10px;
        }

        /* Card */
        .card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
        }

        .card h2 {
            color: #00d4ff;
            text-align: center;
            margin-bottom: 25px;
        }

        /* User Type Selector */
        .user-type-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            background: rgba(10, 25, 40, 0.5);
            border-radius: 50px;
            padding: 5px;
        }

        .type-btn {
            flex: 1;
            padding: 12px;
            text-align: center;
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            color: #94a3b8;
            background: transparent;
            border: none;
        }

        .type-btn.active {
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            color: #0a1928;
            box-shadow: 0 0 15px rgba(0,212,255,0.3);
        }

        .type-btn.admin.active {
            background: linear-gradient(135deg, #ff6b6b, #ff4444);
            color: white;
        }

        .type-btn:hover {
            transform: translateY(-2px);
        }

        /* Input Groups */
        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #cbd5e1;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .input-group input {
            width: 100%;
            padding: 15px;
            background: rgba(10,25,40,0.8);
            border: 1px solid rgba(0,212,255,0.3);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .input-group input:focus {
            outline: none;
            border-color: #00d4ff;
            box-shadow: 0 0 15px rgba(0,212,255,0.3);
        }

        /* Login Button */
        .login-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border: none;
            border-radius: 40px;
            color: #0a1928;
            font-size: 1.1rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0,212,255,0.4);
        }

        /* Register Link */
        .register-link {
            text-align: center;
            margin-top: 25px;
            color: #94a3b8;
        }

        .register-link a {
            color: #00d4ff;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        /* Error Message */
        .error-msg {
            background: rgba(255,107,107,0.2);
            border: 1px solid #ff6b6b;
            border-radius: 12px;
            padding: 12px;
            text-align: center;
            color: #ff6b6b;
            margin-bottom: 20px;
        }

        /* Footer */
        footer {
            text-align: center;
            margin-top: 30px;
            color: #94a3b8;
            font-size: 0.75rem;
        }

        @media (max-width: 560px) {
            .card {
                padding: 25px;
            }
            .type-btn {
                padding: 10px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="animated-bg"></div>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
<div class="orb orb-3"></div>
    <canvas id="rainCanvas"></canvas>

    <div class="login-container">
        <div class="logo">
            <div class="logo-icon">🌊</div>
            <h1>BLUE WARDENS</h1>
            <p>Ocean Conservation Initiative</p>
        </div>

        <div class="card">
            <h2>🔐 Login to Your Account</h2>
            
            <?php if ($error): ?>
                <div class="error-msg">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <!-- User Type Selector -->
                <div class="user-type-selector">
                    <button type="button" class="type-btn active" data-type="user" id="userTypeBtn">
                        👤 USER LOGIN
                    </button>
                    <button type="button" class="type-btn" data-type="admin" id="adminTypeBtn">
                        👑 ADMIN LOGIN
                    </button>
                </div>

                <input type="hidden" name="user_type" id="userType" value="user">
                
                <div class="input-group">
                    <label id="usernameLabel">👤 Username or Email</label>
                    <input type="text" name="username" placeholder="Enter your username or email" required>
                </div>
                <div class="input-group">
                    <label>🔐 Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" name="login" class="login-btn" id="loginBtn">🚀 LOGIN AS USER</button>
            </form>

            <div class="register-link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>

        <footer>
            <p>🌊 Protected Ocean Areas | 💙 Secure Login | ✨ Blue Wardens</p>
        </footer>
    </div>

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
            const RAIN_COUNT = 180;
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
        })();

        // ============================================
        // USER TYPE SELECTOR
        // ============================================
        const userTypeBtn = document.getElementById('userTypeBtn');
        const adminTypeBtn = document.getElementById('adminTypeBtn');
        const userTypeInput = document.getElementById('userType');
        const loginBtn = document.getElementById('loginBtn');
        const usernameLabel = document.getElementById('usernameLabel');

        userTypeBtn.addEventListener('click', () => {
            userTypeBtn.classList.add('active');
            adminTypeBtn.classList.remove('active');
            userTypeInput.value = 'user';
            loginBtn.innerHTML = '🚀 LOGIN AS USER';
            usernameLabel.innerHTML = '👤 Username or Email';
            loginBtn.style.background = 'linear-gradient(135deg, #00d4ff, #0088aa)';
        });

        adminTypeBtn.addEventListener('click', () => {
            adminTypeBtn.classList.add('active');
            userTypeBtn.classList.remove('active');
            userTypeInput.value = 'admin';
            loginBtn.innerHTML = '👑 LOGIN AS ADMIN';
            usernameLabel.innerHTML = '👑 Admin Username or Email';
            loginBtn.style.background = 'linear-gradient(135deg, #ff6b6b, #ff4444)';
        });
    </script>
</body>
</html>