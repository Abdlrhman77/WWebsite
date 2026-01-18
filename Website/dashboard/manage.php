<?php
require_once '../includes/config.php';

// التحقق من صلاحيات المدير
if (!is_admin()) {
    $_SESSION['message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['message_type'] = 'error';
    redirect('../index.php');
}

$page_title = 'إدارة المنتجات';

// جلب جميع المنتجات
// $stmt = $pdo->prepare("
//     SELECT p.*, u.username as creator 
//     FROM products p 
//     LEFT JOIN users u ON p.created_by = u.id 
//     ORDER BY p.created_at DESC
// ");
// $stmt->execute();
// $products = $stmt->fetchAll();
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';

if ($filter === 'slider') {
    // فلتر لعرض المنتجات في السلايدر فقط
    $stmt = $pdo->prepare("
        SELECT p.*, u.username as creator 
        FROM products p 
        LEFT JOIN users u ON p.created_by = u.id 
        WHERE p.show_in_slider = 1
        ORDER BY p.created_at DESC
    ");
    $filter_title = "المنتجات في السلايدر";
} else {
    // عرض جميع المنتجات
    $stmt = $pdo->prepare("
        SELECT p.*, u.username as creator 
        FROM products p 
        LEFT JOIN users u ON p.created_by = u.id 
        ORDER BY p.created_at DESC
    ");
    $filter_title = "جميع المنتجات";
}

$stmt->execute();
$products = $stmt->fetchAll();
// معالجة حذف منتج
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $product_id = $_GET['delete'];
    
    // حذف المنتج
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$product_id])) {
        $_SESSION['message'] = 'تم حذف المنتج بنجاح';
        $_SESSION['message_type'] = 'success';
        redirect('manage.php');
    } else {
        $_SESSION['message'] = 'حدث خطأ أثناء حذف المنتج';
        $_SESSION['message_type'] = 'error';
    }
}

require_once '../includes/header.php';
?>

<div class="dashboard-main">
    <div class="dashboard-container">
        <!-- الشريط الجانبي -->
        <aside class="dashboard-sidebar">
            <h3>لوحة التحكم</h3>
            <ul class="sidebar-menu">
                <li><a href="index.php"><i class="fas fa-home"></i> نظرة عامة</a></li>
                <li><a href="add.php"><i class="fas fa-plus-circle"></i> إضافة منتج</a></li>
                <li><a href="manage.php" class="active"><i class="fas fa-boxes"></i> إدارة المنتجات</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> إدارة المستخدمين</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <!-- <li><a href="logout.php" id="logoutButton" class="logout-btn">تسجيل الخروج</a></li> -->
                <li><a href="/Website/logout.php" id="logoutButton" class="logout-btn">
    <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
</a></li>
            </ul>
        </aside>

        <div class="dashboard-content">
            <!-- <div class="page-header">
                <h1>إدارة المنتجات</h1>
                <p>عرض، تعديل وحذف المنتجات</p>
                <a href="add.php" class="add-btn">
                    <i class="fas fa-plus"></i> إضافة منتج جديد
                </a>
            </div> -->
<div class="page-header">
    <h1>إدارة المنتجات 
        <?php if ($filter === 'slider'): ?>
            <span class="filter-badge">
                <i class="fas fa-images"></i> في السلايدر
            </span>
        <?php endif; ?>
    </h1>
    <p>
        <?php echo $filter_title; ?>
        <?php if ($filter === 'slider'): ?>
            - <a href="manage.php" class="clear-filter">عرض الكل</a>
        <?php endif; ?>
    </p>
    <a href="add.php" class="add-btn">
        <i class="fas fa-plus"></i> إضافة منتج جديد
    </a>
</div>

            <div class="table-container">
                <?php if (empty($products)): ?>
                    <div class="no-data">
                        <p>لا توجد منتجات حالياً</p>
                        <a href="add.php" class="add-btn">أضف أول منتج</a>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الصورة</th>
                                <th>الاسم</th>
                                <th>السعر</th>
                                <th>في السلايدر</th>
                                <th>تاريخ الإضافة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $index => $product): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <!-- <td>
                                    <?php if ($product['image']): ?>
                                        <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="table-image">
                                    <?php else: ?>
                                        <span class="no-image">لا توجد صورة</span>
                                    <?php endif; ?>
                                </td> -->
                                <td>
    <?php 
    $display_image = get_dashboard_image($product['image'] ?? '');
    $is_base64 = strpos($product['image'] ?? '', 'data:image') === 0;
    ?>
    
    <?php if (!empty($product['image'])): ?>
        <?php if ($is_base64): ?>
            <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 class="table-image">
        <?php else: ?>
            <img src="<?php echo $display_image; ?>" 
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 class="table-image"
                 onerror="this.onerror=null; this.src='../images/default-product.jpg';">
        <?php endif; ?>
    <?php else: ?>
        <span class="no-image">لا توجد صورة</span>
    <?php endif; ?>
</td>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo number_format($product['price'], 2); ?> SAR</td>
                                <td>
                                    <span class="status-badge <?php echo $product['show_in_slider'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $product['show_in_slider'] ? 'نعم' : 'لا'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y/m/d', strtotime($product['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="add.php?edit=<?php echo $product['id']; ?>" 
                                           class="edit-btn" title="تعديل">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?php echo $product['id']; ?>" 
                                           class="delete-btn" 
                                           onclick="return confirm('هل أنت متأكد من حذف هذا المنتج؟')"
                                           title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <a href="../products.php?id=<?php echo $product['id']; ?>" 
                                           class="view-btn" target="_blank" title="عرض">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <!-- إحصائيات -->
                    <!-- <div class="stats-summary">
                        <div class="stat-item">
                            <span class="stat-label">إجمالي المنتجات:</span>
                            <span class="stat-value"><?php echo count($products); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">في السلايدر:</span>
                            <span class="stat-value">
                                <?php echo count(array_filter($products, function($p) { return $p['show_in_slider']; })); ?>
                            </span>
                        </div>
                    </div> -->
                    <!-- إحصائيات -->
<div class="stats-summary">
    <div class="stat-item">
        <span class="stat-label">إجمالي المنتجات:</span>
        <span class="stat-value"><?php echo count($products); ?></span>
    </div>
    <div class="stat-item">
        <span class="stat-label">في السلايدر:</span>
        <span class="stat-value">
            <?php 
            $slider_count = count(array_filter($products, function($p) { return $p['show_in_slider']; }));
            echo $slider_count;
            ?>
        </span>
    </div>
    <?php if ($filter === 'slider'): ?>
    <div class="stat-item highlight">
        <span class="stat-label">عرض:</span>
        <span class="stat-value">المنتجات في السلايدر فقط</span>
    </div>
    <?php endif; ?>
</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    .table-container {
        background: var(--white);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        box-shadow: var(--shadow);
    }

    [data-theme="dark"] .table-container {
        background: var(--light-color);
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1.5rem;
    }

    .data-table th {
        background: var(--primary-color);
        color: var(--white);
        padding: 12px;
        text-align: right;
        font-weight: 600;
    }

    .data-table td {
        padding: 12px;
        border-bottom: 1px solid var(--border-color);
        text-align: right;
    }

    .data-table tr:hover {
        background: var(--light-color);
    }

    .table-image {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 50%;
        border: 2px solid var(--border-color);
    }

    .no-image {
        color: var(--secondary-color);
        font-size: 0.9rem;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .status-badge.active {
        background: #d4edda;
        color: #155724;
    }

    .status-badge.inactive {
        background: #f8d7da;
        color: #721c24;
    }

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

    .edit-btn {
        background: var(--info-color);
        color: var(--white);
    }

    .delete-btn {
        background: var(--danger-color);
        color: var(--white);
    }

    .view-btn {
        background: var(--success-color);
        color: var(--white);
    }

    .edit-btn:hover {
        background: #138496;
        transform: translateY(-2px);
    }

    .delete-btn:hover {
        background: #c82333;
        transform: translateY(-2px);
    }

    .view-btn:hover {
        background: #218838;
        transform: translateY(-2px);
    }

    .stats-summary {
        display: flex;
        gap: 2rem;
        padding: 1rem;
        background: var(--light-color);
        border-radius: var(--border-radius);
        border: 1px solid var(--border-color);
    }

    .stat-item {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .stat-label {
        font-size: 0.9rem;
        color: var(--secondary-color);
        margin-bottom: 5px;
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: bold;
        color: var(--primary-color);
    }

    .no-data {
        text-align: center;
        padding: 3rem;
        color: var(--secondary-color);
    }

    .no-data p {
        font-size: 1.2rem;
        margin-bottom: 1.5rem;
    }
    /* أنماط الفلتر */
    .filter-badge {
        display: inline-block;
        padding: 4px 12px;
        background: linear-gradient(45deg, #ff9a00, #ff6a00);
        color: white;
        border-radius: 20px;
        font-size: 0.9rem;
        margin-right: 10px;
        vertical-align: middle;
    }

    .filter-badge i {
        margin-left: 5px;
    }

    .clear-filter {
        color: var(--primary-color);
        text-decoration: none;
        padding: 3px 8px;
        border-radius: 4px;
        background: rgba(var(--primary-rgb), 0.1);
        transition: var(--transition);
    }

    .clear-filter:hover {
        background: var(--primary-color);
        color: white;
        text-decoration: none;
    }
    .stats-summary .highlight {
    background: rgba(255, 154, 0, 0.1);
    padding: 5px 15px;
    border-radius: 8px;
    border: 1px solid rgba(255, 154, 0, 0.3);
    }
</style>

<?php
require_once '../includes/footer.php';
?>