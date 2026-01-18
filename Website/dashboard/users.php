<?php
require_once '../includes/config.php';

// التحقق من صلاحيات المدير فقط
if (!is_admin()) {
    $_SESSION['message'] = 'ليس لديك صلاحة للوصول إلى هذه الصفحة';
    $_SESSION['message_type'] = 'error';
    redirect('index.php');
}

$page_title = 'إدارة المستخدمين';

// جلب جميع المستخدمين
$stmt = $pdo->prepare("
    SELECT u.*, 
           (SELECT COUNT(*) FROM products WHERE created_by = u.id) as products_count
    FROM users u
    ORDER BY 
        CASE WHEN u.role = 'admin' THEN 1 ELSE 2 END,
        u.created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll();

// معالجة تغيير الدور
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    $user_id = clean_input($_POST['user_id']);
    $new_role = clean_input($_POST['role']);
    
    // الحمايات
    if ($user_id == 1) {
        $_SESSION['message'] = 'لا يمكن تغيير دور المدير الرئيسي';
        $_SESSION['message_type'] = 'error';
        redirect('users.php');
    }
    
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['message'] = 'لا يمكن تغيير دورك الخاص';
        $_SESSION['message_type'] = 'error';
        redirect('users.php');
    }
    
    $stmt = $pdo->prepare("UPDATE users SET role = ?, updated_at = NOW() WHERE id = ?");
    if ($stmt->execute([$new_role, $user_id])) {
        $_SESSION['message'] = ' تم تغيير دور المستخدم بنجاح';
        $_SESSION['message_type'] = 'success';
        redirect('users.php');
    }
}

// معالجة حذف المستخدم
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // الحمايات
    if ($user_id == 1) {
        $_SESSION['message'] = '❌ لا يمكن حذف المدير الرئيسي';
        $_SESSION['message_type'] = 'error';
        redirect('users.php');
    }
    
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['message'] = '❌ لا يمكن حذف حسابك الخاص';
        $_SESSION['message_type'] = 'error';
        redirect('users.php');
    }
    
    // حذف المستخدم
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt->execute([$user_id])) {
        $_SESSION['message'] = '✅ تم حذف المستخدم بنجاح';
        $_SESSION['message_type'] = 'success';
        redirect('users.php');
    }
}

require_once '../includes/header.php';
?>

<div class="dashboard-main">
    <div class="dashboard-container">
        <!-- الشريط الجانبي -->
        <aside class="dashboard-sidebar">
            <h3><i class="fas fa-tachometer-alt"></i> لوحة التحكم</h3>
            <ul class="sidebar-menu">
                <li><a href="index.php"><i class="fas fa-home"></i> نظرة عامة</a></li>
                <li><a href="add.php"><i class="fas fa-plus-circle"></i> إضافة منتج</a></li>
                <li><a href="manage.php"><i class="fas fa-boxes"></i> إدارة المنتجات</a></li>
                <li><a href="users.php" class="active"><i class="fas fa-users"></i> إدارة المستخدمين</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <li><a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> تسجيل الخروج</a></li>
            </ul>
        </aside>

        <div class="dashboard-content">
            <!-- رأس الصفحة -->
            <div class="page-header">
                <div class="header-title">
                    <h1><i class="fas fa-users-cog"></i> إدارة المستخدمين</h1>
                    <p>عرض وإدارة جميع المستخدمين المسجلين في النظام</p>
                </div>
                
                <!-- إحصائيات سريعة -->
                <div class="header-stats">
                    <div class="stat-card mini">
                        <div class="stat-icon" style="background: var(--primary-color);">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-label">إجمالي المستخدمين</span>
                            <span class="stat-number"><?php echo count($users); ?></span>
                        </div>
                    </div>
                    
                    <div class="stat-card mini">
                        <div class="stat-icon" style="background: var(--warning-color);">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="stat-info">
                            <span class="stat-label">المديرين</span>
                            <span class="stat-number">
                                <?php 
                                $admin_count = 0;
                                foreach ($users as $user) {
                                    if ($user['role'] === 'admin') $admin_count++;
                                }
                                echo $admin_count;
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- رسائل النظام -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['message_type']; ?>">
                    <i class="fas fa-<?php echo $_SESSION['message_type'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php 
                    echo $_SESSION['message'];
                    unset($_SESSION['message']);
                    unset($_SESSION['message_type']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- جدول المستخدمين -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-list"></i> قائمة المستخدمين</h2>
                    <div class="card-actions">
                        <span class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" id="userSearch" placeholder="بحث عن مستخدم...">
                        </span>
                    </div>
                </div>
                
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-user-slash"></i>
                            </div>
                            <h3>لا يوجد مستخدمين مسجلين</h3>
                            <p>سيظهر المستخدمون هنا عند تسجيلهم في الموقع</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table" id="usersTable">
                                <thead>
                                    <tr>
                                        <th width="50">ID</th>
                                        <th>المستخدم</th>
                                        <th>معلومات الاتصال</th>
                                        <th width="120">الدور</th>
                                        <th width="100">المنتجات</th>
                                        <th width="120">تاريخ التسجيل</th>
                                        <th width="100">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $index => $user): 
                                        $is_current_user = ($user['id'] == $_SESSION['user_id']);
                                        $is_main_admin = ($user['id'] == 1);
                                    ?>
                                    <tr class="user-row <?php echo $user['role']; ?> <?php echo $is_current_user ? 'current-user' : ''; ?>">
                                        <td class="text-center">
                                            <span class="user-number"><?php echo $index + 1; ?></span>
                                        </td>
                                        
                                        <td>
                                            <div class="user-cell">
                                                <div class="user-avatar">
                                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                </div>
                                                <div class="user-details">
                                                    <strong class="username"><?php echo htmlspecialchars($user['username']); ?></strong>
                                                    <small class="user-id">ID: <?php echo $user['id']; ?></small>
                                                    <?php if ($is_current_user): ?>
                                                        <span class="badge badge-you">أنت</span>
                                                    <?php endif; ?>
                                                    <?php if ($is_main_admin): ?>
                                                        <span class="badge badge-main-admin">رئيسي</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="contact-info">
                                                <div class="contact-item">
                                                    <i class="fas fa-envelope"></i>
                                                    <a href="mailto:<?php echo $user['email']; ?>"><?php echo $user['email']; ?></a>
                                                </div>
                                                <div class="contact-item">
                                                    <i class="fas fa-phone"></i>
                                                    <span><?php echo $user['phone'] ?: 'غير مضبوط'; ?></span>
                                                </div>
                                                <?php if ($user['age']): ?>
                                                <div class="contact-item">
                                                    <i class="fas fa-birthday-cake"></i>
                                                    <span><?php echo $user['age']; ?> سنة</span>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="role-cell">
                                                <form method="POST" class="role-form">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <select name="role" class="role-select badge badge-<?php echo $user['role']; ?>"
                                                            onchange="this.form.submit()" 
                                                            <?php echo ($is_main_admin || $is_current_user) ? 'disabled' : ''; ?>>
                                                        <option value="customer" <?php echo $user['role'] == 'customer' ? 'selected' : ''; ?>>عميل</option>
                                                        <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>مدير</option>
                                                    </select>
                                                    <input type="hidden" name="change_role" value="1">
                                                </form>
                                            </div>
                                        </td>
                                        
                                        <td class="text-center">
                                            <div class="products-cell">
                                                <span class="products-count <?php echo $user['products_count'] > 0 ? 'has-products' : ''; ?>">
                                                    <i class="fas fa-box"></i>
                                                    <?php echo $user['products_count']; ?>
                                                </span>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="date-cell">
                                                <i class="fas fa-calendar-alt"></i>
                                                <?php echo date('Y/m/d', strtotime($user['created_at'])); ?>
                                            </div>
                                        </td>
                                        
                                        <td>
                                            <div class="actions-cell">
                                                <button class="btn btn-sm btn-info" title="عرض التفاصيل"
                                                        onclick="viewUser(<?php echo $user['id']; ?>, '<?php echo $user['username']; ?>')">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <?php if (!$is_main_admin && !$is_current_user): ?>
                                                <a href="?delete=<?php echo $user['id']; ?>" 
                                                   class="btn btn-sm btn-danger" 
                                                   title="حذف المستخدم"
                                                   onclick="return confirmDelete('<?php echo htmlspecialchars($user['username']); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php else: ?>
                                                <button class="btn btn-sm btn-secondary disabled" title="لا يمكن الحذف" disabled>
                                                    <i class="fas fa-ban"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- ملخص -->
                        <div class="table-summary">
                            <div class="summary-item">
                                <span class="summary-label">إجمالي السجلات:</span>
                                <span class="summary-value"><?php echo count($users); ?></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">العرض:</span>
                                <span class="summary-value" id="visibleRows"><?php echo count($users); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- نافذة عرض تفاصيل المستخدم -->
<div class="modal" id="userModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-user-circle"></i>
                    <span id="modalTitle">تفاصيل المستخدم</span>
                </h5>
                <button type="button" class="close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- سيتم ملؤه بالجافاسكريبت -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">
                    <i class="fas fa-times"></i> إغلاق
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    /* ===== أنماط صفحة المستخدمين ===== */

    /* رأس الصفحة */
    .page-header {
        background: var(--white);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    [data-theme="dark"] .page-header {
        background: var(--light-color);
    }

    .header-title h1 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .header-title p {
        color: var(--secondary-color);
        margin: 0;
    }

    .header-stats {
        display: flex;
        gap: 1rem;
    }

    .stat-card.mini {
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.75rem 1rem;
        background: var(--light-color);
        border-radius: var(--border-radius);
        min-width: 180px;
    }

    .stat-card.mini .stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1rem;
    }

    .stat-info {
        display: flex;
        flex-direction: column;
    }

    .stat-label {
        font-size: 0.85rem;
        color: var(--secondary-color);
    }

    .stat-number {
        font-size: 1.5rem;
        font-weight: bold;
        color: var(--text-color);
    }

    /* الكارد الرئيسي */
    .card {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        margin-bottom: 2rem;
        overflow: hidden;
    }

    [data-theme="dark"] .card {
        background: var(--light-color);
    }

    .card-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .card-header h2 {
        color: var(--text-color);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.25rem;
    }

    .card-actions .search-box {
        position: relative;
        display: flex;
        align-items: center;
    }

    .card-actions .search-box i {
        position: absolute;
        right: 12px;
        color: var(--secondary-color);
    }

    .card-actions .search-box input {
        padding: 8px 35px 8px 12px;
        border: 1px solid var(--border-color);
        border-radius: 20px;
        background: var(--bg-color);
        color: var(--text-color);
        width: 250px;
        transition: var(--transition);
    }

    .card-actions .search-box input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.1);
    }

    .card-body {
        padding: 1.5rem;
    }

    /* حالة فارغة */
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--secondary-color);
    }

    .empty-icon {
        font-size: 4rem;
        color: var(--border-color);
        margin-bottom: 1rem;
    }

    .empty-state h3 {
        color: var(--text-color);
        margin-bottom: 0.5rem;
    }

    .empty-state p {
        color: var(--secondary-color);
    }

    /* جدول المستخدمين */
    .table-responsive {
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table thead {
        background: var(--primary-color);
    }

    .data-table th {
        padding: 12px 15px;
        text-align: right;
        color: var(--text-color);
        font-weight: 600;
        border: none;
    }

    .data-table tbody tr {
        border-bottom: 1px solid var(--border-color);
        transition: var(--transition);
    }

    .data-table tbody tr:hover {
        background: var(--light-color);
    }

    .data-table tbody tr.current-user {
        background: rgba(var(--primary-rgb), 0.05);
    }

    .data-table td {
        padding: 15px;
        vertical-align: middle;
    }

    /* خلية المستخدم */
    .user-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .user-avatar {
        width: 45px;
        height: 45px;
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .user-details {
        display: flex;
        flex-direction: column;
    }

    .username {
        color: var(--text-color);
        font-weight: 600;
        margin-bottom: 3px;
    }

    .user-id {
        color: var(--secondary-color);
        font-size: 0.8rem;
    }

    .badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 12px;
        font-size: 0.7rem;
        font-weight: 500;
        margin-top: 3px;
    }

    .badge-you {
        background: var(--success-color);
        color: white;
    }

    .badge-main-admin {
        background: var(--warning-color);
        color: #333;
    }

    /* معلومات الاتصال */
    .contact-info {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .contact-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.9rem;
    }

    .contact-item i {
        color: var(--secondary-color);
        width: 16px;
        text-align: center;
    }

    .contact-item a {
        color: var(--primary-color);
        text-decoration: none;
    }

    .contact-item a:hover {
        text-decoration: underline;
    }

    /* خلية الدور */
    .role-form {
        display: inline-block;
    }

    .role-select {
        padding: 5px 12px;
        border-radius: 20px;
        border: 2px solid transparent;
        background: none;
        color: inherit;
        font-weight: 500;
        cursor: pointer;
        transition: var(--transition);
        width: 100%;
        text-align: center;
    }

    .role-select:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }

    .role-select:not(:disabled):hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .badge-customer {
        background: var(--info-color);
        color: white;
    }

    .badge-admin {
        background: var(--warning-color);
        color: #333;
    }

    /* عدد المنتجات */
    .products-cell {
        text-align: center;
    }

    .products-count {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        border-radius: 20px;
        background: var(--light-color);
        color: var(--text-color);
        font-weight: 500;
    }

    .products-count.has-products {
        background: rgba(var(--success-rgb), 0.1);
        color: var(--success-color);
    }

    /* خلية التاريخ */
    .date-cell {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--text-color);
    }

    .date-cell i {
        color: var(--secondary-color);
    }

    /* خلية الإجراءات */
    .actions-cell {
        display: flex;
        gap: 5px;
        justify-content: center;
    }

    .btn {
        padding: 6px 12px;
        border-radius: var(--border-radius);
        border: none;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        font-size: 0.85rem;
    }

    .btn-sm {
        padding: 5px 10px;
        font-size: 0.8rem;
        min-width: 35px;
        height: 35px;
    }

    .btn-info {
        background: var(--info-color);
        color: white;
    }

    .btn-info:hover {
        background: #138496;
    }

    .btn-danger {
        background: var(--danger-color);
        color: white;
    }

    .btn-danger:hover {
        background: #c82333;
    }

    .btn-secondary {
        background: var(--secondary-color);
        color: white;
    }

    .btn-secondary:hover {
        background: #5a6268;
    }

    .btn:disabled, .disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* ملخص الجدول */
    .table-summary {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        border-top: 1px solid var(--border-color);
        background: var(--light-color);
        border-radius: 0 0 var(--border-radius) var(--border-radius);
    }

    .summary-item {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .summary-label {
        color: var(--secondary-color);
        font-size: 0.9rem;
    }

    .summary-value {
        color: var(--text-color);
        font-weight: 600;
    }

    /* المودال */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1050;
        justify-content: center;
        align-items: center;
    }

    .modal-dialog {
        width: 90%;
        max-width: 500px;
    }

    .modal-content {
        background: var(--white);
        border-radius: var(--border-radius);
        overflow: hidden;
        animation: modalSlide 0.3s ease;
    }

    [data-theme="dark"] .modal-content {
        background: var(--light-color);
    }

    @keyframes modalSlide {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .modal-header {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-title {
        margin: 0;
        color: var(--text-color);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .close {
        background: none;
        border: none;
        font-size: 1.5rem;
        color: var(--secondary-color);
        cursor: pointer;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: var(--transition);
    }

    .close:hover {
        background: var(--light-color);
        color: var(--danger-color);
    }

    .modal-body {
        padding: 1.5rem;
    }

    .modal-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
    }

    /* تصميم متجاوب */
    @media (max-width: 992px) {
        .page-header {
            flex-direction: column;
            align-items: stretch;
            text-align: center;
        }
        
        .header-stats {
            justify-content: center;
        }
        
        .card-header {
            flex-direction: column;
            align-items: stretch;
        }
        
        .card-actions .search-box input {
            width: 100%;
        }
        
        .stat-card.mini {
            min-width: 150px;
        }
    }

    @media (max-width: 768px) {
        .header-stats {
            flex-direction: column;
        }
        
        .data-table {
            font-size: 0.85rem;
        }
        
        .user-cell {
            flex-direction: column;
            text-align: center;
            gap: 5px;
        }
        
        .contact-item {
            justify-content: center;
        }
        
        .actions-cell {
            flex-direction: column;
        }
        
        .btn-sm {
            min-width: 30px;
            height: 30px;
        }
    }
</style>

<script>
 // بحث في الجدول
    document.getElementById('userSearch').addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('#usersTable tbody tr');
        let visibleCount = 0;
        
        rows.forEach(row => {
            const username = row.querySelector('.username').textContent.toLowerCase();
            const email = row.querySelector('.contact-item a')?.textContent.toLowerCase() || '';
            const text = username + ' ' + email;
            
            if (text.includes(searchTerm)) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        
        document.getElementById('visibleRows').textContent = visibleCount;
    });

    // تأكيد الحذف
    function confirmDelete(username) {
        return confirm(`⚠️ هل أنت متأكد من حذف المستخدم "${username}"؟\n\nسيتم حذف جميع منتجاته وحسابه نهائياً.\nهذا الإجراء لا يمكن التراجع عنه!`);
    }

    // عرض تفاصيل المستخدم
    function viewUser(userId, username) {
        // إنشاء محتوى المودال
        const modalBody = `
            <div class="user-details-modal">
                <div class="detail-section">
                    <h4><i class="fas fa-info-circle"></i> المعلومات الأساسية</h4>
                    <p>جارٍ تحميل معلومات المستخدم...</p>
                </div>
            </div>
        `;
        
        document.getElementById('modalTitle').textContent = `تفاصيل: ${username}`;
        document.getElementById('modalBody').innerHTML = modalBody;
        document.getElementById('userModal').style.display = 'flex';
        
        // يمكنك إضافة AJAX هنا لجلب بيانات أكثر تفصيلاً
    }

    // إغلاق المودال
    function closeModal() {
        document.getElementById('userModal').style.display = 'none';
    }

    // إغلاق المودال عند النقر خارج المحتوى
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('userModal');
        if (event.target === modal) {
            closeModal();
        }
    });

    // إغلاق المودال بمفتاح ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
</script>

<?php
require_once '../includes/footer.php';
?>