<?php
require_once '../includes/config.php';
require_once '../includes/settings_functions.php';

// التحقق من صلاحيات المدير
if (!is_admin()) {
    $_SESSION['message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['message_type'] = 'error';
    redirect('../index.php');
}

$page_title = 'إدارة الإعدادات';

// معالجة حفظ الإعدادات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saved_count = 0;
    
    // حفظ الإعدادات العامة
    if (isset($_POST['site_name'])) {
        save_setting('site_name', $_POST['site_name'], 'string', 'general', 'اسم الموقع');
        $saved_count++;
    }
    
    if (isset($_POST['site_email'])) {
        save_setting('site_email', $_POST['site_email'], 'string', 'general', 'البريد الإلكتروني للموقع');
        $saved_count++;
    }
    
    // حفظ إعدادات المظهر
    if (isset($_POST['primary_color'])) {
        save_setting('primary_color', $_POST['primary_color'], 'string', 'appearance', 'اللون الأساسي');
        $saved_count++;
    }
    
    if (isset($_POST['theme'])) {
        save_setting('theme', $_POST['theme'], 'string', 'appearance', 'السمة');
        $saved_count++;
    }
    
    // حفظ إعدادات الميزات
    if (isset($_POST['enable_slider'])) {
        save_setting('enable_slider', $_POST['enable_slider'], 'boolean', 'features', 'تفعيل السلايدر');
        $saved_count++;
    }
    
    if (isset($_POST['slider_interval'])) {
        save_setting('slider_interval', $_POST['slider_interval'], 'number', 'features', 'فترة التبديل بالسلايدر');
        $saved_count++;
    }
    
    // حفظ إعدادات الاتصال
    if (isset($_POST['contact_phone'])) {
        save_setting('contact_phone', $_POST['contact_phone'], 'string', 'contact', 'رقم الهاتف للتواصل');
        $saved_count++;
    }
    
    if (isset($_POST['contact_address'])) {
        save_setting('contact_address', $_POST['contact_address'], 'string', 'contact', 'العنوان');
        $saved_count++;
    }
    
    if ($saved_count > 0) {
        // تحديث الإعدادات في الجلسة
        $_SESSION['site_name'] = $_POST['site_name'] ?? $_SESSION['site_name'];
        $_SESSION['primary_color'] = $_POST['primary_color'] ?? $_SESSION['primary_color'];
        $_SESSION['theme'] = $_POST['theme'] ?? $_SESSION['theme'];
        
        $_SESSION['message'] = "تم حفظ $saved_count إعداد بنجاح";
        $_SESSION['message_type'] = 'success';
        
        // إعادة تحميل الصفحة لتطبيق التغييرات
        redirect('settings.php');
    }
}

// جلب جميع الإعدادات
$general_settings = get_settings_by_category('general');
$appearance_settings = get_settings_by_category('appearance');
$feature_settings = get_settings_by_category('features');
$contact_settings = get_settings_by_category('contact');

require_once '../includes/header.php';
?>

<div class="dashboard-main">
    <div class="dashboard-container">
        <!-- الشريط الجانبي (نفس الموجود) -->
        <aside class="dashboard-sidebar">
            <h3>لوحة التحكم</h3>
            <ul class="sidebar-menu">
                <!-- <li><a href="./index.php">نظرة عامة</a></li> -->
                <li><a href="./index.php"><i class="fas fa-home"></i> نظرة عامة</a></li>

                <li><a href="./add.php"><i class="fas fa-plus-circle"></i> إضافة بيانات</a></li>
                <li><a href="./manage.php"><i class="fas fa-boxes"></i> إدارة المنتجات</a></li>
                <li><a href="./users.php"><i class="fas fa-users"></i> إدارة المستخدمين</a></li>
                <li><a href="./settings.php" class="active"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <li><a href="/Website/logout.php" id="logoutButton" class="logout-btn">
    <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
</a></li>

                <!-- <li><a href="./logout.php" id="logoutButton" class="logout-btn">تسجيل الخروج</a></li> -->
            </ul>
        </aside>

        <div class="dashboard-content">
            <div class="page-header">
                <h1>إدارة الإعدادات</h1>
                <p>تخصيص إعدادات الموقع والمظهر</p>
            </div>

            <form method="POST" class="settings-form">
                <!-- الإعدادات العامة -->
                <div class="settings-section">
                    <h2><i class="fas fa-cog"></i> الإعدادات العامة</h2>
                    
                    <div class="form-group">
                        <label for="site_name">اسم الموقع</label>
                        <input type="text" id="site_name" name="site_name" 
                               value="<?php echo htmlspecialchars(get_setting('site_name', 'موقعي')); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_email">البريد الإلكتروني للموقع</label>
                        <input type="email" id="site_email" name="site_email" 
                               value="<?php echo htmlspecialchars(get_setting('site_email', 'info@website.com')); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="allow_registration">السماح بالتسجيل</label>
                        <select id="allow_registration" name="allow_registration">
                            <option value="1" <?php echo get_setting('allow_registration', 1) ? 'selected' : ''; ?>>مفعل</option>
                            <option value="0" <?php echo !get_setting('allow_registration', 1) ? 'selected' : ''; ?>>معطل</option>
                        </select>
                    </div>
                </div>

                <!-- إعدادات المظهر -->
                <div class="settings-section">
                    <h2><i class="fas fa-paint-brush"></i> إعدادات المظهر</h2>
                    
                    <div class="form-group">
                        <label for="primary_color">اللون الأساسي</label>
                        <input type="color" id="primary_color" name="primary_color" 
                               value="<?php echo htmlspecialchars(get_setting('primary_color', '#007bff')); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="theme">السمة</label>
                        <select id="theme" name="theme">
                            <option value="light" <?php echo get_setting('theme', 'light') == 'light' ? 'selected' : ''; ?>>فاتح</option>
                            <option value="dark" <?php echo get_setting('theme', 'light') == 'dark' ? 'selected' : ''; ?>>داكن</option>
                        </select>
                    </div>
                </div>

                <!-- إعدادات الميزات -->
                <div class="settings-section">
                    <h2><i class="fas fa-sliders-h"></i> إعدادات الميزات</h2>
                    
                    <div class="form-group">
                        <label for="enable_slider">تفعيل السلايدر</label>
                        <select id="enable_slider" name="enable_slider">
                            <option value="1" <?php echo get_setting('enable_slider', 1) ? 'selected' : ''; ?>>مفعل</option>
                            <option value="0" <?php echo !get_setting('enable_slider', 1) ? 'selected' : ''; ?>>معطل</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="slider_interval">فترة التبديل بالسلايدر (ميلي ثانية)</label>
                        <input type="number" id="slider_interval" name="slider_interval" min="1000" max="10000" step="1000"
                               value="<?php echo htmlspecialchars(get_setting('slider_interval', 5000)); ?>">
                    </div>
                </div>

                <!-- إعدادات الاتصال -->
                <div class="settings-section">
                    <h2><i class="fas fa-address-book"></i> إعدادات الاتصال</h2>
                    
                    <div class="form-group">
                        <label for="contact_phone">رقم الهاتف</label>
                        <input type="text" id="contact_phone" name="contact_phone" 
                               pattern="(70|71|73|77|78)[0-9]{7}"
                               title="9 أرقام، يبدأ بـ 70, 71, 73, 77 أو 78"
                               value="<?php echo htmlspecialchars(get_setting('contact_phone', '701234567')); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="contact_address">العنوان</label>
                        <textarea id="contact_address" name="contact_address" rows="3"><?php echo htmlspecialchars(get_setting('contact_address', 'اليمن صنعاء شارع الستين')); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="working_hours">ساعات العمل</label>
                        <input type="text" id="working_hours" name="working_hours" 
                               value="<?php echo htmlspecialchars(get_setting('working_hours', 'الأحد - الخميس: 9:00 ص - 6:00 م')); ?>">
                    </div>
                </div>

                <!-- أزرار الحفظ -->
                <div class="form-actions">
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-save"></i> حفظ جميع الإعدادات
                    </button>
                    <button type="reset" class="cancel-btn">
                        <i class="fas fa-undo"></i> إعادة تعيين
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .settings-form {
        max-width: 800px;
        margin: 0 auto;
    }

    .settings-section {
        background: var(--white);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow);
    }

    [data-theme="dark"] .settings-section {
        background: var(--light-color);
    }

    .settings-section h2 {
        color: var(--primary-color);
        margin-bottom: 1.5rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: var(--text-color);
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 10px 12px;
        border: 2px solid var(--border-color);
        border-radius: var(--border-radius);
        background: var(--bg-color);
        color: var(--text-color);
        font-size: 1rem;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(var(--primary-color-rgb), 0.1);
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        justify-content: center;
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 2px solid var(--border-color);
    }

    .submit-btn, .cancel-btn {
        padding: 12px 30px;
        border: none;
        border-radius: var(--border-radius);
        font-size: 1rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: var(--transition);
    }

    .submit-btn {
        background: var(--success-color);
        color: var(--white);
    }

    .cancel-btn {
        background: var(--secondary-color);
        color: var(--white);
    }

    .submit-btn:hover {
        background: #218838;
        transform: translateY(-2px);
    }

    .cancel-btn:hover {
        background: #5a6268;
        transform: translateY(-2px);
    }

    .hint {
        display: block;
        font-size: 0.85rem;
        color: var(--secondary-color);
        margin-top: 5px;
    }
</style>

<script>
// تحديث الاسم في الهيدر فوراً
document.getElementById('site_name')?.addEventListener('input', function(e) {
    const siteTitle = document.querySelector('.nav-logo h2');
    if (siteTitle) {
        siteTitle.textContent = e.target.value || 'موقعي';
    }
});

// تحديث اللون فوراً
document.getElementById('primary_color')?.addEventListener('input', function(e) {
    document.documentElement.style.setProperty('--primary-color', e.target.value);
});

// التحقق من رقم الهاتف
document.getElementById('contact_phone')?.addEventListener('blur', function() {
    const phone = this.value;
    const phonePattern = /^(70|71|73|77|78)[0-9]{7}$/;
    
    if (phone && !phonePattern.test(phone)) {
        this.style.borderColor = 'var(--danger-color)';
        alert('رقم الهاتف يجب أن:\n1. يبدأ بـ 70, 71, 73, 77 أو 78\n2. يكون 9 أرقام فقط');
    } else {
        this.style.borderColor = 'var(--success-color)';
    }
});
</script>

<?php
require_once '../includes/footer.php';
?>