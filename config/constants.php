<?php
/**
 * Application Constants Configuration
 * Blue Wardens - Illegal Fishing Prevention System
 */

// ============================================
// APPLICATION SETTINGS
// ============================================

define('APP_NAME', 'Blue Wardens');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/bluewardens/');
define('APP_ENV', 'development'); // development, staging, production

// ============================================
// DEBUGGING SETTINGS
// ============================================

define('DEBUG_MODE', true);
define('ERROR_REPORTING', E_ALL);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ============================================
// TIMEZONE SETTINGS
// ============================================

date_default_timezone_set('UTC');

// ============================================
// UPLOAD SETTINGS
// ============================================

define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// ============================================
// SECURITY SETTINGS
// ============================================

define('SESSION_NAME', 'bluewardens_session');
define('SESSION_LIFETIME', 7200); // 2 hours

// ============================================
// PAGINATION SETTINGS
// ============================================

define('ITEMS_PER_PAGE', 10);
define('ADMIN_ITEMS_PER_PAGE', 20);
?>