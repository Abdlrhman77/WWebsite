<?php
require_once '../includes/config.php';

// للتحقق من أن الطلب AJAX فقط
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
    die('الوصول مرفوض');
}

if (!is_admin() || !isset($_GET['id'])) {
    http_response_code(403);
    die('غير مصرح');
}

$user_id = clean_input($_GET['id']);

$stmt = $pdo->prepare("
    SELECT u.*, 
           COUNT(p.id) as products_count
    FROM users u
    LEFT JOIN products p ON u.id = p.created_by
    WHERE u.id = ?
    GROUP BY u.id
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    die('المستخدم غير موجود');
}

// تنسيق التواريخ
$user['created_at'] = date('Y/m/d H:i', strtotime($user['created_at']));
$user['updated_at'] = $user['updated_at'] ? date('Y/m/d H:i', strtotime($user['updated_at'])) : null;

header('Content-Type: application/json');
echo json_encode($user);
?>