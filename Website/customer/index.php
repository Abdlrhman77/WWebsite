<?php
require_once '../includes/config.php';

// التحقق من تسجيل الدخول كعميل
if (!is_logged_in()) {
    $_SESSION['message'] = 'يجب تسجيل الدخول أولاً';
    $_SESSION['message_type'] = 'error';
    redirect('../login.php');
}

// إذا كان المستخدم مديراً، توجيهه إلى لوحة المدير
if (is_admin()) {
    redirect('../dashboard/index.php');
}

$page_title = 'حسابي - نظرة عامة';
$user_id = $_SESSION['user_id'];

// جلب معلومات المستخدم
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// جلب إحصائيات العميل
// عدد الطلبات
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_orders = $stmt->fetch()['total'];

// الطلبات المكتملة
$stmt = $pdo->prepare("SELECT COUNT(*) as completed FROM orders WHERE user_id = ? AND status = 'completed'");
$stmt->execute([$user_id]);
$completed_orders = $stmt->fetch()['completed'];

// الطلبات قيد المعالجة
$stmt = $pdo->prepare("SELECT COUNT(*) as processing FROM orders WHERE user_id = ? AND status = 'processing'");
$stmt->execute([$user_id]);
$processing_orders = $stmt->fetch()['processing'];

// الطلبات المعلقة
$stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM orders WHERE user_id = ? AND status = 'pending'");
$stmt->execute([$user_id]);
$pending_orders = $stmt->fetch()['pending'];

// آخر الطلبات
$stmt = $pdo->prepare("
    SELECT o.*, p.name as product_name, p.price, p.image 
    FROM orders o 
    JOIN products p ON o.product_id = p.id 
    WHERE o.user_id = ? 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_orders = $stmt->fetchAll();

// **التصحيح هنا**: استبدال شرط WHERE 
// آخر المنتجات المضافة (للاقتراح) - المنتجات النشطة هي التي show_in_slider = 1 أو كل المنتجات
$stmt = $pdo->prepare("
    SELECT * FROM products 
    WHERE show_in_slider = 1 
    ORDER BY created_at DESC 
    LIMIT 4
");
$stmt->execute();
$suggested_products = $stmt->fetchAll();

require_once '../includes/header.php';
?>
<!-- <link rel="stylesheet" href="../css/customer.css"> -->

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
                <li><a href="index.php" class="active"><i class="fas fa-home"></i> نظرة عامة</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> طلباتي</a></li>
                <li><a href="profile.php"><i class="fas fa-user-cog"></i> إعدادات الحساب</a></li>
                <li><a href="../products.php"><i class="fas fa-store"></i> تصفح المنتجات</a></li>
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
                <h1>مرحباً، <?php echo htmlspecialchars($user['username']); ?>! 👋</h1>
                <p>هذه نظرة عامة على حسابك وطلباتك</p>
                <span class="customer-badge">
                    <i class="fas fa-user"></i> عميل
                </span>
            </div>

            <!-- بطاقات الإحصائيات -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #4e73df;">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <h3>إجمالي الطلبات</h3>
                    <span class="stat-number"><?php echo $total_orders; ?></span>
                    <a href="orders.php" class="stat-link">عرض الكل →</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #1cc88a;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3>مكتملة</h3>
                    <span class="stat-number"><?php echo $completed_orders; ?></span>
                    <a href="orders.php?status=completed" class="stat-link">عرض →</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #36b9cc;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>قيد المعالجة</h3>
                    <span class="stat-number"><?php echo $processing_orders; ?></span>
                    <a href="orders.php?status=processing" class="stat-link">عرض →</a>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #f6c23e;">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <h3>معلقة</h3>
                    <span class="stat-number"><?php echo $pending_orders; ?></span>
                    <a href="orders.php?status=pending" class="stat-link">عرض →</a>
                </div>
            </div>

            <!-- آخر الطلبات -->
            <div class="table-container">
                <div class="table-header">
                    <h2>آخر الطلبات</h2>
                    <a href="../products.php" class="add-btn">
                        <i class="fas fa-plus"></i> طلب جديد
                    </a>
                </div>
                
                <?php if (empty($recent_orders)): ?>
                    <div class="no-data">
                        <div class="no-data-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <p>لا توجد طلبات حالياً</p>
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
                            <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td><?php echo ($order['id']); ?></td>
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
                                                 class="table-image">
                                        <?php else: ?>
                                            <div class="no-image">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                        <span><?php echo htmlspecialchars($order['product_name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo number_format($order['price'], 2); ?> SAR</td>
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
                                <td><?php echo date('Y/m/d', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="view-btn" onclick="viewOrder(<?php echo $order['id']; ?>)" title="عرض التفاصيل">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($order['status'] == 'pending'): ?>
                                        <a href="cancel-order.php?id=<?php echo $order['id']; ?>" 
                                           class="cancel-btn" 
                                           onclick="return confirm('هل أنت متأكد من إلغاء هذا الطلب؟')"
                                           title="إلغاء الطلب">
                                            <i class="fas fa-times"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- المنتجات المقترحة -->
            <div class="table-container">
                <div class="table-header">
                    <h2>منتجات مميزة</h2>
                    <a href="../products.php" class="add-btn">
                        <i class="fas fa-store"></i> عرض جميع المنتجات
                    </a>
                </div>
                
                <?php if (empty($suggested_products)): ?>
                    <div class="no-data">
                        <p>لا توجد منتجات مميزة حالياً</p>
                    </div>
                <?php else: ?>
                    <div class="products-grid">
                        <?php foreach ($suggested_products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if ($product['image']): ?>
                                    <?php
                                    $image_path = $product['image'];
                                    if (strpos($image_path, 'uploads/') === 0) {
                                        $image_path = '../' . $image_path;
                                    }
                                    ?>
                                    <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                <?php else: ?>
                                    <div class="no-image">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                                
                            </div>
                            <div class="product-info">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <p class="product-price"><?php echo number_format($product['price'], 2); ?> SAR</p>
                                <div class="product-actions">
                                    <a href="../product_details.php?id=<?php echo $product['id']; ?>" 
                                       class="view-product-btn">
                                        <i class="fas fa-eye"></i> عرض
                                    </a>
                                    <a href="orders.php?product_id<?php echo $product['id']; ?>" 
                                       class="view-product-btn ">
                                        <i class="fas fa-cart-plus"></i> طلب
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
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
    .dashboard-main {
        min-height: 100vh;
        background: #f5f7fa;
    }

    [data-theme="dark"] .dashboard-main {
        background: #121212;
    }

    .dashboard-container {
        display: grid;
        grid-template-columns: 280px 1fr;
        min-height: 100vh;
    }

    /* السايدبار */
    .dashboard-sidebar {
        background: var(--white);
        padding: 1.5rem;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        position: sticky;
        top: 0;
        height: 100vh;
        overflow-y: auto;
    }

    [data-theme="dark"] .dashboard-sidebar {
        background: var(--light-color);
    }

    .user-profile {
        text-align: center;
        padding: 1.5rem 0;
        margin-bottom: 1.5rem;
        border-bottom: 2px solid var(--border-color);
    }

    .profile-image {
        width: 80px;
        height: 80px;
        margin: 0 auto 1rem;
    }

    .profile-image i {
        font-size: 4rem;
        color: var(--primary-color);
    }

    .user-profile h4 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
    }

    .user-email {
        color: var(--secondary-color);
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .user-role {
        display: inline-block;
        padding: 5px 15px;
        background: var(--primary-color);
        color: var(--white);
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .sidebar-menu {
        list-style: none;
        padding: 0;
    }

    .sidebar-menu li {
        margin-bottom: 0.5rem;
    }

    .sidebar-menu a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 15px;
        color: var(--text-color);
        text-decoration: none;
        border-radius: 8px;
        transition: var(--transition);
    }

    .sidebar-menu a:hover,
    .sidebar-menu a.active {
        background: var(--primary-color);
        color: var(--white);
    }

    .logout-btn {
        color: var(--danger-color) !important;
        background: rgba(220, 53, 69, 0.1) !important;
    }

    .logout-btn:hover {
        background: var(--danger-color) !important;
        color: var(--white) !important;
    }

    /* المحتوى الرئيسي */
    .dashboard-content {
        padding: 2rem;
        overflow-y: auto;
        max-height: 100vh;
    }

    .page-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--border-color);
    }

    .page-header h1 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .page-header p {
        color: var(--secondary-color);
        margin-bottom: 0.5rem;
    }

    .customer-badge {
        display: inline-block;
        padding: 5px 15px;
        background: linear-gradient(45deg, var(--primary-color), var(--primary-color));
        color: var(--white);
        border-radius: 20px;
        font-weight: bold;
        font-size: 0.9rem;
    }

    /* بطاقات الإحصائيات */
    .stats-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: var(--white);
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: var(--shadow);
        text-align: center;
        transition: transform 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }

    [data-theme="dark"] .stat-card {
        background: var(--light-color);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        font-size: 1.5rem;
    }

    .stat-card h3 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
        font-size: 1rem;
    }

    .stat-number {
        display: block;
        font-size: 2rem;
        font-weight: bold;
        color: var(--primary-color);
        margin: 0.5rem 0;
    }

    .stat-link {
        display: inline-block;
        margin-top: 1rem;
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s ease;
    }

    .stat-link:hover {
        color: var(--secondary-color);
        text-decoration: underline;
    }

    /* الجداول */
    .table-container {
        background: var(--white);
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: var(--shadow);
        margin-bottom: 1.5rem;
    }

    [data-theme="dark"] .table-container {
        background: var(--light-color);
    }

    .table-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .table-header h2 {
        color: var(--text-color);
        margin: 0;
    }

    .add-btn {
        background: var(--primary-color);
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

    .add-btn:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(33, 136, 56, 0.3);
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        background: var(--primary-color);
        color: var(--white);
        padding: 12px;
        text-align: center;
        font-weight: 600;
    }

    .data-table td {
        padding: 12px;
        border-bottom: 1px solid var(--border-color);
        text-align: center;
    }

    .data-table tr:hover {
        background: var(--light-color);
    }

    .product-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .table-image {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 8px;
        border: 2px solid var(--border-color);
    }

    .no-image {
        width: 50px;
        height: 50px;
        background: var(--light-color);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--secondary-color);
    }

    /* شارات الحالة */
    .status-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .status-badge.success {
        background: #d4edda;
        color: #155724;
    }

    .status-badge.info {
        background: #d1ecf1;
        color: #0c5460;
    }

    .status-badge.warning {
        background: #fff3cd;
        color: #856404;
    }

    .status-badge.danger {
        background: #f8d7da;
        color: #721c24;
    }

    .status-badge.secondary {
        background: #e2e3e5;
        color: #383d41;
    }

    /* أزرار الإجراءات */
    .action-buttons {
        display: flex;
        gap: 8px;
    }

    .action-buttons a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 35px;
        height: 35px;
        border-radius: 50%;
        text-decoration: none;
        transition: var(--transition);
    }

    .view-btn {
        background: var(--info-color);
        color: var(--white);
    }

    .cancel-btn {
        background: var(--warning-color);
        color: var(--white);
    }

    .view-btn:hover {
        background: #138496;
        transform: translateY(-2px);
    }

    .cancel-btn:hover {
        background: #e0a800;
        transform: translateY(-2px);
    }

    /* المنتجات المقترحة */
    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1.5rem;
    }

    .product-card {
        background: var(--light-color);
        border-radius: 10px;
        overflow: hidden;
        transition: var(--transition);
        border: 1px solid var(--border-color);
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }

    .product-image {
        height: 180px;
        overflow: hidden;
    }

    .product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .product-card:hover .product-image img {
        transform: scale(1.05);
    }

    .product-info {
        padding: 1.2rem;
    }

    .product-info h3 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
        font-size: 1.1rem;
        line-height: 1.4;
    }

    .product-price {
        color: var(--primary-color);
        font-weight: bold;
        font-size: 1.2rem;
        margin-bottom: 1rem;
    }

    .product-actions {
        display: flex;
        gap: 10px;
    }


    /* لا توجد بيانات */
    .no-data {
        text-align: center;
        padding: 3rem;
        color: var(--secondary-color);
    }

    .no-data-icon {
        font-size: 3rem;
        color: var(--border-color);
        margin-bottom: 1rem;
    }

    .no-data p {
        font-size: 1.2rem;
        margin-bottom: 1.5rem;
    }

    /* تصميم متجاوب */
    @media (max-width: 992px) {
        .dashboard-container {
            grid-template-columns: 1fr;
        }
        
        .dashboard-sidebar {
            position: fixed;
            width: 280px;
            left: -280px;
            transition: left 0.3s ease;
            z-index: 1000;
        }
        
        .dashboard-sidebar.active {
            left: 0;
        }
        
        .dashboard-content {
            padding: 1rem;
        }
        
        .stats-cards {
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        }
        
        .products-grid {
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        }
    }

    @media (max-width: 768px) {
        .table-header {
            flex-direction: column;
            align-items: stretch;
        }
        
        .add-btn {
            width: 100%;
            justify-content: center;
        }
        
        .data-table {
            font-size: 0.9rem;
        }
        
        .action-buttons {
            flex-direction: column;
            gap: 5px;
        }
        
        .action-buttons a {
            width: 30px;
            height: 30px;
            font-size: 0.8rem;
        }
        
        .product-actions {
            flex-direction: column;
        }
    }

    @media (max-width: 576px) {
        .stats-cards {
            grid-template-columns: 1fr;
        }
        
        .products-grid {
            grid-template-columns: 1fr;
        }
    }

    /* زر القائمة للموبايل */
    .mobile-menu-btn {
        display: none;
        background: var(--primary-color);
        color: white;
        border: none;
        padding: 10px 15px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1rem;
        margin-bottom: 1rem;
    }

    @media (max-width: 992px) {
        .mobile-menu-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
    }
    /* تصميم صورة الملف الشخصي */
    .profile-image-container {
        position: relative;
        width: 120px;
        height: 120px;
        margin: 0 auto 1rem;
    }

    .profile-image {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        overflow: hidden;
        border: 4px solid var(--primary-color);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        background: var(--light-color);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .profile-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .profile-image i {
        font-size: 5rem;
        color: var(--primary-color);
    }

    .change-photo-btn {
        position: absolute;
        bottom: 0;
        right: 0;
        width: 40px;
        height: 40px;
        background: var(--primary-color);
        color: white;
        border: 3px solid var(--card-bg);
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .change-photo-btn:hover {
        background: var(--primary-dark);
        transform: scale(1.1);
    }

    /* تصميم Modal رفع الصورة */
    .file-input-container {
        position: relative;
        margin-bottom: 1rem;
    }

    .file-input-container input[type="file"] {
        position: absolute;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
        z-index: 2;
    }

    .file-input-label {
        padding: 30px;
        background: var(--light-color);
        border: 2px dashed var(--border-color);
        border-radius: 10px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
    }

    .file-input-label:hover {
        border-color: var(--primary-color);
        background: rgba(var(--primary-color-rgb), 0.05);
    }

    .file-input-label i {
        font-size: 2.5rem;
        color: var(--primary-color);
    }

    .file-input-label span {
        color: var(--text-color);
        font-weight: 500;
    }

    .image-preview {
        margin: 1.5rem 0;
        min-height: 200px;
        border: 2px solid var(--border-color);
        border-radius: 10px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .preview-placeholder {
        padding: 2rem;
        text-align: center;
        color: var(--secondary-color);
    }

    .preview-placeholder i {
        font-size: 3rem;
        margin-bottom: 1rem;
        display: block;
    }

    #imagePreview img {
        max-width: 100%;
        max-height: 300px;
        object-fit: contain;
    }

    .photo-requirements {
        background: var(--light-color);
        padding: 1.2rem;
        border-radius: 8px;
        margin: 1.5rem 0;
        border: 1px solid var(--border-color);
    }

    .photo-requirements h4 {
        margin-bottom: 0.8rem;
        color: var(--text-color);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .photo-requirements ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .photo-requirements li {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 0.5rem;
        color: var(--text-secondary);
        font-size: 0.9rem;
    }

    .photo-requirements li i {
        color: var(--success-color);
        font-size: 0.8rem;
    }
    /* تحسينات للـ Modal */
.modal {
    display: none;
    position: fixed;
    z-index: 99999; /* تأكد أنه أعلى رقم */
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.8);
    backdrop-filter: blur(5px);
    animation: fadeIn 0.3s ease;
}

.modal-content {
    background-color: var(--card-bg);
    margin: 3% auto;
    padding: 0;
    border-radius: 15px;
    width: 90%;
    max-width: 500px;
    max-height: 85vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,0.5);
    animation: slideDown 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    border: 1px solid var(--border-color);
    position: relative;
    z-index: 100000;
}

/* إصلاح مشكلة ظهور المحتوى خلف الـ Modal */
.dashboard-container {
    position: relative;
    z-index: 1;
}

/* عندما يفتح الـ Modal، أضف class للbody */
body.modal-open {
    overflow: hidden;
    height: 100vh;
}

body.modal-open .dashboard-container {
    filter: blur(2px);
    pointer-events: none;
    user-select: none;
}
/* === تحسينات الـ Modal === */
.modal {
    display: none;
    position: fixed;
    z-index: 99999 !important;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}

.modal-content {
    background-color: #ffffff;
    margin: 5% auto;
    padding: 0;
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    animation: modalSlideDown 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    border: 1px solid #e0e0e0;
    position: relative;
}

@keyframes modalSlideDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal .close {
    position: absolute;
    right: 20px;
    top: 15px;
    font-size: 28px;
    font-weight: bold;
    color: #666;
    cursor: pointer;
    z-index: 1;
    transition: color 0.3s;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.modal .close:hover {
    color: #ff0000;
    background: rgba(0,0,0,0.05);
}

.modal-body {
    padding: 30px;
}

.modal-body h3 {
    color: #2c3e50;
    margin-bottom: 20px;
    font-size: 1.4rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* إخفاء المحتوى خلف الـ Modal */
body.modal-open {
    overflow: hidden;
}

body.modal-open .dashboard-container {
    filter: blur(3px);
    pointer-events: none;
}
</style>

<script>
    // زر القائمة للموبايل
    document.addEventListener('DOMContentLoaded', function() {
        // إنشاء زر القائمة للموبايل
        const menuBtn = document.createElement('button');
        menuBtn.className = 'mobile-menu-btn';
        menuBtn.innerHTML = '<i class="fas fa-bars"></i> القائمة';
        
        const pageHeader = document.querySelector('.page-header');
        if (pageHeader) {
            pageHeader.parentNode.insertBefore(menuBtn, pageHeader);
        }
        
        // التحكم في فتح/إغلاق القائمة
        menuBtn.addEventListener('click', function() {
            document.querySelector('.dashboard-sidebar').classList.toggle('active');
        });
        
        // إغلاق القائمة عند النقر على رابط
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    document.querySelector('.dashboard-sidebar').classList.remove('active');
                }
            });
        });
        
        // تأكيد إلغاء الطلب
        document.querySelectorAll('.cancel-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('هل أنت متأكد من إلغاء هذا الطلب؟')) {
                    e.preventDefault();
                }
            });
        });
        
        // تأثيرات الصور
        document.querySelectorAll('.table-image').forEach(img => {
            img.addEventListener('error', function() {
                this.src = '../images/default-product.jpg';
            });
        });
    });
</script>

<!-- Order Details Modal (reused by index overview) -->
<div id="orderModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeOrderModal()">&times;</span>
        <div class="modal-body" id="orderModalBody">
            <!-- سيتم ملؤه بواسطة JavaScript -->
        </div>
    </div>
</div>

<script>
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
        const modal = document.getElementById('orderModal');
        if (modal) modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('orderModal');
        if (event.target == modal) {
            closeOrderModal();
        }
    }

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

    // View order via AJAX and show modal (safe insertion)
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

                const style = document.createElement('style');
                style.textContent = `
                    .status-pending { background: #fff3cd; color: #856404; }
                    .status-processing { background: #cce5ff; color: #004085; }
                    .status-completed { background: #d4edda; color: #155724; }
                    .status-cancelled { background: #f8d7da; color: #721c24; }
                `;
                modalBody.appendChild(style);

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

    // toast animations
    (function() {
        if (!document.getElementById('toast-styles')) {
            const s = document.createElement('style');
            s.id = 'toast-styles';
            s.textContent = `
                @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
                @keyframes slideOut { from { transform: translateX(0); opacity: 1; } to { transform: translateX(100%); opacity: 0; } }
            `;
            document.head.appendChild(s);
        }
    })();
</script>

<script>
// Modal صورة الملف الشخصي
// function openPhotoModal() {
//     document.getElementById('photoModal').style.display = 'block';
//     document.body.style.overflow = 'hidden';
//     resetPhotoForm();
// }

// function closePhotoModal() {
//     document.getElementById('photoModal').style.display = 'none';
//     document.body.style.overflow = 'auto';
//     resetPhotoForm();
// }
function openPhotoModal() {
    const modal = document.getElementById('photoModal');
    modal.style.display = 'block';
    document.body.classList.add('modal-open');
    document.body.style.overflow = 'hidden';
    resetPhotoForm();
}

function closePhotoModal() {
    const modal = document.getElementById('photoModal');
    modal.style.display = 'none';
    document.body.classList.remove('modal-open');
    document.body.style.overflow = 'auto';
    resetPhotoForm();
}

function resetPhotoForm() {
    document.getElementById('photoForm').reset();
    document.getElementById('imagePreview').innerHTML = `
        <div class="preview-placeholder">
            <i class="fas fa-image"></i>
            <p>معاينة الصورة ستظهر هنا</p>
        </div>
    `;
}

// معاينة الصورة قبل الرفع
function previewImage(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('imagePreview');
    
    if (file) {
        // التحقق من حجم الملف (2MB)
        if (file.size > 2 * 1024 * 1024) {
            showToast('حجم الصورة كبير جداً (الحد الأقصى 2MB)', 'error');
            event.target.value = '';
            resetPhotoForm();
            return;
        }
        
        // التحقق من نوع الملف
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/jpg'];
        if (!allowedTypes.includes(file.type)) {
            showToast('يسمح برفع الصور فقط (JPG, PNG, GIF, WebP)', 'error');
            event.target.value = '';
            resetPhotoForm();
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `
                <div class="preview-image">
                    <img src="${e.target.result}" alt="معاينة الصورة">
                    <div class="preview-info">
                        <p><strong>الاسم:</strong> ${file.name}</p>
                        <p><strong>الحجم:</strong> ${formatBytes(file.size)}</p>
                        <p><strong>النوع:</strong> ${file.type}</p>
                    </div>
                </div>
            `;
        };
        reader.readAsDataURL(file);
    }
}

// تنسيق حجم الملف
function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

// إرسال نموذج رفع الصورة
// document.getElementById('photoForm').addEventListener('submit', function(e) {
//     e.preventDefault();
    
//     const submitBtn = document.getElementById('uploadPhotoBtn');
//     const originalText = submitBtn.innerHTML;
    
//     // تعطيل الزر
//     submitBtn.disabled = true;
//     submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الرفع...';
    
//     const formData = new FormData(this);
    
//     fetch('upload_profile.php', {
//         method: 'POST',
//         body: formData
//     })
//     .then(response => response.json())
//     .then(data => {
//         if (data.success) {
//             showToast(data.message, 'success');
            
//             // تحديث الصورة في الصفحة
//             const profileImg = document.getElementById('profileImage');
//             if (profileImg) {
//                 profileImg.src = '../' + data.image_url + '?t=' + new Date().getTime();
//             } else {
//                 // إذا كانت أيقونة، استبدلها بصورة
//                 const profileIcon = document.querySelector('.profile-image i');
//                 if (profileIcon) {
//                     profileIcon.parentElement.innerHTML = `
//                         <img src="../${data.image_url}?t=${new Date().getTime()}" 
//                              alt="${'<?php echo htmlspecialchars($user['username']); ?>'}"
//                              id="profileImage">
//                     `;
//                 }
//             }
            
//             setTimeout(() => {
//                 closePhotoModal();
//             }, 1500);
//         } else {
//             showToast(data.message, 'error');
//         }
//     })
//     .catch(error => {
//         showToast('حدث خطأ في الاتصال', 'error');
//         console.error('Error:', error);
//     })
//     .finally(() => {
//         // إعادة تمكين الزر
//         submitBtn.disabled = false;
//         submitBtn.innerHTML = originalText;
//     });
// });
// عدل دالة إرسال الصورة
document.getElementById('photoForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('uploadPhotoBtn');
    const originalText = submitBtn.innerHTML;
    const fileInput = document.getElementById('profile_photo');
    
    // التحقق من وجود ملف
    if (!fileInput.files.length) {
        showToast('يرجى اختيار صورة أولاً', 'error');
        return;
    }
    
    // تعطيل الزر
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الرفع...';
    
    try {
        const formData = new FormData(this);
        
        const response = await fetch('upload_profile.php', {
            method: 'POST',
            body: formData
        });
        
        // التحقق من أن الاستجابة JSON
        const contentType = response.headers.get("content-type");
        if (!contentType || !contentType.includes("application/json")) {
            throw new Error("استجابة غير صالحة من الخادم");
        }
        
        const data = await response.json();
        
        if (data.success) {
            showToast(data.message, 'success');
            
            // تحديث الصورة في الصفحة
            updateProfileImage(data.image_url);
            
            setTimeout(() => {
                closePhotoModal();
            }, 1500);
        } else {
            showToast(data.message, 'error');
        }
    } catch (error) {
        console.error('Upload error:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    } finally {
        // إعادة تمكين الزر
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
});

// دالة تحديث صورة الملف الشخصي
function updateProfileImage(imageUrl) {
    // تحديث الصورة في السايدبار
    const profileImage = document.querySelector('.profile-image');
    if (profileImage) {
        profileImage.innerHTML = `
            <img src="../${imageUrl}" 
                 alt="صورة الملف الشخصي"
                 id="profileImage"
                 onerror="this.onerror=null; this.src='data:image/svg+xml;utf8,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 100 100\" fill=\"%23007bff\"><circle cx=\"50\" cy=\"40\" r=\"20\"/><path d=\"M50 70c-16.5 0-30 13.5-30 30h60c0-16.5-13.5-30-30-30z\"/></svg>'">
        `;
    }
}

// إغلاق Modal عند النقر خارج
window.onclick = function(event) {
    const modal = document.getElementById('photoModal');
    if (event.target == modal) {
        closePhotoModal();
    }
}

// دالة showToast (إذا لم تكن موجودة)
function showToast(message, type = 'info') {
    // ... كود showToast الموجود لديك
}
</script>
<script>
// === وظائف الـ Modal === //
function openPhotoModal() {
    const modal = document.getElementById('photoModal');
    modal.style.display = 'block';
    document.body.classList.add('modal-open');
    setTimeout(() => {
        modal.style.opacity = '1';
    }, 10);
}

function closePhotoModal() {
    const modal = document.getElementById('photoModal');
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.style.display = 'none';
        document.body.classList.remove('modal-open');
        resetPhotoForm();
    }, 300);
}

function resetPhotoForm() {
    document.getElementById('photoForm').reset();
    document.getElementById('imagePreview').innerHTML = `
        <div class="preview-placeholder">
            <i class="fas fa-image"></i>
            <p>معاينة الصورة ستظهر هنا</p>
        </div>
    `;
}

// === معاينة الصورة === //
function previewImage(event) {
    const file = event.target.files[0];
    const preview = document.getElementById('imagePreview');
    
    if (!file) {
        resetPhotoForm();
        return;
    }
    
    // التحقق من الحجم
    if (file.size > 2 * 1024 * 1024) {
        alert('❌ حجم الصورة كبير جداً (الحد الأقصى 2MB)');
        event.target.value = '';
        resetPhotoForm();
        return;
    }
    
    // التحقق من النوع
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!allowedTypes.includes(file.type)) {
        alert('❌ يسمح برفع الصور فقط (JPG, PNG, GIF, WebP)');
        event.target.value = '';
        resetPhotoForm();
        return;
    }
    
    // عرض المعاينة
    const reader = new FileReader();
    reader.onload = function(e) {
        preview.innerHTML = `
            <div style="text-align: center;">
                <img src="${e.target.result}" alt="معاينة الصورة" 
                     style="max-width: 100%; max-height: 200px; border-radius: 8px;">
                <div style="margin-top: 10px; color: #666; font-size: 14px;">
                    <p><strong>الاسم:</strong> ${file.name}</p>
                    <p><strong>الحجم:</strong> ${(file.size / 1024 / 1024).toFixed(2)} MB</p>
                </div>
            </div>
        `;
    };
    reader.readAsDataURL(file);
}

// === إرسال النموذج === //
document.getElementById('photoForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('uploadPhotoBtn');
    const originalText = submitBtn.innerHTML;
    const fileInput = document.getElementById('profile_photo');
    
    // التحقق من وجود ملف
    if (!fileInput.files.length) {
        alert('⚠️ يرجى اختيار صورة أولاً');
        return;
    }
    
    // تعطيل الزر وإظهار التحميل
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الرفع...';
    
    try {
        const formData = new FormData(this);
        
        // إرسال الطلب
        const response = await fetch('upload_profile.php', {
            method: 'POST',
            body: formData
        });
        
        // محاولة قراءة الرد كـ JSON
        let data;
        try {
            data = await response.json();
        } catch (jsonError) {
            console.error('JSON Parse Error:', jsonError);
            throw new Error('استجابة غير صالحة من الخادم');
        }
        
        if (data.success) {
            // عرض رسالة النجاح
            alert('✅ ' + data.message);
            
            // تحديث الصورة في السايدبار
            const profileContainer = document.querySelector('.profile-image');
            if (profileContainer) {
                profileContainer.innerHTML = `
                    <img src="../${data.image_url}" 
                         alt="صورة الملف الشخصي"
                         style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                `;
            }
            
            // إغلاق الـ Modal بعد ثانيتين
            setTimeout(() => {
                closePhotoModal();
                // إعادة تحميل الصفحة لتحديث جميع البيانات
                location.reload();
            }, 2000);
            
        } else {
            alert('❌ ' + data.message);
        }
        
    } catch (error) {
        console.error('Upload Error:', error);
        alert('❌ حدث خطأ: ' + error.message);
        
    } finally {
        // إعادة تمكين الزر
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
});

// === إغلاق الـ Modal عند النقر خارج === //
window.addEventListener('click', function(event) {
    const modal = document.getElementById('photoModal');
    if (event.target === modal) {
        closePhotoModal();
    }
});

// إغلاق بـ Esc
window.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closePhotoModal();
    }
});
</script>

<?php
require_once '../includes/footer.php';
?>