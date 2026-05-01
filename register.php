<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

// Get PDO connection
$conn = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $username = trim($_POST['username']);
    $location = trim($_POST['location']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($username) || empty($location) || empty($password)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        try {
            // Check if user already exists
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $checkStmt->execute([$email, $username]);
            
            if ($checkStmt->fetch()) {
                $error = 'Email or username already exists.';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $full_name = $first_name . ' ' . $last_name;
                
                // Insert new user
                $insertStmt = $conn->prepare("INSERT INTO users (name, email, username, password, role, status) VALUES (?, ?, ?, ?, 'user', 'active')");
                $insertStmt->execute([$full_name, $email, $username, $hashed_password]);
                
                $user_id = $conn->lastInsertId();
                
                // Auto login after registration
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_username'] = $username;
                $_SESSION['user_role'] = 'user';
                $_SESSION['is_logged_in'] = true;
                
                $success = 'Account created successfully! Redirecting...';
                
                // Redirect to homepage
                echo '<meta http-equiv="refresh" content="2;url=index.php">';
            }
        } catch (PDOException $e) {
            $error = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 20% 50%, #0a1928, #050d18);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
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
        @keyframes gradientShift { 0%, 100% { opacity: 0.5; } 50% { opacity: 1; } }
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
        .register-container { position: relative; z-index: 10; width: 100%; max-width: 500px; padding: 20px; margin: 50px auto; }
        .logo { text-align: center; margin-bottom: 30px; }
        .logo-icon {
            width: 70px; height: 70px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 15px;
            box-shadow: 0 0 30px rgba(0,212,255,0.5);
        }
        .logo h1 { font-size: 1.8rem; background: linear-gradient(135deg, #ffffff, #00d4ff, #6bcb77); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 35px;
            border: 1px solid rgba(0,212,255,0.3);
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
        }
        .card h2 { color: #00d4ff; text-align: center; margin-bottom: 25px; font-size: 1.5rem; }
        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; margin-bottom: 6px; color: #cbd5e1; font-weight: 600; font-size: 0.8rem; }
        .input-group input {
            width: 100%; padding: 12px;
            background: rgba(10,25,40,0.8);
            border: 1px solid rgba(0,212,255,0.3);
            border-radius: 12px;
            color: white;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        .input-group input:focus { outline: none; border-color: #00d4ff; box-shadow: 0 0 15px rgba(0,212,255,0.3); }
        .name-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .register-btn {
            width: 100%; padding: 14px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border: none;
            border-radius: 40px;
            color: #0a1928;
            font-size: 1rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        .register-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(0,212,255,0.4); }
        .login-link { text-align: center; margin-top: 20px; color: #94a3b8; font-size: 0.9rem; }
        .login-link a { color: #00d4ff; text-decoration: none; }
        .error-msg, .success-msg {
            border-radius: 12px;
            padding: 10px;
            text-align: center;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }
        .error-msg { background: rgba(255,107,107,0.2); border: 1px solid #ff6b6b; color: #ff6b6b; }
        .success-msg { background: rgba(107,203,119,0.2); border: 1px solid #6bcb77; color: #6bcb77; }
        .rain-canvas { position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 9999; }
        @media (max-width: 560px) {
            .card { padding: 25px; }
            .name-row { grid-template-columns: 1fr; gap: 10px; }
        }
    </style>
</head>
<body>
    <div class="animated-bg"></div>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <canvas class="rain-canvas" id="rainCanvas"></canvas>

    <div class="register-container">
        <div class="logo">
            <div class="logo-icon">🌊</div>
            <h1>BLUE WARDENS</h1>
        </div>

        <div class="card">
            <h2>📝 Create New Account</h2>
            
            <?php if ($error): ?>
                <div class="error-msg">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-msg">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="name-row">
                    <div class="input-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" required>
                    </div>
                    <div class="input-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" required>
                    </div>
                </div>
                <div class="input-group">
                    <label>📧 Email Address *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="input-group">
                    <label>📱 Phone Number *</label>
                    <input type="tel" name="phone" placeholder="+1 234 567 8900" required>
                </div>
                <div class="input-group">
                    <label>👤 Username *</label>
                    <input type="text" name="username" required>
                </div>
                <div class="input-group">
                    <label>📍 Location *</label>
                    <input type="text" name="location" placeholder="Your country" required>
                </div>
                <div class="input-group">
                    <label>🔐 Password *</label>
                    <input type="password" name="password" required>
                </div>
                <div class="input-group">
                    <label>🔒 Confirm Password *</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="register" class="register-btn">✨ CREATE ACCOUNT</button>
            </form>

            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>

    <script>
        // Rain Effect
        const canvas = document.getElementById('rainCanvas');
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
        const ctx = canvas.getContext('2d');
        let drops = [];
        for(let i = 0; i < 150; i++) {
            drops.push({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                len: Math.random() * 15 + 10,
                speed: Math.random() * 8 + 5
            });
        }
        function drawRain() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.beginPath();
            for(let d of drops) {
                ctx.moveTo(d.x, d.y);
                ctx.lineTo(d.x, d.y + d.len);
                d.y += d.speed;
                if(d.y > canvas.height) {
                    d.y = -d.len;
                    d.x = Math.random() * canvas.width;
                }
            }
            ctx.strokeStyle = 'rgba(0, 212, 255, 0.3)';
            ctx.lineWidth = 1;
            ctx.stroke();
            requestAnimationFrame(drawRain);
        }
        drawRain();
        window.addEventListener('resize', () => {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        });
    </script>
</body>
</html>