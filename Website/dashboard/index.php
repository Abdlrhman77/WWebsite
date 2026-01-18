<?php
require_once '../includes/config.php';

// التحقق من تسجيل الدخول
if (!is_logged_in()) {
    $_SESSION['message'] = 'يجب تسجيل الدخول أولاً';
    $_SESSION['message_type'] = 'error';
    redirect('../login.php');
}

$page_title = 'لوحة التحكم - نظرة عامة';

// جلب إحصائيات
$user_id = $_SESSION['user_id'];

// عدد المنتجات (للمستخدم العادي، فقط منتجاته)
if (is_admin()) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products");
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE created_by = ?");
    $stmt->execute([$user_id]);
}
$stmt->execute();
$total_products = $stmt->fetch()['total'];

// المنتجات في السلايدر
if (is_admin()) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as slider_count FROM products WHERE show_in_slider = 1");
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) as slider_count FROM products WHERE show_in_slider = 1 AND created_by = ?");
    $stmt->execute([$user_id]);
}
$stmt->execute();
$slider_products = $stmt->fetch()['slider_count'];

// آخر المنتجات المضافة
if (is_admin()) {
    $stmt = $pdo->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT 5");
} else {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE created_by = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
}
$stmt->execute();
$recent_products = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="dashboard-main">
    <div class="dashboard-container">
        
        <aside class="dashboard-sidebar">
            <h3>لوحة التحكم</h3>
            <ul class="sidebar-menu">
                <li><a href="index.php" class="active"><i class="fas fa-home"></i> نظرة عامة</a></li>
                <li><a href="add.php"><i class="fas fa-plus-circle"></i> إضافة منتج</a></li>
                <li><a href="manage.php"><i class="fas fa-boxes"></i> إدارة المنتجات</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> إدارة المستخدمين</a></li>
                
                <li><a href="settings.php">الإعدادات</a></li>
                <li><a href="/Website/logout.php" id="logoutButton" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
                </a></li>
            </ul>
        </aside>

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
                <h1>مرحباً، <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h1>
                <p>هذه نظرة عامة على لوحة التحكم</p>
                <?php if (is_admin()): ?>
                    <span class="admin-badge">
                        <i class="fas fa-crown"></i> مدير النظام
                    </span>
                <?php endif; ?>
            </div>

            <!-- بطاقات الإحصائيات -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <h3>إجمالي المنتجات</h3>
                    <span class="stat-number"><?php echo $total_products; ?></span>
                    <a href="manage.php" class="stat-link">عرض الكل →</a>
                </div>
                
                
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-images"></i>
        </div>
        <h3>في السلايدر</h3>
        <span class="stat-number"><?php echo $slider_products; ?></span>
        <a href="manage.php?filter=slider" class="stat-link">عرض →</a>
    </div>
                
                <?php if (is_admin()): ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>المستخدمين</h3>
                    <span class="stat-number">
                        <?php 
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
                        echo $stmt->fetch()['total'];
                        ?>
                    </span>
                    <a href="users.php" class="stat-link">إدارة →</a>
                </div>
                <?php else: ?>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-clock"></i>
                    </div>
                    <h3>عضوية منذ</h3>
                    <span class="stat-number">
                        <?php 
                        $stmt = $pdo->prepare("SELECT created_at FROM users WHERE id = ?");
                        $stmt->execute([$user_id]);
                        $user = $stmt->fetch();
                        echo date('d/m/Y', strtotime($user['created_at']));
                        ?>
                    </span>
                    <span class="stat-link">عضو نشط</span>
                </div>
                <?php endif; ?>
            </div>

            <!-- جدول آخر المنتجات -->
            <div class="table-container">
                <div class="table-header">
                    <h2>آخر المنتجات المضافة</h2>
                    <a href="add.php" class="add-btn">
                        <i class="fas fa-plus"></i> إضافة منتج جديد
                    </a>
                </div>
                
                <?php if (empty($recent_products)): ?>
                    <div class="no-data">
                        <div class="no-data-icon">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <p>لا توجد منتجات حالياً</p>
                        <a href="add.php" class="add-btn">أضف أول منتج</a>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>الصورة</th>
                                <th>الاسم</th>
                                <th>السعر</th>
                                <th>الحالة</th>
                                <th>التاريخ</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_products as $index => $product): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                               
                                <td>
    <?php 
    $display_image = get_dashboard_image($product['image'] ?? '');
    $is_base64 = strpos($product['image'] ?? '', 'data:image') === 0;
    ?>
    
    <div class="image-preview-small">
        <?php if (!empty($product['image'])): ?>
            <?php if ($is_base64): ?>
                <!-- عرض base64 مباشرة -->
                <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     class="table-image">
            <?php else: ?>
                <!-- عرض من مسار ملف -->
                <img src="<?php echo $display_image; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                     class="table-image"
                     onerror="this.onerror=null; this.src='../images/default-product.jpg';">
            <?php endif; ?>
        <?php else: ?>
            <div class="no-image">
                <i class="fas fa-image"></i>
                <span>بدون صورة</span>
            </div>
        <?php endif; ?>
    </div>
</td>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo number_format($product['price'], 2); ?> SAR</td>
                                <td>
                                    <span class="status-badge <?php echo $product['show_in_slider'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $product['show_in_slider'] ? 'في السلايدر' : 'عادي'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y/m/d', strtotime($product['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="add.php?edit=<?php echo $product['id']; ?>" 
                                           class="edit-btn" title="تعديل">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="manage.php?delete=<?php echo $product['id']; ?>" 
                                           class="delete-btn" 
                                           onclick="return confirm('هل أنت متأكد من حذف هذا المنتج؟')"
                                           title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- آخر النشاطات (للمدير) -->
            <?php if (is_admin()): ?>
            <div class="table-container" style="margin-top: 2rem;">
                <div class="table-header">
                    <h2>آخر المستخدمين المسجلين</h2>
                </div>
                <?php
                $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
                $recent_users = $stmt->fetchAll();
                ?>
                
                <?php if (empty($recent_users)): ?>
                    <div class="no-data">
                        <p>لا يوجد مستخدمين</p>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>اسم المستخدم</th>
                                <th>البريد الإلكتروني</th>
                                <th>الدور</th>
                                <th>تاريخ التسجيل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="role-badge <?php echo $user['role'] === 'admin' ? 'admin' : 'customer'; ?>">
                                        <?php echo $user['role'] === 'admin' ? 'مدير' : 'عميل'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y/m/d', strtotime($user['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <?php endif; ?>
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
        grid-template-columns: 250px 1fr;
        min-height: 100vh;
    }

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

    .dashboard-sidebar h3 {
        color: var(--primary-color);
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--border-color);
        text-align: center;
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

    .admin-badge {
        display: inline-block;
        padding: 5px 15px;
        background: linear-gradient(45deg, #ffd700, #ffed4e);
        color: #333;
        border-radius: 20px;
        font-weight: bold;
        font-size: 0.9rem;
    }

    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
        animation: slideIn 0.3s ease;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    @keyframes slideIn {
        from { transform: translateY(-10px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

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
        background: var(--primary-color);
        color: var(--white);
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
        background: var(--success-color);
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
        background: #218838;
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

    .status-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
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

    .role-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .role-badge.admin {
        background: #fff3cd;
        color: #856404;
    }

    .role-badge.customer {
        background: #d1ecf1;
        color: #0c5460;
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

    .edit-btn:hover {
        background: #138496;
        transform: translateY(-2px);
    }

    .delete-btn:hover {
        background: #c82333;
        transform: translateY(-2px);
    }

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
            width: 250px;
            left: -250px;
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
        
        // تأكيد الحذف
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('هل أنت متأكد من حذف هذا المنتج؟')) {
                    e.preventDefault();
                }
            });
        });
    });
</script>

<?php
require_once '../includes/footer.php';
?>