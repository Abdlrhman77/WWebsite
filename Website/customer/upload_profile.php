<?php
// === إعدادات بداية الملف === //
header('Content-Type: application/json; charset=utf-8');

// إيقاف عرض الأخطاء في الإخراج
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

// بدء الجلسة
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// === التحقق الأساسي === //
if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول']));
}

$user_id = (int)$_SESSION['user_id'];

// التحقق من طريقة الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['success' => false, 'message' => 'طريقة غير مسموحة']));
}

// التحقق من وجود الملف
if (!isset($_FILES['profile_photo'])) {
    die(json_encode(['success' => false, 'message' => 'لم يتم اختيار أي ملف']));
}

$file = $_FILES['profile_photo'];

// === معالجة الملف === //
try {
    // 1. التحقق من خطأ الرفع
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception(getUploadError($file['error']));
    }
    
    // 2. التحقق من الحجم (2MB كحد أقصى)
    $max_size = 2 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        throw new Exception('حجم الصورة كبير جداً (الحد الأقصى 2MB)');
    }
    
    // 3. التحقق من الامتداد
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        throw new Exception('يسمح بالصيغ التالية فقط: ' . implode(', ', $allowed_extensions));
    }
    
    // 4. التحقق من نوع الملف
    $allowed_mimes = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/webp'
    ];
    
    // استخدام finfo للتحقق من نوع الملف بدقة
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_mimes)) {
        throw new Exception('نوع الملف غير مسموح به');
    }
    
    // 5. التحقق من أن الملف صورة حقيقية
    if (!getimagesize($file['tmp_name'])) {
        throw new Exception('الملف ليس صورة صالحة');
    }
    
    // === إعداد المسارات === //
    // استدعاء config أولاً
    require_once dirname(__FILE__) . '/../includes/config.php';
    
    // مسار مجلد الرفع
    $upload_dir = dirname(__FILE__) . '/../uploads/profile/';
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            throw new Exception('لا يمكن إنشاء مجلد التحميل');
        }
    }
    
    // التحقق من صلاحيات الكتابة
    if (!is_writable($upload_dir)) {
        chmod($upload_dir, 0755);
        if (!is_writable($upload_dir)) {
            throw new Exception('مجلد التحميل غير قابل للكتابة');
        }
    }
    
    // === حذف الصورة القديمة === //
    $stmt = $pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $old_image = $stmt->fetchColumn();
    
    if ($old_image && file_exists($upload_dir . $old_image)) {
        @unlink($upload_dir . $old_image);
    }
    
    // === حفظ الصورة الجديدة === //
    $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
    $target_path = $upload_dir . $new_filename;
    
    // رفع الملف
    if (!move_uploaded_file($file['tmp_name'], $target_path)) {
        throw new Exception('فشل في حفظ الملف');
    }
    
    // === تحديث قاعدة البيانات === //
    $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
    if (!$stmt->execute([$new_filename, $user_id])) {
        // حذف الملف إذا فشل التحديث
        @unlink($target_path);
        throw new Exception('فشل في تحديث قاعدة البيانات');
    }
    
    // === تحديث الجلسة === //
    $_SESSION['profile_image'] = $new_filename;
    
    // === الرد الناجح === //
    echo json_encode([
        'success' => true,
        'message' => 'تم تحديث الصورة بنجاح',
        'image_url' => 'uploads/profile/' . $new_filename . '?t=' . time()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

// === وظيفة مساعدة === //
function getUploadError($error_code) {
    $errors = [
        UPLOAD_ERR_INI_SIZE   => 'حجم الملف أكبر من المسموح به في السيرفر',
        UPLOAD_ERR_FORM_SIZE  => 'حجم الملف أكبر من المسموح به في النموذج',
        UPLOAD_ERR_PARTIAL    => 'تم رفع جزء من الملف فقط',
        UPLOAD_ERR_NO_FILE    => 'لم يتم رفع أي ملف',
        UPLOAD_ERR_NO_TMP_DIR => 'المجلد المؤقت مفقود',
        UPLOAD_ERR_CANT_WRITE => 'فشل في كتابة الملف على القرص',
        UPLOAD_ERR_EXTENSION  => 'رفع الملف توقف بواسطة امتداد PHP'
    ];
    
    return $errors[$error_code] ?? 'خطأ غير معروف في رفع الملف';
}
?>