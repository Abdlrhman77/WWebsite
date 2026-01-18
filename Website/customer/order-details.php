<?php
// This page has been deprecated. Redirect to orders list (modal view available).
require_once '../includes/config.php';
if (!is_logged_in()) {
    $_SESSION['message'] = 'يجب تسجيل الدخول أولاً';
    $_SESSION['message_type'] = 'error';
    redirect('../login.php');
}
redirect('orders.php');
