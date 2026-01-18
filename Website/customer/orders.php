<?php
require_once '../includes/config.php';

// التحقق من تسجيل الدخول كعميل
if (!is_logged_in()) {
    $_SESSION['message'] = 'يجب تسجيل الدخول أولاً';
    $_SESSION['message_type'] = 'error';
    redirect('../login.php');
}

if (is_admin()) {
    redirect('../dashboard/index.php');
}

$page_title = 'طلباتي';
$user_id = $_SESSION['user_id'];

// جلب معلومات المستخدم
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// فلترة الطلبات حسب الحالة
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// بناء الاستعلام مع الفلتر
$sql = "
    SELECT o.*, p.name as product_name, p.price, p.image 
    FROM orders o 
    JOIN products p ON o.product_id = p.id 
    WHERE o.user_id = ?
";

$params = [$user_id];

if ($status_filter) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// إحصائيات الطلبات
$total_orders = count($orders);
$total_amount = array_sum(array_column($orders, 'price'));

// معالجة إلغاء الطلب
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $order_id = $_GET['cancel'];
    
    // التحقق من ملكية الطلب
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if ($order && $order['status'] === 'pending') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
        if ($stmt->execute([$order_id])) {
            $_SESSION['message'] = 'تم إلغاء الطلب بنجاح';
            $_SESSION['message_type'] = 'success';
            redirect('orders.php');
        }
    } else {
        $_SESSION['message'] = 'لا يمكن إلغاء هذا الطلب';
        $_SESSION['message_type'] = 'error';
    }
}

require_once '../includes/header.php';
?>

<link rel="stylesheet" href="../css/customer.css">



<div class="dashboard-main">
    <div class="dashboard-container">
        
        <!-- السايدبار الخاص بالعميل -->
        <aside class="dashboard-sidebar">
          <div class="user-profile">
    <div class="profile-image-container">
        <div class="profile-image" style="width: 120px; height: 120px; border-radius: 50%; overflow: hidden; background: #f0f0f0; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; border: 4px solid #4e73df;">
            <?php 
            $profile_image = !empty($user['profile_image']) ? '../uploads/profile/' . $user['profile_image'] : '';
            if (!empty($profile_image) && file_exists($profile_image)): 
            ?>
                <img src="<?php echo $profile_image . '?t=' . time(); ?>" 
                     alt="<?php echo htmlspecialchars($user['username']); ?>"
                     style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
                <i class="fas fa-user-circle" style="font-size: 5rem; color: #4e73df;"></i>
            <?php endif; ?>
        </div>
        <button type="button" class="change-photo-btn" onclick="openPhotoModal()" 
                style="position: absolute; bottom: 10px; right: 50%; transform: translateX(50%); margin-right: -70px; width: 40px; height: 40px; border-radius: 50%; background: #4e73df; color: white; border: none; cursor: pointer; font-size: 18px;">
            <i class="fas fa-camera"></i>
        </button>
    </div>
    <h4><?php echo htmlspecialchars($user['username']); ?></h4>
    <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
    <span class="user-role">عميل</span>
</div>
            
            <ul class="sidebar-menu">
                <li><a href="index.php"><i class="fas fa-home"></i> نظرة عامة</a></li>
                <li><a href="orders.php" class="active"><i class="fas fa-shopping-bag"></i> طلباتي</a></li>
                <!-- <li><a href="wishlist.php"><i class="fas fa-heart"></i> قائمة الرغبات</a></li> -->
                <li><a href="profile.php"><i class="fas fa-user-cog"></i> إعدادات الحساب</a></li>
                <li><a href="../products.php"><i class="fas fa-store"></i> تصفح المنتجات</a></li>
                <!-- <li><a href="../cart.php"><i class="fas fa-shopping-cart"></i> عربة التسوق</a></li> -->
                <li><a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
                </a></li>
            </ul>
        </aside>

        <!-- المحتوى الرئيسي -->
        <div class="dashboard-content">
            
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                    <?php 
                    echo $_SESSION['message'];
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                    ?>
                </div>
            <?php endif; ?>

            <div class="page-header">
                <h1>طلباتي <i class="fas fa-shopping-bag"></i></h1>
                <p>إدارة ومتابعة جميع طلباتك</p>
                <span class="orders-count"><?php echo $total_orders; ?> طلب</span>
            </div>

            <!-- فلتر الطلبات -->
            <div class="filter-section">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label for="status">
                            <i class="fas fa-filter"></i> فلتر حسب الحالة:
                        </label>
                        <select name="status" id="status" onchange="this.form.submit()">
                            <option value="">جميع الطلبات</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>معلقة</option>
                            <option value="processing" <?php echo $status_filter == 'processing' ? 'selected' : ''; ?>>قيد المعالجة</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>مكتملة</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>ملغية</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- ملخص الطلبات -->
            <div class="orders-summary">
                <div class="summary-card">
                    <div class="summary-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="summary-content">
                        <h3>إجمالي الطلبات</h3>
                        <span class="summary-number"><?php echo $total_orders; ?></span>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="summary-icon" style="background: #1cc88a;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="summary-content">
                        <h3>المكتملة</h3>
                        <span class="summary-number">
                            <?php 
                            $completed = array_filter($orders, function($o) { 
                                return $o['status'] === 'completed'; 
                            });
                            echo count($completed);
                            ?>
                        </span>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="summary-icon" style="background: #36b9cc;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="summary-content">
                        <h3>قيد المعالجة</h3>
                        <span class="summary-number">
                            <?php 
                            $processing = array_filter($orders, function($o) { 
                                return $o['status'] === 'processing'; 
                            });
                            echo count($processing);
                            ?>
                        </span>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="summary-icon" style="background: #f6c23e;">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="summary-content">
                        <h3>معلقة</h3>
                        <span class="summary-number">
                            <?php 
                            $pending = array_filter($orders, function($o) { 
                                return $o['status'] === 'pending'; 
                            });
                            echo count($pending);
                            ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- جدول الطلبات -->
            <div class="table-container">
                <div class="table-header">
                    <h2>قائمة الطلبات</h2>
                    <div class="table-actions">
                        <a href="../products.php" class="add-btn">
                            <i class="fas fa-plus"></i> طلب جديد
                        </a>
                        <?php if ($status_filter): ?>
                            <a href="orders.php" class="reset-filter-btn">
                                <i class="fas fa-times"></i> إعادة الضبط
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (empty($orders)): ?>
                    <div class="no-data">
                        <div class="no-data-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <h3>لا توجد طلبات حالياً</h3>
                        <p><?php echo $status_filter ? 'لا توجد طلبات بهذه الحالة' : 'يمكنك البدء بتصفح المنتجات وطلب ما يعجبك'; ?></p>
                        <a href="../products.php" class="add-btn">تصفح المنتجات</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>رقم الطلب</th>
                                    <th>المنتج</th>
                                    <th>السعر</th>
                                    <th>الحالة</th>
                                    <th>التاريخ</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <span class="order-id"><?php echo ($order['id']); ?></span>
                                    </td>
                                    <td>
                                        <div class="product-cell">
                                            <?php 
                                            $image_path = $order['image'];
                                            if (strpos($image_path, 'uploads/') === 0) {
                                                $image_path = '../' . $image_path;
                                            }
                                            ?>
                                            <?php if ($order['image']): ?>
                                                <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                                     alt="<?php echo htmlspecialchars($order['product_name']); ?>"
                                                     class="table-image"
                                                     onerror="this.onerror=null; this.src='../images/default-product.jpg';">
                                            <?php else: ?>
                                                <div class="no-image">
                                                    <i class="fas fa-image"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div class="product-details">
                                                <strong><?php echo htmlspecialchars($order['product_name']); ?></strong>
                                                <?php if ($order['message']): ?>
                                                    <small class="order-message" title="<?php echo htmlspecialchars($order['message']); ?>">
                                                        <i class="fas fa-comment-alt"></i>
                                                        <?php 
                                                        $short_msg = mb_strlen($order['message']) > 30 
                                                            ? mb_substr($order['message'], 0, 30) . '...' 
                                                            : $order['message'];
                                                        echo htmlspecialchars($short_msg);
                                                        ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="price-cell">
                                        <span class="price"><?php echo number_format($order['price'], 2); ?> SAR</span>
                                    </td>
                                    <td>
                                        <?php 
                                        $status_class = '';
                                        $status_text = '';
                                        switch($order['status']) {
                                            case 'completed':
                                                $status_class = 'success';
                                                $status_text = 'مكتمل';
                                                break;
                                            case 'processing':
                                                $status_class = 'info';
                                                $status_text = 'قيد المعالجة';
                                                break;
                                            case 'pending':
                                                $status_class = 'warning';
                                                $status_text = 'معلق';
                                                break;
                                            case 'cancelled':
                                                $status_class = 'danger';
                                                $status_text = 'ملغى';
                                                break;
                                            default:
                                                $status_class = 'secondary';
                                                $status_text = $order['status'];
                                        }
                                        ?>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="date-cell">
                                            <span class="date"><?php echo date('Y/m/d', strtotime($order['created_at'])); ?></span>
                                            <small class="time"><?php echo date('H:i', strtotime($order['created_at'])); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="view-btn" onclick="viewOrder(<?php echo $order['id']; ?>)" title="عرض التفاصيل">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            
                                            <?php if ($order['status'] == 'pending'): ?>
                                            <a href="?cancel=<?php echo $order['id']; ?>" 
                                               class="cancel-btn" 
                                               onclick="return confirm('هل أنت متأكد من إلغاء الطلب #<?php echo $order['id']; ?>؟')"
                                               title="إلغاء الطلب">
                                                <i class="fas fa-times"></i>
                                            </a>
                                            <?php endif; ?>
                                            
                                                          <a href="../product_details.php?id=<?php echo $order['product_id']; ?>" 
                                               class="product-btn" 
                                               title="عرض المنتج">
                                                <i class="fas fa-store"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- إجمالي الطلبات -->
                    <div class="total-summary">
                        <div class="total-item">
                            <span class="label">إجمالي الطلبات:</span>
                            <span class="value"><?php echo $total_orders; ?> طلب</span>
                        </div>
                        <div class="total-item">
                            <span class="label">إجمالي المبلغ:</span>
                            <span class="value amount"><?php echo number_format($total_amount, 2); ?> SAR</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Order Details Modal -->
<div id="orderModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeOrderModal()">&times;</span>
        <div class="modal-body" id="orderModalBody">
            <!-- سيتم ملؤه بواسطة JavaScript -->
        </div>
    </div>
</div>

<div id="photoModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <span class="close" onclick="closePhotoModal()">&times;</span>
        <div class="modal-body">
            <h3><i class="fas fa-camera"></i> تغيير صورة الملف الشخصي</h3>
            
            <form id="photoForm" method="POST" action="upload_profile.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="profile_photo">
                        <i class="fas fa-upload"></i> اختر صورة جديدة
                    </label>
                    <div class="file-input-container">
                        <input type="file" id="profile_photo" name="profile_photo" 
                               accept="image/jpeg,image/png,image/jpg,image/gif,image/webp" 
                               required
                               onchange="previewImage(event)">
                        <div class="file-input-label">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span>انقر لاختيار صورة</span>
                        </div>
                    </div>
                    <small class="form-text">يسمح بصيغ: JPG, PNG, GIF, WebP - الحد الأقصى: 2MB</small>
                </div>
                
                <div class="image-preview" id="imagePreview">
                    <div class="preview-placeholder">
                        <i class="fas fa-image"></i>
                        <p>معاينة الصورة ستظهر هنا</p>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="photo-requirements">
                        <h4><i class="fas fa-info-circle"></i> متطلبات الصورة:</h4>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> الصور فقط (لا ملفات أخرى)</li>
                            <li><i class="fas fa-check-circle"></i> الحد الأقصى: 2 ميجابايت</li>
                            <li><i class="fas fa-check-circle"></i> الصيغ المسموحة: JPG, PNG, GIF, WebP</li>
                            <li><i class="fas fa-check-circle"></i> دقة مناسبة: 200×200 بيكسل</li>
                        </ul>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="submit-btn" id="uploadPhotoBtn">
                        <i class="fas fa-upload"></i> رفع الصورة
                    </button>
                    <button type="button" class="cancel-btn" onclick="closePhotoModal()">
                        <i class="fas fa-times"></i> إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<style>
    /* تحسينات عامة */
    .orders-count {
        display: inline-block;
        margin-right: 15px;
        padding: 5px 12px;
        background: var(--info-color);
        color: var(--white);
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    /* قسم الفلتر */
    .filter-section {
        background: var(--white);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow);
    }

    [data-theme="dark"] .filter-section {
        background: var(--light-color);
    }

    .filter-form {
        display: flex;
        justify-content: flex-end;
    }

    .filter-group {
        display: flex;
        align-items: center;
        gap: 1rem;
        background: var(--light-color);
        padding: 10px 20px;
        border-radius: 50px;
        border: 2px solid var(--border-color);
    }

    .filter-group label {
        font-weight: 500;
        color: var(--text-color);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .filter-group select {
        padding: 8px 15px;
        border: none;
        background: var(--white);
        color: var(--text-color);
        font-size: 1rem;
        border-radius: 8px;
        min-width: 180px;
        cursor: pointer;
        outline: none;
    }

    .filter-group select:focus {
        border-color: var(--primary-color);
    }

    /* ملخص الطلبات */
    .orders-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .summary-card {
        background: var(--white);
        border-radius: 12px;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: var(--shadow);
        transition: transform 0.3s ease;
    }

    .summary-card:hover {
        transform: translateY(-5px);
    }

    [data-theme="dark"] .summary-card {
        background: var(--light-color);
    }

    .summary-icon {
        width: 50px;
        height: 50px;
        background: var(--primary-color);
        color: var(--white);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .summary-content {
        flex: 1;
    }

    .summary-content h3 {
        font-size: 0.9rem;
        color: var(--secondary-color);
        margin-bottom: 0.5rem;
    }

    .summary-number {
        font-size: 1.8rem;
        font-weight: bold;
        color: var(--text-color);
    }

    /* تحسينات الجدول */
    .table-actions {
        display: flex;
        gap: 10px;
    }

    .reset-filter-btn {
        background: var(--warning-color);
        color: var(--white);
        padding: 10px 20px;
        border-radius: 8px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: var(--transition);
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
    }

    .reset-filter-btn:hover {
        background: #e0a800;
        transform: translateY(-2px);
    }

    .table-responsive {
        overflow-x: auto;
        border-radius: 10px;
        border: 1px solid var(--border-color);
    }

    .order-id {
        font-family: monospace;
        font-weight: bold;
        color: var(--primary-color);
        background: var(--light-color);
        padding: 5px 10px;
        border-radius: 6px;
        display: inline-block;
    }

    .product-cell {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .product-details {
        display: flex;
        flex-direction: column;
    }

    .product-details strong {
        color: var(--text-color);
        margin-bottom: 5px;
    }

    .order-message {
        color: var(--secondary-color);
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        gap: 5px;
        cursor: help;
    }

    .order-message i {
        font-size: 0.8rem;
    }

    .price-cell {
        font-weight: bold;
    }

    .price {
        color: var(--success-color);
        font-size: 1.1rem;
    }

    .date-cell {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
    }

    .date {
        font-weight: 500;
        color: var(--text-color);
    }

    .time {
        color: var(--secondary-color);
        font-size: 0.85rem;
    }

    /* أزرار الإجراءات */
    .action-buttons {
        display: flex;
        gap: 8px;
        justify-content: center;
    }

    .view-btn, .cancel-btn, .product-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 35px;
        height: 35px;
        border-radius: 50%;
        text-decoration: none;
        transition: var(--transition);
        border: none;
        cursor: pointer;
    }

    .view-btn {
        background: var(--info-color);
        color: var(--white);
    }

    .cancel-btn {
        background: var(--danger-color);
        color: var(--white);
    }

    .product-btn {
        background: var(--primary-color);
        color: var(--white);
    }

    .view-btn:hover {
        background: #138496;
        transform: translateY(-2px);
    }

    .cancel-btn:hover {
        background: #c82333;
        transform: translateY(-2px);
    }

    .product-btn:hover {
        background: #0056b3;
        transform: translateY(-2px);
    }

    /* إجمالي الطلبات */
    .total-summary {
        background: var(--light-color);
        border-radius: 12px;
        padding: 1.5rem;
        margin-top: 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border: 2px solid var(--border-color);
    }

    .total-item {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .total-item .label {
        font-size: 0.9rem;
        color: var(--secondary-color);
        margin-bottom: 5px;
    }

    .total-item .value {
        font-size: 1.5rem;
        font-weight: bold;
        color: var(--text-color);
    }

    .total-item .amount {
        color: var(--success-color);
        font-size: 1.8rem;
    }

    /* الـ Modal */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
    }

    .modal-content {
        background-color: var(--white);
        margin: 5% auto;
        padding: 0;
        border-radius: 15px;
        width: 90%;
        max-width: 600px;
        max-height: 80vh;
        overflow-y: auto;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        animation: modalFadeIn 0.3s;
    }

    [data-theme="dark"] .modal-content {
        background-color: var(--light-color);
    }

    @keyframes modalFadeIn {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .modal-content .close {
        color: var(--secondary-color);
        float: left;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        padding: 10px 20px;
        transition: color 0.3s;
    }

    .modal-content .close:hover {
        color: var(--danger-color);
    }

    .modal-body {
        padding: 2rem;
    }

    .order-details-modal h2 {
        color: var(--text-color);
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--border-color);
    }

    .order-details-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .detail-item {
        display: flex;
        flex-direction: column;
    }

    .detail-item.full-width {
        grid-column: span 2;
    }

    .detail-item .label {
        font-size: 0.9rem;
        color: var(--secondary-color);
        margin-bottom: 5px;
    }

    .detail-item .value {
        font-size: 1.1rem;
        color: var(--text-color);
        font-weight: 500;
    }

    .message-box {
        background: var(--light-color);
        padding: 1rem;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        margin-top: 5px;
        line-height: 1.6;
    }

    .modal-actions {
        display: flex;
        justify-content: flex-end;
        padding-top: 1.5rem;
        border-top: 1px solid var(--border-color);
    }

    .modal-actions .close-btn {
        background: var(--primary-color);
        color: var(--white);
        padding: 10px 25px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-size: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: var(--transition);
    }

    .modal-actions .close-btn:hover {
        background: #0056b3;
        transform: translateY(-2px);
    }

    /* تصميم متجاوب */
    @media (max-width: 992px) {
        .filter-form {
            justify-content: center;
        }
        
        .orders-summary {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .order-details-grid {
            grid-template-columns: 1fr;
        }
        
        .detail-item.full-width {
            grid-column: span 1;
        }
    }

    @media (max-width: 768px) {
        .orders-summary {
            grid-template-columns: 1fr;
        }
        
        .total-summary {
            flex-direction: column;
            gap: 1.5rem;
            text-align: center;
        }
        
        .table-actions {
            width: 100%;
            justify-content: center;
        }
        
        .filter-group {
            flex-direction: column;
            align-items: stretch;
            padding: 15px;
            border-radius: 12px;
        }
        
        .filter-group select {
            width: 100%;
        }
    }

    @media (max-width: 576px) {
        .product-cell {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        
        .action-buttons {
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .modal-content {
            width: 95%;
            margin: 10% auto;
        }
    }
</style>

<script>
    function viewOrder(orderId) {
        fetch(`get_order.php?id=${orderId}`)
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    showToast(data.message || 'حدث خطأ', 'error');
                    return;
                }

                const order = data.order;
                const modalBody = document.getElementById('orderModalBody');

                // Escape HTML to avoid breaking the template when message contains special chars
                function escapeHtml(str) {
                    if (!str && str !== 0) return '';
                    return String(str)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                }

                const productName = escapeHtml(order.product_name);
                const priceFormatted = new Intl.NumberFormat('ar-SA').format(order.price) + ' SAR';
                const statusText = escapeHtml(getStatusText(order.status));
                const createdDate = new Date(order.created_at);
                const dateStr = createdDate.toLocaleDateString('ar-SA', { year: 'numeric', month: 'long', day: 'numeric' });
                const timeStr = createdDate.toLocaleTimeString('ar-SA', { hour: '2-digit', minute: '2-digit' });

                modalBody.innerHTML = `
                    <div class="order-details-modal">
                        <h2><i class="fas fa-shopping-bag"></i> تفاصيل الطلب #${escapeHtml(order.id)}</h2>
                        <div class="order-details-grid">
                            <div class="detail-item">
                                <span class="label"><i class="fas fa-box"></i> المنتج:</span>
                                <span class="value">${productName}</span>
                            </div>
                            <div class="detail-item">
                                <span class="label"><i class="fas fa-tag"></i> السعر:</span>
                                <span class="value" style="color: #28a745;">${escapeHtml(priceFormatted)}</span>
                            </div>
                            <div class="detail-item">
                                <span class="label"><i class="fas fa-info-circle"></i> الحالة:</span>
                                <span class="status-badge status-${escapeHtml(order.status)}">${statusText}</span>
                            </div>
                            <div class="detail-item">
                                <span class="label"><i class="fas fa-calendar"></i> تاريخ الطلب:</span>
                                <span class="value">${escapeHtml(dateStr)}</span>
                            </div>
                            <div class="detail-item">
                                <span class="label"><i class="fas fa-clock"></i> الوقت:</span>
                                <span class="value">${escapeHtml(timeStr)}</span>
                            </div>
                            ${order.message ? `
                                <div class="detail-item full-width">
                                    <span class="label"><i class="fas fa-comment-alt"></i> الرسالة:</span>
                                    <div id="orderMessageContent" class="value message-box"></div>
                                </div>
                            ` : ''}
                        </div>
                        <div class="modal-actions">
                            <button class="close-btn" onclick="closeOrderModal()">
                                <i class="fas fa-times"></i> إغلاق
                            </button>
                        </div>
                    </div>
                `;

                // إضافة أنماط لشعارات الحالة (إذا لم تكن موجودة بالفعل)
                const style = document.createElement('style');
                style.textContent = `
                    .status-pending { background: #fff3cd; color: #856404; }
                    .status-processing { background: #cce5ff; color: #004085; }
                    .status-completed { background: #d4edda; color: #155724; }
                    .status-cancelled { background: #f8d7da; color: #721c24; }
                `;
                modalBody.appendChild(style);

                // ضع محتوى الرسالة بأمان باستخدام textContent
                if (order.message) {
                    const msgEl = document.getElementById('orderMessageContent');
                    if (msgEl) msgEl.textContent = order.message;
                }

                document.getElementById('orderModal').style.display = 'block';
                document.body.style.overflow = 'hidden';
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('حدث خطأ في تحميل تفاصيل الطلب', 'error');
            });
    }

    function getStatusText(status) {
        const statusMap = {
            'pending': 'معلق',
            'processing': 'قيد المعالجة',
            'completed': 'مكتمل',
            'cancelled': 'ملغى'
        };
        return statusMap[status] || status;
    }

    function closeOrderModal() {
        document.getElementById('orderModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    // إغلاق الـ Modal عند النقر خارج المحتوى
    window.onclick = function(event) {
        const modal = document.getElementById('orderModal');
        if (event.target == modal) {
            closeOrderModal();
        }
    }

    // دالة لعرض الرسائل
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            background: ${type === 'error' ? '#dc3545' : type === 'success' ? '#28a745' : '#17a2b8'};
            color: white;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 9999;
            animation: slideIn 0.3s;
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // أنيميشن للـ Toast
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
</script>

<?php
require_once '../includes/footer.php';
?>