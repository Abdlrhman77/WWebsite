<?php


function validate_email_dr($email) {
    if (!preg_match('/^[a-zA-Z]/', $email)) {
        return false;
    }
    
    if (strpos($email, '@') === false) {
        return false;
    }
    
    if (!preg_match('/\.(com|net)$/', $email)) {
        return false;
    }
    
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_password_dr($password) {
    if (strlen($password) < 6) {
        return false;
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    
    return true;
}

function validate_phone_dr($phone) {
    
    return preg_match('/^(70|71|73|77|78)[0-9]{7}$/', $phone);
}

function validate_age_dr($age) {
    return is_numeric($age) && $age >= 18 && $age <= 50;
}

function validate_registration_data($data) {
    $errors = [];
    
    if (!isset($data['email']) || !validate_email_dr($data['email'])) {
        $errors['email'] = 'البريد الإلكتروني غير صالح';
    }
    
    if (!isset($data['password']) || !validate_password_dr($data['password'])) {
        $errors['password'] = 'كلمة المرور غير صالحة';
    }
    
    if (!isset($data['phone']) || !validate_phone_dr($data['phone'])) {
        $errors['phone'] = 'رقم الهاتف غير صالح';
    }
    
    if (!isset($data['age']) || !validate_age_dr($data['age'])) {
        $errors['age'] = 'العمر غير صالح';
    }
    
    if (isset($data['password']) && isset($data['confirm_password']) && 
        $data['password'] !== $data['confirm_password']) {
        $errors['confirm_password'] = 'كلمتا المرور غير متطابقتين';
    }
    
    return $errors;
}

function display_errors($errors) {
    if (empty($errors)) return '';
    
    $html = '<div class="alert alert-error">';
    $html .= '<h4>يوجد أخطاء في المدخلات:</h4>';
    $html .= '<ul>';
    
    foreach ($errors as $error) {
        $html .= '<li>' . $error . '</li>';
    }
    
    $html .= '</ul>';
    $html .= '</div>';
    
    return $html;
}

function display_success($message) {
    return '<div class="alert alert-success">' . $message . '</div>';
}

function upload_image($file, $target_dir = 'uploads/') {
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $target_file = $target_dir . basename($file['name']);
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    $check = getimagesize($file['tmp_name']);
    if ($check === false) {
        return ['success' => false, 'message' => 'الملف ليس صورة'];
    }
    
    if ($file['size'] > 5000000) {
        return ['success' => false, 'message' => 'حجم الصورة كبير جداً'];
    }
    
    $allowed_formats = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($imageFileType, $allowed_formats)) {
        return ['success' => false, 'message' => 'نوع الملف غير مدعوم'];
    }
    
    $new_filename = uniqid() . '.' . $imageFileType;
    $new_target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $new_target_file)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => $new_target_file];
    } else {
        return ['success' => false, 'message' => 'حدث خطأ أثناء رفع الصورة'];
    }
}

function image_to_base64($image_path) {
    if (!file_exists($image_path)) {
        return false;
    }
    
    $image_data = file_get_contents($image_path);
    $image_type = pathinfo($image_path, PATHINFO_EXTENSION);
    
    return 'data:image/' . $image_type . ';base64,' . base64_encode($image_data);
}

function base64_to_image($base64_string, $output_file) {
    $data = explode(',', $base64_string);
    if (count($data) !== 2) {
        return false;
    }
    
    $image_data = base64_decode($data[1]);
    
    if ($image_data === false) {
        return false;
    }
    
    return file_put_contents($output_file, $image_data) !== false;
}

function arabic_date($date_string, $format = 'Y/m/d') {
    $date = new DateTime($date_string);
    
    $arabic_months = [
        '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس',
        '04' => 'أبريل', '05' => 'مايو', '06' => 'يونيو',
        '07' => 'يوليو', '08' => 'أغسطس', '09' => 'سبتمبر',
        '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر'
    ];
    
    $day = $date->format('d');
    $month = $arabic_months[$date->format('m')];
    $year = $date->format('Y');
    
    return $day . ' ' . $month . ' ' . $year;
}

function format_number_ar($number) {
    return number_format($number, 2, '.', ',');
}

function shorten_text($text, $max_length = 100) {
    if (strlen($text) <= $max_length) {
        return $text;
    }
    
    $short_text = substr($text, 0, $max_length);
    $last_space = strrpos($short_text, ' ');
    
    if ($last_space !== false) {
        $short_text = substr($short_text, 0, $last_space);
    }
    
    return $short_text . '...';
}

// دالة للتحقق من صلاحيات الوصول
function check_permission($required_role) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    // إذا كان المطلوب مدير والمسجل هو مدير
    if ($required_role === 'admin' && $_SESSION['user_role'] === 'admin') {
        return true;
    }
    
    // إذا كان المطلوب زبون والمسجل هو زبون
    if ($required_role === 'customer' && $_SESSION['user_role'] === 'customer') {
        return true;
    }
    
    return false;
}

// دالة لتوليد كود عشوائي
function generate_random_code($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    return $code;
}

// دالة لتنظيف البيانات من XSS
function clean_xss($data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = clean_xss($value);
        }
        return $data;
    }
    
    return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// دالة لتسجيل النشاط
function log_activity($user_id, $action, $details = '') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) 
                               VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $user_id,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        return true;
    } catch (PDOException $e) {
        error_log("Error logging activity: " . $e->getMessage());
        return false;
    }
}

// دالة للحصول على الـ IP الحقيقي (تتجاهل عناوين الشبكات الخاصة)
function get_real_ip() {
    $ip_keys = [
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];

    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            foreach ($ips as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
    }

    return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
}

// دالة لإرسال بريد إلكتروني (محاكاة)
function send_email($to, $subject, $message, $from = null) {
    // في بيئة حقيقية، هذا سيستخدم PHPMailer أو مكتبة مشابهة
    // هنا مجرد محاكاة للتوثيق
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: " . ($from ?: 'abdlrhmanfuad996@gmail.com') . "\r\n";
    
    // في بيئة اختبار، نكتب إلى ملف بدلاً من الإرسال الحقيقي
    $log_message = "To: $to\nSubject: $subject\nMessage: $message\n\n";
    file_put_contents('email_logs.txt', $log_message, FILE_APPEND);
    
    // في البيئة الحقيقية، نستخدم:
    // return mail($to, $subject, $message, $headers);
    
    return true; // محاكاة النجاح
}
?>