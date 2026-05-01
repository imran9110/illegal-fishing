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

$conn = Database::getConnection();

// Check if user is logged in
$isLoggedIn = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? 'Guest';
$userEmail = $_SESSION['user_email'] ?? '';

// If not logged in, redirect to login
if (!$isLoggedIn) {
    header('Location: login.php');
    exit();
}

// Create reports table if it doesn't exist (with correct columns)
try {
    $tableCheck = $conn->query("SHOW TABLES LIKE 'reports'");
    if ($tableCheck->rowCount() == 0) {
        $createSQL = "
        CREATE TABLE reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            report_title VARCHAR(255) NOT NULL,
            description TEXT,
            location VARCHAR(255),
            latitude DECIMAL(10, 8),
            longitude DECIMAL(11, 8),
            incident_date DATE,
            severity VARCHAR(50) DEFAULT 'medium',
            reporter_name VARCHAR(255),
            reporter_email VARCHAR(255),
            status VARCHAR(50) DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->exec($createSQL);
    }
} catch (PDOException $e) {
    // Table might already exist
}

// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    $report_title = trim($_POST['report_title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $latitude = !empty($_POST['latitude']) ? $_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? $_POST['longitude'] : null;
    $incident_date = !empty($_POST['incident_date']) ? $_POST['incident_date'] : null;
    $severity = $_POST['severity'] ?? 'medium';
    
    if (empty($report_title) || empty($description) || empty($location)) {
        $error_message = "Please fill in all required fields.";
    } else {
        try {
            $sql = "INSERT INTO reports (report_title, description, location, latitude, longitude, incident_date, severity, reporter_name, reporter_email, status) 
                    VALUES (:title, :desc, :loc, :lat, :lng, :incident_date, :sev, :name, :email, 'pending')";
            
            $stmt = $conn->prepare($sql);
            $stmt->bindValue(':title', $report_title);
            $stmt->bindValue(':desc', $description);
            $stmt->bindValue(':loc', $location);
            $stmt->bindValue(':lat', $latitude);
            $stmt->bindValue(':lng', $longitude);
            $stmt->bindValue(':incident_date', $incident_date);
            $stmt->bindValue(':sev', $severity);
            $stmt->bindValue(':name', $userName);
            $stmt->bindValue(':email', $userEmail);
            
            if ($stmt->execute()) {
                $success_message = "✅ Report submitted successfully! An admin will review it shortly.";
                // Clear form
                $_POST = array();
            } else {
                $error_message = "Failed to submit report. Please try again.";
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Illegal Fishing | Blue Wardens</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
        }
        
        .container { 
            max-width: 800px; 
            margin: 0 auto; 
            padding: 40px 20px; 
        }
        
        /* Navigation Bar - Fixed Horizontal */
        .navbar {
            background: rgba(10, 25, 40, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0,212,255,0.3);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 25px;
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
        
        .report-card {
            background: rgba(10,25,40,0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
        }
        
        .report-header { 
            text-align: center; 
            margin-bottom: 30px; 
        }
        
        .report-header h1 { 
            font-size: 2rem; 
            background: linear-gradient(135deg, #00d4ff, #ff6b6b); 
            -webkit-background-clip: text; 
            background-clip: text; 
            color: transparent; 
        }
        
        .report-header p { 
            color: #94a3b8; 
            margin-top: 10px; 
        }
        
        .form-group { 
            margin-bottom: 20px; 
        }
        
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: #00d4ff; 
            font-weight: 600; 
        }
        
        .form-group label .required { 
            color: #ff6b6b; 
        }
        
        .form-group input, 
        .form-group select, 
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            background: rgba(10,25,40,0.8);
            border: 1px solid rgba(0,212,255,0.3);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus, 
        .form-group select:focus, 
        .form-group textarea:focus {
            outline: none;
            border-color: #00d4ff;
            box-shadow: 0 0 10px rgba(0,212,255,0.3);
        }
        
        .form-row { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 20px; 
        }
        
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #ff6b6b, #ff4444);
            border: none;
            border-radius: 40px;
            color: white;
            font-size: 1.1rem;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .submit-btn:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 30px rgba(255,68,68,0.4); 
        }
        
        .success-message { 
            background: rgba(107,203,119,0.2); 
            border: 1px solid #6bcb77; 
            border-radius: 12px; 
            padding: 15px; 
            margin-bottom: 20px; 
            color: #6bcb77; 
            text-align: center; 
        }
        
        .error-message { 
            background: rgba(255,107,107,0.2); 
            border: 1px solid #ff6b6b; 
            border-radius: 12px; 
            padding: 15px; 
            margin-bottom: 20px; 
            color: #ff6b6b; 
            text-align: center; 
        }
        
        .info-box { 
            background: rgba(0,212,255,0.1); 
            border-radius: 15px; 
            padding: 15px; 
            margin-bottom: 30px; 
            text-align: center; 
            font-size: 0.9rem; 
        }
        
        footer { 
            text-align: center; 
            margin-top: 40px; 
            padding: 20px; 
            color: #94a3b8; 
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
            .report-card { 
                padding: 25px; 
            }
            .form-row { 
                grid-template-columns: 1fr; 
            }
        }
    </style>
</head>
<body>

    <!-- Navigation Bar - Fixed Horizontal -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <div class="logo-icon">🐟</div>
                <span>BLUE WARDENS</span>
            </div>
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php">Home</a></li>
                <li><a href="problem.php">Problem</a></li>
                <li><a href="statistics.php">Statistics</a></li>
                <li><a href="world-map.php">World Map</a></li>
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="report.php" class="active" style="color: #ff6b6b;">🚨 Report</a></li>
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

    <div class="container">
        <div class="report-card">
            <div class="report-header">
                <h1><i class="fas fa-flag"></i> Report Illegal Fishing</h1>
                <p>Help us protect our oceans by reporting suspicious fishing activities</p>
            </div>

            <?php if ($success_message): ?>
                <div class="success-message"><i class="fas fa-check-circle"></i> <?php echo $success_message; ?></div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="error-message"><i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?></div>
            <?php endif; ?>

            <div class="info-box">
                <i class="fas fa-info-circle"></i> Your report will be reviewed by our team. Please provide as much detail as possible.
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Report Title <span class="required">*</span></label>
                    <input type="text" name="report_title" placeholder="e.g., Illegal fishing spotted in Pacific waters" value="<?php echo htmlspecialchars($_POST['report_title'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label>Description <span class="required">*</span></label>
                    <textarea name="description" rows="5" placeholder="Describe what you saw: type of vessels, activities, approximate number of boats, etc." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label>Location <span class="required">*</span></label>
                    <input type="text" name="location" placeholder="e.g., South China Sea, near Philippines" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Latitude (optional)</label>
                        <input type="text" name="latitude" placeholder="e.g., 12.3456" value="<?php echo htmlspecialchars($_POST['latitude'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Longitude (optional)</label>
                        <input type="text" name="longitude" placeholder="e.g., 123.4567" value="<?php echo htmlspecialchars($_POST['longitude'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Date of Incident</label>
                        <input type="date" name="incident_date" value="<?php echo htmlspecialchars($_POST['incident_date'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Severity Level</label>
                        <select name="severity">
                            <option value="low" <?php echo (($_POST['severity'] ?? '') == 'low') ? 'selected' : ''; ?>>Low - Small scale illegal fishing</option>
                            <option value="medium" <?php echo (($_POST['severity'] ?? 'medium') == 'medium') ? 'selected' : ''; ?>>Medium - Multiple boats involved</option>
                            <option value="high" <?php echo (($_POST['severity'] ?? '') == 'high') ? 'selected' : ''; ?>>High - Large commercial operation</option>
                            <option value="critical" <?php echo (($_POST['severity'] ?? '') == 'critical') ? 'selected' : ''; ?>>Critical - Immediate action needed</option>
                        </select>
                    </div>
                </div>
                <button type="submit" name="submit_report" class="submit-btn">
                    <i class="fas fa-paper-plane"></i> Submit Report
                </button>
            </form>
        </div>
    </div>
    
    <footer>
        <p>&copy; 2025 Blue Wardens | Together we can stop illegal fishing</p>
    </footer>

    <!-- Hamburger Menu Script -->
    <script>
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