<?php
session_start();
require_once 'config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
$success = '';
$uploadError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $report_title = trim($_POST['report_title']);
    $report_type = $_POST['report_type'];
    $location = trim($_POST['location']);
    $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    $description = trim($_POST['description']);
    $severity = $_POST['severity'];
    $user_id = $_SESSION['user_id'];
    
    // Validation
    if (empty($report_title) || empty($location) || empty($description)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Handle image upload
        $image_path = null;
        if (isset($_FILES['report_image']) && $_FILES['report_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/reports/';
            
            // Create directory if not exists
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['report_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = time() . '_' . uniqid() . '.' . $file_extension;
                $destination = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['report_image']['tmp_name'], $destination)) {
                    $image_path = $destination;
                } else {
                    $uploadError = 'Failed to upload image.';
                }
            } else {
                $uploadError = 'Invalid file type. Allowed: JPG, PNG, GIF, WEBP';
            }
        }
        
        // Insert report into database
        $stmt = $conn->prepare("INSERT INTO reports (user_id, report_title, report_type, location, latitude, longitude, description, image_path, severity, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param("isssddsss", $user_id, $report_title, $report_type, $location, $latitude, $longitude, $description, $image_path, $severity);
        
        if ($stmt->execute()) {
            $report_id = $conn->insert_id;
            $success = 'Report submitted successfully! Report ID: #' . $report_id;
        } else {
            $error = 'Failed to submit report. Please try again.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Create Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 20% 50%, #0a1928, #050d18);
            min-height: 100vh;
        }
        .navbar {
            background: rgba(10, 25, 40, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0,212,255,0.3);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 25px; }
        .nav-container { display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo-icon {
            width: 45px; height: 45px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .logo span { font-size: 1.3rem; font-weight: 700; background: linear-gradient(135deg, #ffffff, #00d4ff); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .nav-links { display: flex; list-style: none; gap: 2rem; }
        .nav-links a { color: #e2e8f0; text-decoration: none; font-weight: 600; transition: all 0.3s; }
        .nav-links a:hover { color: #00d4ff; }
        .report-container { max-width: 800px; margin: 50px auto; padding: 20px; }
        .report-card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
        }
        .report-card h1 { font-size: 2rem; background: linear-gradient(135deg, #00d4ff, #6bcb77); -webkit-background-clip: text; background-clip: text; color: transparent; margin-bottom: 10px; }
        .report-card p { color: #94a3b8; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #cbd5e1; font-weight: 600; font-size: 0.85rem; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 12px 15px;
            background: rgba(10,25,40,0.8);
            border: 1px solid rgba(0,212,255,0.3);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: #00d4ff; box-shadow: 0 0 15px rgba(0,212,255,0.3);
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .coordinates-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .submit-btn {
            width: 100%; padding: 14px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border: none; border-radius: 40px;
            color: #0a1928; font-size: 1rem; font-weight: 800;
            cursor: pointer; transition: all 0.3s; margin-top: 10px;
        }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(0,212,255,0.4); }
        .error-msg, .success-msg { border-radius: 12px; padding: 12px; text-align: center; margin-bottom: 20px; }
        .error-msg { background: rgba(255,107,107,0.2); border: 1px solid #ff6b6b; color: #ff6b6b; }
        .success-msg { background: rgba(107,203,119,0.2); border: 1px solid #6bcb77; color: #6bcb77; }
        .image-preview { margin-top: 10px; max-width: 200px; display: none; }
        .image-preview img { width: 100%; border-radius: 12px; border: 1px solid #00d4ff; }
        footer { background: #06121e; padding: 30px 0; text-align: center; margin-top: 60px; }
        footer p { color: #94a3b8; }
        @media (max-width: 768px) {
            .form-row, .coordinates-row { grid-template-columns: 1fr; gap: 15px; }
            .report-card { padding: 25px; }
            .nav-links { display: none; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <div class="logo-icon">🌊</div>
                <span>BLUE WARDENS</span>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="problem.php">Problem</a></li>
                <li><a href="statistics.php">Statistics</a></li>
                <li><a href="world-map.php">World Map</a></li>
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="create_report.php" style="color: #00d4ff;">Report</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="report-container">
        <div class="report-card">
            <h1>📝 Report Illegal Fishing Activity</h1>
            <p>Your report helps protect our oceans. Provide as much detail as possible.</p>
            
            <?php if ($error): ?>
                <div class="error-msg">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-msg">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <?php if ($uploadError): ?>
                <div class="error-msg">⚠️ <?php echo htmlspecialchars($uploadError); ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label>📌 Report Title *</label>
                    <input type="text" name="report_title" placeholder="e.g., Suspicious Trawler near Coast" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>🎣 Report Type *</label>
                        <select name="report_type" required>
                            <option value="illegal_fishing">Illegal Fishing</option>
                            <option value="suspicious_vessel">Suspicious Vessel</option>
                            <option value="pollution">Marine Pollution</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>⚠️ Severity *</label>
                        <select name="severity" required>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>📍 Location *</label>
                    <input type="text" name="location" placeholder="e.g., Off the coast of Senegal, West Africa" required>
                </div>

                <div class="coordinates-row">
                    <div class="form-group">
                        <label>🗺️ Latitude (optional)</label>
                        <input type="number" step="any" name="latitude" placeholder="e.g., 14.7167">
                    </div>
                    <div class="form-group">
                        <label>🗺️ Longitude (optional)</label>
                        <input type="number" step="any" name="longitude" placeholder="e.g., -17.4667">
                    </div>
                </div>

                <div class="form-group">
                    <label>📖 Description *</label>
                    <textarea name="description" rows="5" placeholder="Describe the incident in detail: vessel description, activities observed, date and time, etc." required></textarea>
                </div>

                <div class="form-group">
                    <label>📸 Upload Image (optional)</label>
                    <input type="file" name="report_image" id="report_image" accept="image/*" onchange="previewImage(this)">
                    <div class="image-preview" id="imagePreview">
                        <img src="" alt="Preview">
                    </div>
                </div>

                <button type="submit" class="submit-btn">🚨 SUBMIT REPORT</button>
            </form>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | United Against Illegal Fishing</p>
        </div>
    </footer>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.style.display = 'block';
                    preview.querySelector('img').src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }
    </script>
</body>
</html>