<?php
require_once 'includes/config.php';


$page_title = 'تسجيل الدخول - إنشاء حساب';


if (is_logged_in()) {
    redirect(is_admin() ? 'dashboard/index.php' : 'index.php');
}

$error = '';
$success = '';



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    
    
    if (empty($username) || empty($password)) {
        $error = 'جميع الحقول مطلوبة';
    } else {
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        // *** التصحيح هنا: التحقق من وجود المستخدم أولاً ***
        if ($user) {
            
            if (password_verify($password, $user['password'])) {
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_email'] = $user['email'];
                
                
                if ($user['role'] === 'admin') {
                    $_SESSION['message'] = 'مرحباً يا مدير!';
                    $_SESSION['message_type'] = 'success';
                    redirect('dashboard/index.php');
                } else {
                    $_SESSION['message'] = 'مرحباً بك ' . $user['username'];
                    $_SESSION['message_type'] = 'success';
                    redirect('index.php');
                }
            } else {
                $error = 'كلمة المرور غير صحيحة';
            }
        } else {
            $error = 'اسم المستخدم أو البريد الإلكتروني غير موجود';
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = clean_input($_POST['reg_username']);
    $email = clean_input($_POST['reg_email']);
    $password = $_POST['reg_password'];
    $confirm_password = $_POST['reg_confirm_password'];
    $phone = clean_input($_POST['reg_phone']);
    $age = clean_input($_POST['reg_age']);
    
    
    $errors = [];
    
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'البريد الإلكتروني غير صالح';
    } else {
        
        if (!preg_match('/^[a-zA-Z]/', $email)) {
            $errors[] = 'البريد الإلكتروني يجب أن يبدأ بحرف إنجليزي';
        }
        
        
        if (strpos($email, '@') === false) {
            $errors[] = 'البريد الإلكتروني يجب أن يحتوي على @';
        }
        
        
        if (!preg_match('/\.(com|net)$/', $email)) {
            $errors[] = 'البريد الإلكتروني يجب أن ينتهي بـ .com أو .net';
        }
    }
    
   
    if (strlen($password) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    }
    
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'كلمة المرور يجب أن تحتوي على حرف إنجليزي كبير على الأقل';
    }
    
    
    if (!is_numeric($age) || $age < 18 || $age > 50) {
        $errors[] = 'العمر يجب أن يكون بين 18 و 50 سنة';
    }
    
    
$valid_prefixes = ['70', '71', '73', '77', '78'];
$phone_prefix = substr($phone, 0, 2);

if (!in_array($phone_prefix, $valid_prefixes)) {
    $errors[] = 'رقم الهاتف يجب أن يبدأ بأحد الأرقام التالية: 70, 71, 73, 77, 78';
}


if (!preg_match('/^(70|71|73|77|78)[0-9]{7}$/', $phone)) {
    $errors[] = 'رقم الهاتف يجب أن يكون 9 أرقام ويبدأ بـ 70, 71, 73, 77 أو 78';
}
    
    
    if ($password !== $confirm_password) {
        $errors[] = 'كلمتا المرور غير متطابقتين';
    }
    
    if (empty($errors)) {
       
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'اسم المستخدم أو البريد الإلكتروني موجود مسبقاً';
        } else {
            
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, phone, age, role) VALUES (?, ?, ?, ?, ?, 'customer')");
            
            if ($stmt->execute([$username, $email, $hashed_password, $phone, $age])) {
                $success = 'تم إنشاء حسابك بنجاح! يمكنك تسجيل الدخول الآن.';
                
             
                $_POST = [];
            } else {
                $error = 'حدث خطأ أثناء إنشاء الحساب';
            }
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

require_once 'includes/header.php';
?>


<div class="login-page">
    <div class="container">
        <div class="login-wrapper">
           
            <div class="login-branding">
                <a href="index.php"><h1>موقعي</h1></a>
                <p>منصة الإدارة والتحكم</p>
            </div>
            
           
            <div class="login-forms">
                
                <div class="tabs">
                    <button class="tab-btn active" data-tab="login">تسجيل الدخول</button>
                    <button class="tab-btn" data-tab="register">إنشاء حساب</button>
                </div>
                
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
               
                <form id="loginForm" class="tab-content active" method="POST">
                    <input type="hidden" name="login" value="1">
                    
                    <div class="form-group">
                        <label for="username">اسم المستخدم أو البريد الإلكتروني</label>
                        <input type="text" id="username" name="username" required 
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <button type="submit" class="submit-btn">دخول</button>
                </form>
                
               
                <form id="registerForm" class="tab-content" method="POST">
                    <input type="hidden" name="register" value="1">
                    
                    <div class="form-group">
                        <label for="reg_username">اسم المستخدم *</label>
                        <input type="text" id="reg_username" name="reg_username" required
                               value="<?php echo isset($_POST['reg_username']) ? htmlspecialchars($_POST['reg_username']) : ''; ?>">
                    </div>
                    
                    
<div class="form-group">
    <label for="reg_email">البريد الإلكتروني * (يبدأ بحرف إنجليزي، يحتوي @، ينتهي بـ .com أو .net)</label>
    <input type="email" id="reg_email" name="reg_email" required
           pattern="[a-zA-Z][a-zA-Z0-9._%+-]*@[a-zA-Z0-9.-]+\.(com|net)" 
           title="يبدأ بحرف إنجليزي، يحتوي @، ينتهي بـ .com أو .net"
           value="<?php echo isset($_POST['reg_email']) ? htmlspecialchars($_POST['reg_email']) : ''; ?>">
</div>
                    
                    
                    <div class="form-group">
    <label for="reg_password">كلمة المرور * (6 أحرف على الأقل، تحتوي حرف كبير إنجليزي)</label>
    <input type="password" id="reg_password" name="reg_password" required
           pattern="(?=.*[A-Z]).{6,}" title="6 أحرف على الأقل مع حرف كبير واحد">
</div>
                    
                    <div class="form-group">
                        <label for="reg_confirm_password">تأكيد كلمة المرور *</label>
                        <input type="password" id="reg_confirm_password" name="reg_confirm_password" required>
                    </div>
                    
                 

<div class="form-group">
    <label for="reg_phone">رقم الهاتف * (9 أرقام، يبدأ بـ 70, 71, 73, 77 أو 78)</label>
    <input type="text" id="reg_phone" name="reg_phone" required
           pattern="(70|71|73|77|78)[0-9]{7}" 
           title="9 أرقام، يبدأ بـ 70, 71, 73, 77 أو 78"
           value="<?php echo isset($_POST['reg_phone']) ? htmlspecialchars($_POST['reg_phone']) : ''; ?>"
           placeholder="مثال: 701234567">
    <small class="hint">يجب أن يبدأ الرقم بـ: 70, 71, 73, 77 أو 78 ويكون 9 أرقام</small>
</div>
                    
                    
<div class="form-group">
    <label for="reg_age">العمر * (من 18 إلى 50 سنة)</label>
    <input type="number" id="reg_age" name="reg_age" min="18" max="50" required
           value="<?php echo isset($_POST['reg_age']) ? htmlspecialchars($_POST['reg_age']) : ''; ?>">
</div>
                    
                    <button type="submit" class="submit-btn">إنشاء حساب</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    .login-page {
        min-height: calc(100vh - 200px);
        display: flex;
        align-items: center;
        padding: 2rem 0;
    }

    .login-wrapper {
        background-color: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        display: grid;
        grid-template-columns: 1fr 2fr;
        overflow: hidden;
        max-width: 1000px;
        margin: 0 auto;
    }

    [data-theme="dark"] .login-wrapper {
        background-color: var(--light-color);
    }

    .login-branding {
        background: linear-gradient(135deg, var(--primary-color), #0056b3);
        color: var(--white);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 2rem;
        text-align: center;
    }

    .login-branding h1 {
        font-size: 2.5rem;
        margin-bottom: 1rem;
        color: var(--white);
    }

    .login-forms {
        padding: 3rem 2rem;
    }

    .tabs {
        display: flex;
        margin-bottom: 2rem;
        border-bottom: 2px solid var(--border-color);
    }

    .tab-btn {
        flex: 1;
        padding: 1rem;
        background: none;
        border: none;
        font-size: 1.1rem;
        color: var(--secondary-color);
        cursor: pointer;
        transition: var(--transition);
        position: relative;
    }

    .tab-btn.active {
        color: var(--primary-color);
        font-weight: bold;
    }

    .tab-btn.active::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 100%;
        height: 2px;
        background-color: var(--primary-color);
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }

    .alert {
        padding: 1rem;
        border-radius: var(--border-radius);
        margin-bottom: 1.5rem;
    }

    .alert-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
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
    .form-group select {
        width: 100%;
        padding: 12px;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius);
        background-color: var(--bg-color);
        color: var(--text-color);
        font-size: 1rem;
    }

    .submit-btn {
        width: 100%;
        padding: 12px;
        background-color: var(--primary-color);
        color: var(--white);
        border: none;
        border-radius: var(--border-radius);
        font-size: 1rem;
        cursor: pointer;
        transition: var(--transition);
    }

    .submit-btn:hover {
        background-color: #0056b3;
    }

    @media (max-width: 768px) {
        .login-wrapper {
            grid-template-columns: 1fr;
        }
        
        .login-branding {
            padding: 1.5rem;
            min-height: 200px;
        }
        
        .login-forms {
            padding: 2rem 1rem;
        }
    }
</style>

<script>
   
    document.addEventListener('DOMContentLoaded', function() {
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const tabId = this.getAttribute('data-tab');
                
                
                tabBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                
                tabContents.forEach(content => content.classList.remove('active'));
                
                
                document.getElementById(tabId + 'Form').classList.add('active');
            });
        });
        
       
        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            registerForm.addEventListener('submit', function(e) {
                const password = document.getElementById('reg_password').value;
                const confirmPassword = document.getElementById('reg_confirm_password').value;
                
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('كلمتا المرور غير متطابقتين');
                    return false;
                }
                
                
                if (password.length < 6) {
                    e.preventDefault();
                    alert('كلمة المرور يجب أن تكون 6 أحرف على الأقل');
                    return false;
                }
                
                
                if (!/[A-Z]/.test(password)) {
                    e.preventDefault();
                    alert('كلمة المرور يجب أن تحتوي على حرف إنجليزي كبير على الأقل');
                    return false;
                }
            });
        }

        const emailInput = document.getElementById('reg_email');
        if (emailInput) {
            emailInput.addEventListener('blur', function() {
                const email = this.value;
                const emailPattern = /^[a-zA-Z][a-zA-Z0-9._%+-]*@[a-zA-Z0-9.-]+\.(com|net)$/;
                
                if (email && !emailPattern.test(email)) {
                    this.style.borderColor = 'var(--danger-color)';
                    showInlineError(this, 'البريد الإلكتروني يجب أن:<br>1. يبدأ بحرف إنجليزي<br>2. يحتوي على @<br>3. ينتهي بـ .com أو .net');
                } else {
                    this.style.borderColor = 'var(--success-color)';
                    clearInlineError(this);
                }
            });
        }
        
        
        const passwordInput = document.getElementById('reg_password');
        if (passwordInput) {
            passwordInput.addEventListener('blur', function() {
                const password = this.value;
                
                if (password.length < 6) {
                    this.style.borderColor = 'var(--danger-color)';
                    showInlineError(this, 'كلمة المرور يجب أن تكون 6 أحرف على الأقل');
                } else if (!/[A-Z]/.test(password)) {
                    this.style.borderColor = 'var(--danger-color)';
                    showInlineError(this, 'كلمة المرور يجب أن تحتوي على حرف إنجليزي كبير');
                } else {
                    this.style.borderColor = 'var(--success-color)';
                    clearInlineError(this);
                }
            });
        }
        
        
        const phoneInput = document.getElementById('reg_phone');
        if (phoneInput) {
            phoneInput.addEventListener('blur', function() {
                const phone = this.value;
                const phonePattern = /^7[0-9]{8}$/;
                
                if (phone && !phonePattern.test(phone)) {
                    this.style.borderColor = 'var(--danger-color)';
                    showInlineError(this, 'رقم الهاتف يجب أن:<br>1. 7<br>2. يكون 9 أرقام فقط');
                } else {
                    this.style.borderColor = 'var(--success-color)';
                    clearInlineError(this);
                }
            });
        }
        
        
        const ageInput = document.getElementById('reg_age');
        if (ageInput) {
            ageInput.addEventListener('blur', function() {
                const age = parseInt(this.value);
                
                if (age && (age < 18 || age > 50)) {
                    this.style.borderColor = 'var(--danger-color)';
                    showInlineError(this, 'العمر يجب أن يكون بين 18 و 50 سنة');
                } else {
                    this.style.borderColor = 'var(--success-color)';
                    clearInlineError(this);
                }
            });
        }
        
        
        function showInlineError(input, message) {
            clearInlineError(input);
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'inline-error';
            errorDiv.innerHTML = message;
            errorDiv.style.cssText = `
                color: var(--danger-color);
                font-size: 0.85rem;
                margin-top: 5px;
                padding: 5px;
                background: #f8d7da;
                border-radius: 4px;
            `;
            
            input.parentNode.appendChild(errorDiv);
        }
        
        function clearInlineError(input) {
            const existingError = input.parentNode.querySelector('.inline-error');
            if (existingError) {
                existingError.remove();
            }
        }

    });
</script>

<?php
require_once 'includes/footer.php';
?>