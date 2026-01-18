<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'website_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
}





require_once 'functions.php';
require_once 'settings_functions.php';
// ================== جلب الإعدادات الأساسية من قاعدة البيانات ==================

// // استخدم الدالة المعدلة
// $site_name = get_setting('site_name', 'موقعي');
// $primary_color = get_setting('primary_color', '#218838');
// $secondary_color = get_setting('secondary_color', '#6c757d');
// $current_theme = get_setting('theme', 'light');

// // معلومات الاتصال
// $contact_address = get_setting('contact_address', 'اليمن صنعاء شارع الستين');
// $contact_phone = get_setting('contact_phone', '+967 779708668');
// $site_email = get_setting('site_email', 'info@website.com');
// $working_hours = get_setting('working_hours', 'الأحد - الخميس: 9:00 ص - 6:00 م');
// دالة لتنظيف المدخلات
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return $data;
}

/**
 * تعديل لون بزيادة أو نقصان
 */
function adjust_color($color, $amount) {
    $color = ltrim($color, '#');
    
    if(strlen($color) == 3) {
        $r = hexdec(substr($color,0,1).substr($color,0,1));
        $g = hexdec(substr($color,1,1).substr($color,1,1));
        $b = hexdec(substr($color,2,1).substr($color,2,1));
    } else {
        $r = hexdec(substr($color,0,2));
        $g = hexdec(substr($color,2,2));
        $b = hexdec(substr($color,4,2));
    }
    
    $r = max(0, min(255, $r + $amount));
    $g = max(0, min(255, $g + $amount));
    $b = max(0, min(255, $b + $amount));
    
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}


function get_display_image($image_path) {
    if (empty($image_path) || strpos($image_path, 'data:image') === 0) {
        return '/Website/images/default-product.jpg';
    }
    
    if (strpos($image_path, 'data:image') === 0) {
        return $image_path;
    }
    
    $clean_path = ltrim($image_path, './');
    
    if (strpos($clean_path, 'uploads/') === 0) {
        return '/' . $clean_path;
    }
    
    if (!strpos($clean_path, '/') && !strpos($clean_path, '\\')) {
        return '/uploads/' . $clean_path;
    }
    
    return $clean_path;
}


function get_dashboard_image($image_path) {
    if (empty($image_path) || strpos($image_path, 'data:image') === 0) {
        return '../images/default-product.jpg';
    }
    
    if (strpos($image_path, 'data:image') === 0) {
        return $image_path;
    }
    
    $clean_path = ltrim($image_path, './');
    
    if (strpos($clean_path, 'uploads/') === 0) {
        return '../' . $clean_path;
    }
    
    if (!strpos($clean_path, '/') && !strpos($clean_path, '\\')) {
        return '../uploads/' . $clean_path;
    }
    
    return '../' . $clean_path;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function display_message($type, $message) {
    return '<div class="alert alert-' . $type . '">' . $message . '</div>';
}



if (!isset($_SESSION['settings_loaded'])) {
    $_SESSION['site_name'] = get_setting('site_name', 'موقعي');
    $_SESSION['primary_color'] = get_setting('primary_color', '#007bff');
    $_SESSION['theme'] = get_setting('theme', 'light');
    
    $_SESSION['settings_loaded'] = true;
}

$site_name = $_SESSION['site_name'] ?? 'موقعي';
$primary_color = $_SESSION['primary_color'] ?? '#007bff';
$current_theme = $_SESSION['theme'] ?? 'light';
?>