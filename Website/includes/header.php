<?php
require_once 'config.php';


$base_path = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$site_root = str_replace('/index.php', '', $_SERVER['PHP_SELF']);
$full_base = $base_path . $site_root;


$relative_path = '';
if (strpos($_SERVER['PHP_SELF'], 'customer/') !== false) {
    $relative_path = '../';
} elseif (strpos($_SERVER['PHP_SELF'], 'dashboard/') !== false) {
    $relative_path = '../';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'موقعي'; ?></title>
    
    
    <link rel="stylesheet" href="<?php echo $relative_path; ?>css/style.css">
    <link rel="stylesheet" href="<?php echo $relative_path; ?>css/products.css">
    <link rel="stylesheet" href="<?php echo $relative_path; ?>css/customer.css">
    
   
    <?php if (strpos($_SERVER['REQUEST_URI'], 'dashboard') !== false): ?>
        <link rel="stylesheet" href="<?php echo $relative_path; ?>css/dashboard.css">
    <?php endif; ?>
    
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    
   
<style>
    :root {
        --primary-color: <?php echo $primary_color; ?> !important;
        --primary-dark: <?php echo adjust_color($primary_color, -20); ?> !important;
    }
    
    
    .navbar {
        background-color: <?php echo $primary_color; ?> !important;
    }
    
    .btn-primary,
    .cta-button,
    .modern-btn,
    .view-product-btn,
    .order-product-btn {
        background-color: <?php echo $primary_color; ?> !important;
    }
    
    .btn-primary:hover,
    .cta-button:hover,
    .modern-btn:hover {
        background-color: <?php echo adjust_color($primary_color, -20); ?> !important;
    }
    
   
    .text-primary {
        color: <?php echo $primary_color; ?> !important;
    }
    
    
</style>
    <style>
        body { margin: 0; padding: 0; direction: rtl; }
        .container { width: 90%; margin: 0 auto; }
    </style>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-logo">
                    <a href="<?php echo $relative_path; ?>index.php"><h2><?php echo $site_name; ?></h2></a>
                    <div class="theme-switcher-container">
                        <button id="theme-toggle-button" class="theme-toggle-btn">
                              <svg id="theme-icon-sun" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-sun">
                                    <circle cx="12" cy="12" r="5"></circle>
                                    <line x1="12" y1="1" x2="12" y2="3"></line>
                                    <line x1="12" y1="21" x2="12" y2="23"></line>
                                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                                    <line x1="1" y1="12" x2="3" y2="12"></line>
                                    <line x1="21" y1="12" x2="23" y2="12"></line>
                                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                                </svg>
                                <svg id="theme-icon-moon" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-moon">
                                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                                </svg>
                         
                        </button>
                    </div>
                </div>
                
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="<?php echo $relative_path; ?>index.php" 
                           class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                           الرئيسية
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $relative_path; ?>products.php" 
                           class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">
                           المنتجات
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?php echo $relative_path; ?>contact.php" 
                           class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>">
                           اتصل بنا
                        </a>
                    </li>
                    
                    <?php if (is_logged_in()): ?>
                        <?php if (is_admin()): ?>
                            <li class="nav-item">
                                <a href="<?php echo $relative_path; ?>dashboard/index.php" class="nav-link">
                                    لوحة التحكم
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a href="<?php echo $relative_path; ?>customer/index.php" class="nav-link">
                                    حسابي
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <li class="nav-item">
                            <a href="<?php echo $relative_path; ?>logout.php" class="nav-link">
                                تسجيل الخروج
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a href="<?php echo $relative_path; ?>login.php" 
                               class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>">
                               تسجيل الدخول
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <div class="nav-toggle" id="mobile-menu">
                    <span class="bar"></span>
                    <span class="bar"></span>
                    <span class="bar"></span>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <?php if (isset($_SESSION['message'])): ?>
            <div class="container">
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                    <?php 
                    echo $_SESSION['message'];
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                    ?>
                </div>
            </div>
        <?php endif; ?>