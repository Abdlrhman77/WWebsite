<?php
session_start();
require_once '../includes/config.php';

// التحقق من تسجيل الدخول
if (!is_logged_in()) {
    $_SESSION['message'] = 'يجب تسجيل الدخول لإرسال طلب';
    $_SESSION['message_type'] = 'error';
    redirect('login.php');
}

// التحقق من وجود طلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['message'] = 'طريقة غير مسموحة';
    $_SESSION['message_type'] = 'error';
    redirect('products.php');
}

// التحقق من CSRF token
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    $_SESSION['message'] = 'تم التلاعب في النموذج';
    $_SESSION['message_type'] = 'error';
    redirect('products.php');
}

// جلب البيانات وتنظيفها
$product_id = isset($_POST['product_id']) ? intval(clean_input($_POST['product_id'])) : 0;
$message = isset($_POST['message']) ? trim(clean_input($_POST['message'])) : '';

// تحقق من وجود product_id
if ($product_id <= 0) {
    $_SESSION['message'] = 'معرف المنتج غير صالح';
    $_SESSION['message_type'] = 'error';
    redirect('products.php');
}

// تحقق من وجود المنتج في قاعدة البيانات
$stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['message'] = 'المنتج غير موجود';
    $_SESSION['message_type'] = 'error';
    redirect('products.php');
}

// ========== التحقق من محتوى الرسالة ==========
$validation_errors = [];

// تحقق من محتوى خطير في الرسالة
$dangerous_patterns = [
    '/<script/i', '/javascript:/i', '/onclick/i', '/onload/i', '/onerror/i',
    '/data:/i', '/vbscript:/i', '/<iframe/i', '/<object/i', '/<embed/i',
    '/<applet/i', '/http:\/\//i', '/https:\/\//i', '/ftp:\/\//i',
    '/mailto:/i', '/tel:/i', '/sms:/i', '/\.php$/i', '/\.exe$/i',
    '/\.js$/i', '/\.html?$/i', '/\[url\]/i', '/\[link\]/i',
    '/\[img\]/i', '/(www\.)/i', '/<a\s+href/i', '/<img/i',
    '/\.(jpg|jpeg|png|gif|bmp|pdf|doc|docx|xls|xlsx)/i',
    '/\blink\b/i', '/\burl\b/i', '/\bhref\b/i', '/\bsrc\b/i'
];

// التحقق من الرسالة (إلزامي - فقط أحرف عربية أو لاتينية ومسافات)
if (mb_strlen($message) === 0) {
    $validation_errors[] = 'الرجاء إدخال رسالة';
} else {
    // تحقق من الطول
    if (mb_strlen($message) > 1000) {
        $validation_errors[] = 'الرسالة طويلة جداً (الحد الأقصى 1000 حرف)';
    }

    // تحقق من المسافات الزائدة
    if (preg_match('/\s{2,}/u', $message)) {
        $validation_errors[] = 'يوجد مسافات زائدة في الرسالة';
    }

    // تحقق من المحتوى الخطير
    foreach ($dangerous_patterns as $pattern) {
        if (preg_match($pattern, $message)) {
            $validation_errors[] = 'الرسالة تحتوي على محتوى غير مسموح به (روابط، صور، ملفات، سكربتات)';
            break;
        }
    }

    // تحقق أن النص يحتوي فقط على أحرف عربية أو لاتينية ومسافات
    $allowed = '/^[\p{Arabic}\p{Latin}\s]+$/u';
    if (!preg_match($allowed, $message)) {
        // بديل أضيق في حال عدم دعم \\p{} في بيئة PCRE القديمة
        $fallback = '/^[A-Za-z\x{0600}-\x{06FF}\s]+$/u';
        if (!preg_match($fallback, $message)) {
            $validation_errors[] = 'الرسالة يجب أن تحتوي أحرفاً عربية أو إنجليزية فقط';
        }
    }
}

// إذا كان هناك أخطاء تحقق
if (!empty($validation_errors)) {
    $_SESSION['message'] = implode('<br>', $validation_errors);
    $_SESSION['message_type'] = 'error';
    $_SESSION['form_data'] = ['message' => htmlspecialchars($_POST['message'] ?? '')];
    redirect('../product_details.php?id=' . $product_id);
}

// ========== حفظ الطلب في قاعدة البيانات ==========
try {
    // إدخال الطلب في جدول الطلبات
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            user_id, 
            product_id, 
            message, 
            status, 
            ip_address,
            user_agent
        ) 
        VALUES (?, ?, ?, 'pending', ?, ?)
    ");
    
    $user_id = $_SESSION['user_id'] ?? 0;
    $ip_address = get_real_ip();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    if ($stmt->execute([$user_id, $product_id, $message, $ip_address, $user_agent])) {
        $order_id = $pdo->lastInsertId();
        
        // ========== إرسال إشعار بالبريد الإلكتروني ==========
        $admin_email = get_setting('admin_email', 'admin@example.com');
        $site_name = get_setting('site_name', 'موقعك');
        $user_email = $_SESSION['user_email'] ?? 'غير معروف';
        $user_name = $_SESSION['user_name'] ?? 'زائر';
        
        $subject = "طلب جديد - {$product['name']} - $site_name";
        $body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #333;'>طلب جديد من $site_name</h2>
                <div style='background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3 style='color: #007bff;'>تفاصيل الطلب</h3>
                    <p><strong>رقم الطلب:</strong> #$order_id</p>
                    <p><strong>المنتج:</strong> {$product['name']}</p>
                    <p><strong>السعر:</strong> {$product['price']} ريال</p>
                    <p><strong>العميل:</strong> $user_name</p>
                    <p><strong>البريد الإلكتروني:</strong> $user_email</p>
                    <p><strong>الرسالة:</strong> " . ($message ?: 'لا توجد رسالة') . "</p>
                    <p><strong>الوقت:</strong> " . date('Y-m-d H:i:s') . "</p>
                </div>
                <p>يمكنك إدارة الطلب من خلال لوحة التحكم.</p>
                <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                <p style='color: #666; font-size: 12px;'>هذه الرسالة أرسلت تلقائياً من $site_name</p>
            </div>
        ";
        
        // محاولة إرسال البريد الإلكتروني
        if (function_exists('send_email')) {
            send_email($admin_email, $subject, $body);
        } else {
            // حفظ في ملف log إذا لم تكن دالة الإرسال موجودة
            $log_data = [
                'date' => date('Y-m-d H:i:s'),
                'order_id' => $order_id,
                'product' => $product['name'],
                'user' => $user_name,
                'email' => $user_email,
                'message' => $message,
                'ip' => $ip_address
            ];
            file_put_contents('order_logs.txt', json_encode($log_data) . "\n", FILE_APPEND);
        }
        
        // ========== تسجيل في ملف log ==========
        $log_entry = date('Y-m-d H:i:s') . " | Order #$order_id | Product: {$product['name']} | User: $user_name | Email: $user_email | IP: $ip_address\n";
        file_put_contents('orders_log.txt', $log_entry, FILE_APPEND);
        
        // نجاح
        $_SESSION['message'] = 'تم إرسال طلبك بنجاح! سنتواصل معك قريباً.';
        $_SESSION['message_type'] = 'success';
        redirect('../product_details.php?id=' . $product_id);
        
    } else {
        throw new Exception('خطأ في حفظ الطلب');
    }
    
} catch (Exception $e) {
    $_SESSION['message'] = 'حدث خطأ أثناء حفظ الطلب: ' . $e->getMessage();
    $_SESSION['message_type'] = 'error';
    redirect('../product_details.php?id=' . $product_id);
}
?>