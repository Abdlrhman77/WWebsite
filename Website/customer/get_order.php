<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../includes/config.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'غير مصرح بالوصول'
    ]);
    exit();
}

// التحقق من معرف الطلب
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'معرف الطلب غير صالح'
    ]);
    exit();
}

$order_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

try {
    // جلب معلومات الطلب مع التحقق من ملكية المستخدم
    $stmt = $pdo->prepare("
        SELECT o.*, p.name as product_name, p.price 
        FROM orders o 
        JOIN products p ON o.product_id = p.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if ($order) {
        echo json_encode([
            'success' => true,
            'order' => $order
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'الطلب غير موجود أو ليس لديك صلاحية لعرضه'
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'خطأ في الخادم: ' . $e->getMessage()
    ]);
}
?>