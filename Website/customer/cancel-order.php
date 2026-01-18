<?php
require_once '../includes/config.php';

if (!is_logged_in()) {
    $_SESSION['message'] = 'يجب تسجيل الدخول أولاً';
    $_SESSION['message_type'] = 'error';
    redirect('../login.php');
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = 'معرّف الطلب غير صالح';
    $_SESSION['message_type'] = 'error';
    redirect('orders.php');
}

$order_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

try {
    // التحقق من ملكية الطلب والحالة
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();

    if (!$order) {
        $_SESSION['message'] = 'الطلب غير موجود أو لا تملك صلاحية الوصول إليه';
        $_SESSION['message_type'] = 'error';
        redirect('orders.php');
    }

    if ($order['status'] !== 'pending') {
        $_SESSION['message'] = 'لا يمكنك إلغاء هذا الطلب بعد الآن';
        $_SESSION['message_type'] = 'error';
        redirect('orders.php');
    }

    // إجراء الإلغاء
    $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
    if ($stmt->execute([$order_id])) {
        $_SESSION['message'] = 'تم إلغاء الطلب بنجاح';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'حدث خطأ أثناء إلغاء الطلب';
        $_SESSION['message_type'] = 'error';
    }

} catch (Exception $e) {
    $_SESSION['message'] = 'حدث خطأ في الخادم: ' . $e->getMessage();
    $_SESSION['message_type'] = 'error';
}

redirect('orders.php');
