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

$page_title = 'إعدادات الحساب';
$user_id = $_SESSION['user_id'];

// جلب معلومات المستخدم
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// جلب عدد الطلبات
$stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
$stmt->execute([$user_id]);
$order_count = $stmt->fetch()['order_count'];

$success = '';
$error = '';

// معالجة تحديث المعلومات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $email = clean_input($_POST['email']);
        $phone = clean_input($_POST['phone']);
        
        $errors = [];
        
        // التحقق من البريد الإلكتروني
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'البريد الإلكتروني غير صالح';
        }
        
        // التحقق من رقم الهاتف
        if (!preg_match('/^(70|71|73|77|78)[0-9]{7}$/', $phone)) {
            $errors[] = 'رقم الهاتف يجب أن يكون 9 أرقام ويبدأ بـ 70, 71, 73, 77 أو 78';
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET email = ?, phone = ? WHERE id = ?");
                $stmt->execute([$email, $phone, $user_id]);
                
                $_SESSION['user_email'] = $email;
                $success = 'تم تحديث معلومات الحساب بنجاح';
                
                // تحديث بيانات المستخدم بعد التعديل
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            } catch (PDOException $e) {
                $error = 'حدث خطأ في تحديث المعلومات: ' . $e->getMessage();
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errors = [];
        
        // التحقق من كلمة المرور الحالية
        if (!password_verify($current_password, $user['password'])) {
            $errors[] = 'كلمة المرور الحالية غير صحيحة';
        }
        
        // التحقق من كلمة المرور الجديدة
        if (strlen($new_password) < 6) {
            $errors[] = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل';
        }
        
        if (!preg_match('/[A-Z]/', $new_password)) {
            $errors[] = 'كلمة المرور الجديدة يجب أن تحتوي على حرف إنجليزي كبير على الأقل';
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'كلمتا المرور غير متطابقتين';
        }
        
        if (empty($errors)) {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                
                $success = 'تم تغيير كلمة المرور بنجاح';
            } catch (PDOException $e) {
                $error = 'حدث خطأ في تغيير كلمة المرور: ' . $e->getMessage();
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
}

require_once '../includes/header.php';
?>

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
                <li><a href="orders.php"><i class="fas fa-shopping-bag"></i> طلباتي</a></li>
                <li><a href="profile.php" class="active"><i class="fas fa-user-cog"></i> إعدادات الحساب</a></li>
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
                <h1>إعدادات الحساب <i class="fas fa-cog"></i></h1>
                <p>إدارة وتحديث معلومات حسابك الشخصي</p>
            </div>

            <!-- عرض رسائل النجاح والخطأ -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- بطاقات الإحصائيات -->
            <div class="profile-stats">
                <div class="profile-stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="stat-content">
                        <h3>معلومات العضوية</h3>
                        <p>عميل منذ <?php echo date('Y/m/d', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
                
                <div class="profile-stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-content">
                        <h3>الطلبات</h3>
                        <p><?php echo $order_count; ?> طلب</p>
                    </div>
                </div>
                
                <div class="profile-stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-content">
                        <h3>البريد الإلكتروني</h3>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                </div>
                
                <div class="profile-stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="stat-content">
                        <h3>رقم الهاتف</h3>
                        <p><?php echo htmlspecialchars($user['phone'] ?? 'لم يتم إضافته'); ?></p>
                    </div>
                </div>
            </div>

            <!-- تحديث المعلومات الشخصية -->
            <div class="table-container">
                <div class="table-header">
                    <h2><i class="fas fa-user-edit"></i> تحديث المعلومات الشخصية</h2>
                </div>
                
                <form method="POST" class="settings-form">
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="username" class="form-label">
                                <i class="fas fa-user-tag"></i> اسم المستخدم
                            </label>
                            <div class="input-with-icon">
                                <input type="text" id="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" 
                                       class="form-control" disabled>
                                <i class="fas fa-user input-icon"></i>
                            </div>
                            <small class="form-text">لا يمكن تغيير اسم المستخدم</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope"></i> البريد الإلكتروني *
                            </label>
                            <div class="input-with-icon">
                                <input type="email" id="email" name="email" required
                                       value="<?php echo htmlspecialchars($user['email']); ?>"
                                       class="form-control"
                                       pattern="[a-zA-Z][a-zA-Z0-9._%+-]*@[a-zA-Z0-9.-]+\.(com|net|org|edu|gov)"
                                       title="يبدأ بحرف إنجليزي، يحتوي @، ينتهي بـ .com أو .net ...">
                                <i class="fas fa-at input-icon"></i>
                            </div>
                            <small class="form-text">مثال: user@example.com</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="form-label">
                            <i class="fas fa-phone"></i> رقم الهاتف *
                        </label>
                        <div class="input-with-icon">
                            <input type="text" id="phone" name="phone" required
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                   class="form-control"
                                   pattern="(70|71|73|77|78)[0-9]{7}"
                                   title="9 أرقام، يبدأ بـ 70, 71, 73, 77 أو 78"
                                   placeholder="أدخل رقم هاتفك">
                            <i class="fas fa-mobile-alt input-icon"></i>
                        </div>
                        <small class="form-text">مثال: 701234567</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-save"></i> حفظ التغييرات
                        </button>
                    </div>
                </form>
            </div>

            <!-- تغيير كلمة المرور -->
            <div class="table-container">
                <div class="table-header">
                    <h2><i class="fas fa-key"></i> تغيير كلمة المرور</h2>
                </div>
                
                <form method="POST" class="settings-form">
                    <input type="hidden" name="change_password" value="1">
                    
                    <div class="form-group">
                        <label for="current_password" class="form-label">
                            <i class="fas fa-lock"></i> كلمة المرور الحالية *
                        </label>
                        <div class="input-with-icon">
                            <input type="password" id="current_password" name="current_password" 
                                   required class="form-control password-field"
                                   placeholder="أدخل كلمة المرور الحالية">
                            <i class="fas fa-key input-icon"></i>
                            <button type="button" class="password-toggle" data-target="current_password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="new_password" class="form-label">
                                <i class="fas fa-lock"></i> كلمة المرور الجديدة *
                            </label>
                            <div class="input-with-icon">
                                <input type="password" id="new_password" name="new_password" 
                                       required class="form-control password-field"
                                       pattern="(?=.*[A-Z]).{6,}"
                                       title="6 أحرف على الأقل مع حرف كبير واحد"
                                       placeholder="أدخل كلمة المرور الجديدة">
                                <i class="fas fa-key input-icon"></i>
                                <button type="button" class="password-toggle" data-target="new_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small class="form-text">6 أحرف على الأقل، تحتوي حرف إنجليزي كبير واحد على الأقل</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">
                                <i class="fas fa-lock"></i> تأكيد كلمة المرور *
                            </label>
                            <div class="input-with-icon">
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       required class="form-control password-field"
                                       placeholder="أعد إدخال كلمة المرور الجديدة">
                                <i class="fas fa-key input-icon"></i>
                                <button type="button" class="password-toggle" data-target="confirm_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="password-strength">
                        <div class="strength-title">قوة كلمة المرور:</div>
                        <div class="strength-meter">
                            <div class="strength-bar"></div>
                        </div>
                        <div class="strength-text">ضعيفة</div>
                    </div>
                    
                    <div class="password-requirements">
                        <h4>متطلبات كلمة المرور:</h4>
                        <ul>
                            <li><i class="fas fa-check-circle"></i> 6 أحرف على الأقل</li>
                            <li><i class="fas fa-check-circle"></i> حرف إنجليزي كبير واحد على الأقل</li>
                            <li><i class="fas fa-check-circle"></i> يجب أن تتطابق كلمتا المرور</li>
                        </ul>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-key"></i> تغيير كلمة المرور
                        </button>
                    </div>
                </form>
            </div>

            <!-- معلومات الحساب الإضافية -->
            <div class="table-container">
                <div class="table-header">
                    <h2><i class="fas fa-info-circle"></i> معلومات الحساب</h2>
                </div>
                
                <div class="account-info-grid">
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="info-content">
                            <h3>تاريخ الإنشاء</h3>
                            <p><?php echo date('Y/m/d - H:i', strtotime($user['created_at'])); ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <div class="info-content">
                            <h3>آخر تحديث</h3>
                            <p><?php echo date('Y/m/d - H:i', strtotime($user['updated_at'])); ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="info-content">
                            <h3>عدد الطلبات</h3>
                            <p><?php echo $order_count; ?> طلب</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="info-content">
                            <h3>نوع الحساب</h3>
                            <p><span class="role-badge">عميل</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* تحسينات عامة */
    .dashboard-main {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    .page-header h1 {
        display: flex;
        align-items: center;
        gap: 10px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* بطاقات الإحصائيات الشخصية */
    .profile-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .profile-stat-card {
        background: var(--white);
        border-radius: 12px;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: var(--shadow);
        transition: transform 0.3s ease;
        border-left: 5px solid var(--primary-color);
    }

    .profile-stat-card:hover {
        transform: translateY(-5px);
    }

    [data-theme="dark"] .profile-stat-card {
        background: var(--light-color);
    }

    .profile-stat-card .stat-icon {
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

    .stat-content h3 {
        font-size: 1rem;
        color: var(--text-color);
        margin-bottom: 0.3rem;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .stat-content p {
        font-size: 0.9rem;
        color: var(--secondary-color);
        margin: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* نماذج الإعدادات */
    .settings-form {
        padding: 1rem 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: var(--text-color);
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .input-with-icon {
        position: relative;
        display: flex;
        align-items: center;
    }

    .input-with-icon .input-icon {
        position: absolute;
        left: 15px;
        color: var(--secondary-color);
        z-index: 1;
        font-size: 1.1rem;
    }

    .form-control {
        width: 100%;
        padding: 12px 15px 12px 45px; /* مساحة أكبر للجانب الأيسر */
        border: 2px solid var(--border-color);
        border-radius: 8px;
        font-size: 1rem;
        background: var(--bg-color);
        color: var(--text-color);
        transition: var(--transition);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.1);
    }

    .form-control:disabled {
        background: var(--light-color);
        cursor: not-allowed;
    }

    .form-text {
        display: block;
        margin-top: 5px;
        font-size: 0.85rem;
        color: var(--secondary-color);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* زر إظهار/إخفاء كلمة المرور */
    .password-toggle {
        position: absolute;
        right: 15px;
        background: none;
        border: none;
        color: var(--secondary-color);
        cursor: pointer;
        z-index: 2;
        font-size: 1.1rem;
        padding: 5px;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 4px;
        transition: var(--transition);
    }

    .password-toggle:hover {
        color: var(--primary-color);
        background: var(--light-color);
    }

    .password-field {
        padding-right: 50px !important; /* مساحة للزر على اليمين */
    }

    /* مؤشر قوة كلمة المرور */
    .password-strength {
        background: var(--light-color);
        border-radius: 8px;
        padding: 1rem;
        margin: 1.5rem 0;
        border: 1px solid var(--border-color);
    }

    .strength-title {
        font-weight: 500;
        color: var(--text-color);
        margin-bottom: 0.5rem;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .strength-meter {
        height: 8px;
        background: var(--border-color);
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: 0.5rem;
    }

    .strength-bar {
        height: 100%;
        width: 0%;
        background: var(--danger-color);
        border-radius: 4px;
        transition: width 0.3s ease, background 0.3s ease;
    }

    .strength-text {
        font-size: 0.9rem;
        color: var(--secondary-color);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* متطلبات كلمة المرور */
    .password-requirements {
        background: var(--light-color);
        border-radius: 8px;
        padding: 1.5rem;
        margin: 1.5rem 0;
        border: 1px solid var(--border-color);
    }

    .password-requirements h4 {
        color: var(--text-color);
        margin-bottom: 1rem;
        font-size: 1rem;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .password-requirements ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .password-requirements li {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 0.8rem;
        color: var(--text-color);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .password-requirements li i {
        color: var(--success-color);
        font-size: 0.9rem;
    }

    /* أزرار التقديم */
    .form-actions {
        display: flex;
        justify-content: flex-end;
        padding-top: 1.5rem;
        border-top: 1px solid var(--border-color);
    }

    .submit-btn {
        background: var(--primary-color);
        color: var(--white);
        padding: 12px 30px;
        border-radius: 8px;
        border: none;
        font-size: 1rem;
        font-weight: 500;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: var(--transition);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .submit-btn:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(var(--primary-rgb), 0.3);
    }

    /* معلومات الحساب الإضافية */
    .account-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        padding: 1rem 0;
    }

    .info-item {
        background: var(--light-color);
        border-radius: 12px;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        border: 1px solid var(--border-color);
        transition: var(--transition);
    }

    .info-item:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .info-icon {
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

    .info-content h3 {
        font-size: 0.9rem;
        color: var(--secondary-color);
        margin-bottom: 0.3rem;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .info-content p {
        font-size: 1rem;
        color: var(--text-color);
        margin: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .role-badge {
        display: inline-block;
        padding: 5px 15px;
        background: var(--success-color);
        color: var(--white);
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* تحسينات للخطوط في جميع أنحاء الصفحة */
    h1, h2, h3, h4, h5, h6 {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    p, span, div, label, input, button, select, textarea {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* تصميم متجاوب */
    @media (max-width: 992px) {
        .profile-stats {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .account-info-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .form-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .profile-stats {
            grid-template-columns: 1fr;
        }
        
        .account-info-grid {
            grid-template-columns: 1fr;
        }
        
        .form-actions {
            justify-content: center;
        }
        
        .submit-btn {
            width: 100%;
            justify-content: center;
        }
    }

    @media (max-width: 576px) {
        .profile-stat-card {
            flex-direction: column;
            text-align: center;
        }
        
        .info-item {
            flex-direction: column;
            text-align: center;
        }
        
        .input-with-icon .input-icon {
            left: 10px;
        }
        
        .form-control {
            padding: 10px 10px 10px 40px;
        }
        
        .password-field {
            padding-right: 45px !important;
        }
        
        .password-toggle {
            right: 10px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // تغيير الخط العام للصفحة
        document.body.style.fontFamily = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
        
        // مؤشر قوة كلمة المرور
        const passwordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const strengthBar = document.querySelector('.strength-bar');
        const strengthText = document.querySelector('.strength-text');
        
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                updatePasswordStrength(this.value);
            });
            
            // تشغيل المؤشر عند التحميل إذا كان هناك نص
            if (passwordInput.value) {
                updatePasswordStrength(passwordInput.value);
            }
        }
        
        function updatePasswordStrength(password) {
            let strength = 0;
            
            // طول كلمة المرور
            if (password.length >= 6) strength += 25;
            if (password.length >= 8) strength += 10;
            if (password.length >= 12) strength += 15;
            
            // أحرف متنوعة
            if (/[A-Z]/.test(password)) strength += 20;
            if (/[a-z]/.test(password)) strength += 10;
            if (/[0-9]/.test(password)) strength += 20;
            if (/[^A-Za-z0-9]/.test(password)) strength += 10;
            
            // تحديث العرض
            strengthBar.style.width = Math.min(strength, 100) + '%';
            
            // تحديث اللون والنص
            let color, text;
            if (strength < 40) {
                color = '#dc3545'; // أحمر
                text = 'ضعيفة';
            } else if (strength < 70) {
                color = '#ffc107'; // أصفر
                text = 'متوسطة';
            } else {
                color = '#28a745'; // أخضر
                text = 'قوية';
            }
            
            strengthBar.style.background = color;
            strengthText.textContent = text;
            strengthText.style.color = color;
        }
        
        // التحقق من تطابق كلمتي المرور
        if (confirmPasswordInput && passwordInput) {
            confirmPasswordInput.addEventListener('input', function() {
                const password = passwordInput.value;
                const confirm = this.value;
                
                if (confirm && password !== confirm) {
                    this.style.borderColor = '#dc3545';
                    showPasswordMismatch();
                } else if (confirm) {
                    this.style.borderColor = '#28a745';
                } else {
                    this.style.borderColor = '';
                }
            });
        }
        
        function showPasswordMismatch() {
            // إظهار رسالة تنبيه إذا أردت
        }
        
        // تنسيق رقم الهاتف
        const phoneInput = document.getElementById('phone');
        if (phoneInput) {
            phoneInput.addEventListener('input', function() {
                let value = this.value.replace(/\D/g, '');
                if (value.length > 9) value = value.substring(0, 9);
                
                // إضافة فواصل
                if (value.length > 3) {
                    value = value.replace(/(\d{2})(\d{3})(\d{4})/, '$1-$2-$3');
                }
                
                this.value = value;
            });
        }
        
        // زر إظهار/إخفاء كلمة المرور
        const passwordToggles = document.querySelectorAll('.password-toggle');
        passwordToggles.forEach(toggle => {
            toggle.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const passwordField = document.getElementById(targetId);
                
                if (passwordField) {
                    const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordField.setAttribute('type', type);
                    
                    const icon = this.querySelector('i');
                    if (icon) {
                        icon.className = type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
                    }
                }
            });
        });
        
        // تأكيد قبل التقديم
        const forms = document.querySelectorAll('.settings-form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                // إضافة أي تحقق إضافي هنا
                console.log('تم إرسال النموذج');
                
                // التحقق من تطابق كلمتي المرور في نموذج تغيير كلمة المرور
                if (form.querySelector('input[name="change_password"]')) {
                    const newPass = document.getElementById('new_password').value;
                    const confirmPass = document.getElementById('confirm_password').value;
                    
                    if (newPass !== confirmPass) {
                        e.preventDefault();
                        alert('كلمتا المرور غير متطابقتين. الرجاء التأكد من تطابق كلمتي المرور.');
                        return false;
                    }
                }
            });
        });
        
        // تحسين تجربة المستخدم: إضافة تأثيرات للتركيز
        const formInputs = document.querySelectorAll('.form-control');
        formInputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
        });
        
        // إضافة CSS للتركيز
        const style = document.createElement('style');
        style.textContent = `
            .input-with-icon.focused .input-icon {
                color: var(--primary-color);
            }
            
            .input-with-icon.focused .form-control {
                border-color: var(--primary-color);
            }
        `;
        document.head.appendChild(style);
    });
</script>

<?php
require_once '../includes/footer.php';
?>