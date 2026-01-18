<?php


require_once 'includes/config.php';


if (empty($_SESSION['contact_token'])) {
    $_SESSION['contact_token'] = bin2hex(random_bytes(16));
}


$page_title = 'اتصل بنا';

$success = false;
$error = '';
$name = $email = $subject = $message = '';
$field_errors = [
    'name' => '',
    'email' => '',
    'subject' => '',
    'message' => '',
    'captcha' => ''
];



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $session_name = '';
    if (isset($_SESSION['user_name']) && !empty($_SESSION['user_name'])) {
        $session_name = $_SESSION['user_name'];
    } elseif (isset($_SESSION['username']) && !empty($_SESSION['username'])) {
        $session_name = $_SESSION['username'];
    }

    if (is_logged_in() && !empty($session_name)) {
        $name = trim(clean_input($session_name));
    } else {
        $name = isset($_POST['name']) ? trim(clean_input($_POST['name'])) : '';
    }
    $email = isset($_POST['email']) ? trim(clean_input($_POST['email'])) : '';
    $subject = isset($_POST['subject']) ? trim(clean_input($_POST['subject'])) : '';
    $message = isset($_POST['message']) ? trim(clean_input($_POST['message'])) : '';
    $captcha = isset($_POST['captcha']) ? trim(clean_input($_POST['captcha'])) : '';
    $honeypot = isset($_POST['honeypot']) ? trim(clean_input($_POST['honeypot'])) : '';
    
    
    $has_error = false;

    
    if (!empty($honeypot)) {
        $error = 'تم اكتشاف محاولة غير مرغوبة.';
        $has_error = true;
    }

   
    if (empty($_POST['email_token']) || ($_POST['email_token'] !== ($_SESSION['contact_token'] ?? ''))) {
        $field_errors['captcha'] = 'تم التلاعب في النموذج أو انتهت الجلسة.';
        $has_error = true;
    }

    
    if (!is_logged_in()) {
        $error = 'يجب تسجيل الدخول لإرسال رسالة.';
        $has_error = true;
    }
    
    
    if (empty($name)) {
        $field_errors['name'] = 'الاسم مطلوب';
        $has_error = true;
    } elseif (strlen($name) < 2) {
        $field_errors['name'] = 'الاسم يجب أن يكون حرفين على الأقل';
        $has_error = true;
    } elseif (preg_match('/\s{2,}/', $name)) {
        $field_errors['name'] = 'يوجد مسافات زائدة في الاسم';
        $has_error = true;
    } elseif (!preg_match('/^[\p{Arabic}\p{Latin}\s]+$/u', $name)) {
        $field_errors['name'] = 'الاسم يجب أن يحتوي على أحرف عربية أو إنجليزية فقط';
        $has_error = true;
    }
    
    
    if (empty($email)) {
        $field_errors['email'] = 'البريد الإلكتروني مطلوب';
        $has_error = true;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $field_errors['email'] = 'البريد الإلكتروني غير صالح';
        $has_error = true;
    }
    
    
    if (empty($subject)) {
        $field_errors['subject'] = 'الموضوع مطلوب';
        $has_error = true;
    } elseif (preg_match('/\s{2,}/', $subject)) {
        $field_errors['subject'] = 'يوجد مسافات زائدة في الموضوع';
        $has_error = true;
    } elseif (!preg_match('/^[\p{Arabic}\p{Latin}\s]+$/u', $subject)) {
        $field_errors['subject'] = 'الموضوع يجب أن يحتوي على أحرف عربية أو إنجليزية ومسافات فقط';
        $has_error = true;
    } elseif (strlen($subject) > 200) {
        $field_errors['subject'] = 'الموضوع طويل جداً (الحد الأقصى 200 حرف)';
        $has_error = true;
    }
    
    
    if (empty($message)) {
        $field_errors['message'] = 'الرسالة مطلوبة';
        $has_error = true;
    } elseif (preg_match('/\s{2,}/', $message)) {
        $field_errors['message'] = 'يوجد مسافات زائدة في الرسالة';
        $has_error = true;
    } elseif (strlen($message) < 10) {
        $field_errors['message'] = 'الرسالة يجب أن تكون 10 أحرف على الأقل';
        $has_error = true;
    } elseif (strlen($message) > 2000) {
        $field_errors['message'] = 'الرسالة طويلة جداً (الحد الأقصى 2000 حرف)';
        $has_error = true;
    }

    
    if (!empty($message) && !preg_match('/^[\p{Arabic}\p{Latin}\s]+$/u', $message)) {
        $field_errors['message'] = 'الرسالة يجب أن تحتوي على أحرف عربية أو إنجليزية ومسافات فقط';
        $has_error = true;
    }
    
    
    $dangerous_patterns = [
        '/<script/i', '/javascript:/i', '/onclick/i', '/onload/i', '/onerror/i',
        '/data:/i', '/vbscript:/i', '/<iframe/i', '/<object/i', '/<embed/i',
        '/<applet/i', '/http:\/\//i', '/https:\/\//i', '/ftp:\/\//i',
        '/mailto:/i', '/tel:/i', '/sms:/i', '/\.php$/i', '/\.exe$/i',
        '/\.js$/i', '/\.html?$/i', '/\[url\]/i', '/\[link\]/i',
        '/\[img\]/i', '/(www\.)/i', '/<a\s+href/i', '/<img/i',
        '/\.(jpg|jpeg|png|gif|bmp|pdf|doc|docx|xls|xlsx)/i',
        '/\blink\b/i', '/\burl\b/i', '/\bhref\b/i', '/\bsrc\b/i'
    ];
    
   
    foreach ($dangerous_patterns as $pattern) {
        if (preg_match($pattern, $message)) {
            $field_errors['message'] = 'الرسالة تحتوي على محتوى غير مسموح به (روابط، صور، ملفات، سكربتات)';
            $has_error = true;
            break;
        }
        
        if (preg_match($pattern, $subject)) {
            $field_errors['subject'] = 'الموضوع يحتوي على محتوى غير مسموح به';
            $has_error = true;
            break;
        }
        
        if (preg_match($pattern, $name)) {
            $field_errors['name'] = 'الاسم يحتوي على محتوى غير مسموح به';
            $has_error = true;
            break;
        }
    }
    
    
    if (empty($captcha)) {
        $field_errors['captcha'] = 'يجب إدخال نتيجة المسألة';
        $has_error = true;
    } elseif ($captcha != '8') {
        $field_errors['captcha'] = 'الإجابة غير صحيحة. الناتج هو 8';
        $has_error = true;
    }
    
    
    if (!$has_error) {
        try {
           
            $table_check = $pdo->query("SHOW TABLES LIKE 'messages'");
            
            if ($table_check->rowCount() > 0) {
             
                $stmt = $pdo->prepare(
                    "INSERT INTO messages (name, email, subject, message, status, ip_address, user_agent) VALUES (?, ?, ?, ?, 'unread', ?, ?)"
                );

                $ip_address = get_real_ip();
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

                if ($ip_address === '::1' || $ip_address === '127.0.0.1') {
                    $ip_address = 'Localhost - ' . $ip_address;
                }

                if ($stmt->execute([$name, $email, $subject, $message, $ip_address, $user_agent])) {
                    $success = true;

                 
                    $log_data = [
                        'date' => date('Y-m-d H:i:s'),
                        'name' => $name,
                        'email' => $email,
                        'subject' => $subject,
                        'message' => $message,
                        'ip' => $ip_address,
                        'user_agent' => $user_agent
                    ];

                    $log_entry = json_encode($log_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . ",\n";
                    file_put_contents('email_logs.txt', $log_entry, FILE_APPEND);

                   
                    $name = $email = $subject = $message = '';
                    $field_errors = array_fill_keys(array_keys($field_errors), '');
                    // إبطال توكن CSRF لمنع إعادة الاستخدام
                    if (isset($_SESSION['contact_token'])) {
                        unset($_SESSION['contact_token']);
                    }
                } else {
                    $error = 'حدث خطأ أثناء حفظ الرسالة في قاعدة البيانات';
                }
                
            } else {
                $error = 'جدول الرسائل غير موجود في قاعدة البيانات';
            }
    
        } catch (PDOException $e) {
            $error = 'حدث خطأ في الخادم: ' . $e->getMessage();
            error_log('خطأ في اتصال قاعدة البيانات: ' . $e->getMessage());
        }
    }
}

$contact_address = get_setting('contact_address', 'اليمن صنعاء شارع الستين');
$contact_phone = get_setting('contact_phone', '+967 779708668');
$site_email = get_setting('site_email', 'info@website.com');
$working_hours = get_setting('working_hours', 'الأحد - الخميس: 9:00 ص - 6:00 م');

require_once 'includes/header.php';
?>
<link rel="stylesheet" href="css/products.css">


<section class="page-header hero hero-content">
    <div class="container">
        <h1>اتصل بنا</h1>
        <p>نحن هنا للإجابة على جميع استفساراتك</p>
    </div>
</section>


<script>
    (function(){
        if (!window.toggleFaq) {
            window.toggleFaq = function(button) {
                const faqItem = button.parentElement;
                const answer = faqItem.querySelector('.faq-answer');
                document.querySelectorAll('.faq-item').forEach(item => {
                    if (item !== faqItem) {
                        const q = item.querySelector('.faq-question');
                        const a = item.querySelector('.faq-answer');
                        if (q) q.classList.remove('active');
                        if (a) a.style.maxHeight = null;
                    }
                });
                button.classList.toggle('active');
                if (button.classList.contains('active')) {
                    answer.style.maxHeight = answer.scrollHeight + 'px';
                } else {
                    answer.style.maxHeight = null;
                }
            };
        }

        
        document.querySelectorAll('.faq-question').forEach(btn => {
            if (!btn.getAttribute('onclick')) {
                btn.addEventListener('click', function(){ window.toggleFaq(this); });
            }
        });
    })();
</script>

<section class="contact-section">
    <div class="container">
        <?php if ($success): ?>
            <div class="success-message">
                <i class="fas fa-check-circle fa-3x"></i>
                <h2>تم إرسال رسالتك بنجاح!</h2>
                <p>شكراً لك على تواصلك معنا. سنرد عليك في أقرب وقت ممكن.</p>
                <a href="contact.php" class="cta-button">إرسال رسالة أخرى</a>
            </div>
        <?php else: ?>
            <div class="contact-content">

               
                <div class="contact-infoo">
                    <h2>معلومات الاتصال</h2>
                    
                    <div class="contact-items">
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-details">
                                <h3>العنوان</h3>
                                <p><?php echo htmlspecialchars($contact_address); ?></p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-details">
                                <h3>الهاتف</h3>
                                <p><?php echo htmlspecialchars($contact_phone); ?></p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-details">
                                <h3>البريد الإلكتروني</h3>
                                <p><?php echo htmlspecialchars($site_email); ?></p>
                            </div>
                        </div>
                        
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="contact-details">
                                <h3>ساعات العمل</h3>
                                <p><?php echo htmlspecialchars($working_hours); ?></p>
                            </div>
                        </div>
                    </div>
                    
                   
                    <div class="map-container">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3466.0231746685434!2d44.20691531510236!3d15.369032980808806!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x1603870a1b0e8b1f%3A0x9b5b5b5b5b5b5b5b!2z15HXmdeV15LXqtee157XmdeqINeU15HXk9eV16nXldeZ!5e0!3m2!1sar!2sye!4v1616161616161!5m2!1sar!2sye" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy"
                            title="خريطة موقعنا"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
                
                
                <div class="contact-form-container">
                    <h2>أرسل لنا رسالة</h2>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form id="contactForm" method="POST" class="contact-form" novalidate>
                       
<div class="form-group">
    <label for="name">الاسم الكامل *</label>
    <?php 
        $display_name = '';
        if (isset($_SESSION['user_name']) && !empty($_SESSION['user_name'])) {
            $display_name = $_SESSION['user_name'];
        } elseif (isset($_SESSION['username']) && !empty($_SESSION['username'])) {
            $display_name = $_SESSION['username'];
        }
    ?>
    <?php if (is_logged_in() && !empty($display_name)): ?>
        
        <input type="hidden" name="name" value="<?php echo htmlspecialchars($display_name); ?>">
        <input type="text" id="name_display" 
               value="<?php echo htmlspecialchars($display_name); ?>" 
               disabled readonly
               class="disabled-field <?php echo !empty($field_errors['name']) ? 'error' : ''; ?>"
               data-original-value="<?php echo htmlspecialchars($display_name); ?>">
        <small class="hint">(الاسم مرتبط بحسابك)</small>
    <?php else: ?>
        <input type="text" id="name" name="name" 
               value="<?php echo htmlspecialchars($name); ?>"
               minlength="2" maxlength="100" required
               class="<?php echo !empty($field_errors['name']) ? 'error' : ''; ?>"
               placeholder="أدخل اسمك الكامل">
    <?php endif; ?>
    <span class="error-message" id="nameError">
        <?php echo $field_errors['name']; ?>
    </span>
</div>
                        
                        
                         
                        <?php if (isset($_SESSION['user_email']) && !empty($_SESSION['user_email'])): ?>
                         
                            <input type="hidden" name="email" value="<?php echo htmlspecialchars($_SESSION['user_email']); ?>">
                            <div class="form-group">
                                <label for="email_display">البريد الإلكتروني</label>
                                <input type="email" id="email_display" 
                                    value="<?php echo htmlspecialchars($_SESSION['user_email']); ?>" 
                                    disabled readonly
                                    class="disabled-field">
                                <small class="hint">(البريد الإلكتروني مرتبط بحسابك)</small>
                            </div>
                        <?php else: ?>
                           
                            <div class="form-group">
                                <label for="email">البريد الإلكتروني *</label>
                                <input type="email" id="email" name="email" 
                                    value="<?php echo htmlspecialchars($email); ?>"
                                    required
                                    class="<?php echo !empty($field_errors['email']) ? 'error' : ''; ?>"
                                    placeholder="example@email.com">
                                <span class="error-message" id="emailError">
                                    <?php echo $field_errors['email']; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        
                        
                        
                        <div class="form-group">
                            <label for="subject">الموضوع *</label>
                            <input type="text" id="subject" name="subject" 
                                   value="<?php echo htmlspecialchars($subject); ?>"
                                   minlength="3" maxlength="200" required
                                   class="<?php echo !empty($field_errors['subject']) ? 'error' : ''; ?>"
                                   placeholder="موضوع الرسالة">
                            <span class="error-message" id="subjectError">
                                <?php echo $field_errors['subject']; ?>
                            </span>
                            <small class="hint"></small>
                        </div>
                        
                      
                        <div class="form-group">
                            <label for="message">الرسالة *</label>
                            <textarea id="message" name="message" rows="5" 
                                      minlength="10" maxlength="2000" required
                                      class="<?php echo !empty($field_errors['message']) ? 'error' : ''; ?>"
                                      placeholder="اكتب رسالتك هنا..."><?php echo htmlspecialchars($message); ?></textarea>
                            <span class="error-message" id="messageError">
                                <?php echo $field_errors['message']; ?>
                            </span>
                            <small class="char-count">عدد الأحرف: <span id="charCount"><?php echo strlen($message); ?></span>/2000</small>
                            <small class="hint"></small>
                        </div>
                        
                        
                        <div class="form-group honeypot-field">
                            <label for="honeypot">اترك هذا الحقل فارغاً:</label>
                            <input type="text" id="honeypot" name="honeypot" tabindex="-1" autocomplete="off">
                        </div>
                        
                        
                        <div class="form-group">
                            <label for="captcha">ما هو ناتج 5 + 3؟ *</label>
                            <input type="number" id="captcha" name="captcha" 
                                   min="0" max="20" required
                                   class="<?php echo !empty($field_errors['captcha']) ? 'error' : ''; ?>"
                                   placeholder="اكتب الناتج">
                            <span class="error-message" id="captchaError">
                                <?php echo $field_errors['captcha']; ?>
                            </span>
                            <small class="hint"></small>
                        </div>
                        
                        <input type="hidden" name="email_token" value="<?php echo htmlspecialchars($_SESSION['contact_token']); ?>">

                        <button type="submit" class="submit-btn" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> إرسال الرسالة
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>


<section class="faq-section">
    <div class="container">
        <h2>الأسئلة الشائعة</h2>

        <div class="faq-container">
            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    ما هي ساعات العمل؟
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <p>نحن نعمل من الأحد إلى الخميس، من الساعة 9:00 صباحاً حتى 6:00 مساءً.</p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    كم تستغرق وقت الرد على الاستفسارات؟
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <p>نرد على جميع الاستفسارات خلال 24 ساعة عمل.</p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    هل لديكم خدمة عملاء على مدار الساعة؟
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <p>نعم، لدينا خدمة عملاء على مدار الساعة عبر الواتساب.</p>
                </div>
            </div>

            <div class="faq-item">
                <button type="button" class="faq-question" onclick="toggleFaq(this)">
                    كيف يمكنني تتبع طلبي؟
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="faq-answer">
                    <p>يمكنك تتبع طلباتك من خلال حسابك الشخصي بعد تسجيل الدخول.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        
        window.isLoggedIn = <?php echo is_logged_in() ? 'true' : 'false'; ?>;
      
if (document.querySelector('.disabled-field')) {
    
    document.addEventListener('keydown', function(e) {
        // F12
        if (e.keyCode === 123) {
            e.preventDefault();
            showToast('غير مسموح بفتح أدوات المطور', 'error');
            return false;
        }
        
        
        if (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.keyCode === 74 || e.keyCode === 67)) {
            e.preventDefault();
            showToast('غير مسموح بفتح أدوات المطور', 'error');
            return false;
        }
    });
    
   
    document.addEventListener('contextmenu', function(e) {
        if (e.target.classList.contains('disabled-field')) {
            e.preventDefault();
            showToast('غير مسموح بالنقر الأيمن', 'error');
            return false;
        }
    });
    
   
    const disabledFields = document.querySelectorAll('.disabled-field');
    disabledFields.forEach(field => {
        field.addEventListener('mousedown', function(e) {
            e.preventDefault();
        });
        
        field.addEventListener('keydown', function(e) {
            if (e.keyCode !== 9 && e.keyCode !== 13) { // ليس Tab أو Enter
                e.preventDefault();
            }
        });
        
        
        setInterval(() => {
            if (field.hasAttribute('data-original-value')) {
                field.value = field.getAttribute('data-original-value');
            }
        }, 100);
    });
}
        
       
        const nameInput = document.getElementById('name') || document.getElementById('name_display');
        if (nameInput) {
            nameInput.addEventListener('input', function() {
                validateName(this);
            });
            
            nameInput.addEventListener('blur', function() {
                
                const originalValue = this.value;
                const trimmedValue = originalValue.trim();
                if (originalValue !== trimmedValue) {
                    this.value = trimmedValue;
                }
                validateName(this);
            });
        }
        
        // الموضوع: نصوص عربية وإنجليزية فقط
        const subjectInput = document.getElementById('subject');
        if (subjectInput) {
            subjectInput.addEventListener('input', function() {
                validateSubject(this);
            });
            
            subjectInput.addEventListener('blur', function() {
                
                const originalValue = this.value;
                const trimmedValue = originalValue.trim();
                if (originalValue !== trimmedValue) {
                    this.value = trimmedValue;
                }
                validateSubject(this);
            });
        }
        
        
        const messageInput = document.getElementById('message');
        const charCount = document.getElementById('charCount');
        
        if (messageInput && charCount) {
            messageInput.addEventListener('input', function() {
                
                const count = this.value.length;
                charCount.textContent = count;
                
                if (count > 2000) {
                    this.style.borderColor = 'var(--danger-color)';
                    charCount.style.color = 'var(--danger-color)';
                } else {
                    this.style.borderColor = '';
                    charCount.style.color = 'var(--text-secondary)';
                }
                
                
                validateMessage(this);
            });
            
            messageInput.addEventListener('blur', function() {
                
                const originalValue = this.value;
                const trimmedValue = originalValue.trim();
                if (originalValue !== trimmedValue) {
                    this.value = trimmedValue;
                    charCount.textContent = trimmedValue.length;
                }
                validateMessage(this);
            });
            
           
            charCount.textContent = messageInput.value.length;
        }
        
        
        const captchaInput = document.getElementById('captcha');
        if (captchaInput) {
            captchaInput.addEventListener('input', function() {
                validateCaptcha(this);
            });
            
            captchaInput.addEventListener('blur', function() {
                // Trim تلقائي
                this.value = this.value.trim();
                validateCaptcha(this);
            });
        }
        
       
        const emailInput = document.getElementById('email') || document.getElementById('email_display');
        if (emailInput) {
            emailInput.addEventListener('blur', function() {
                this.value = this.value.trim();
            });
        }
        
        // ========== دوال التحقق ==========
        
        function validateSpaces(input) {
            const value = input.value;
            
            // التحقق من المسافات الزائدة
            if (/\s{2,}/.test(value)) {
                return 'يوجد مسافات زائدة في النص';
            }
            
            // التحقق من المسافات في البداية والنهاية
            if (value !== value.trim()) {
                return 'يوجد مسافات في بداية أو نهاية النص';
            }
            
            return null;
        }
        
        function validateName(input) {
            const value = input.value.trim();
            const errorElement = document.getElementById('nameError');
            
            // التحقق من المسافات أولاً
            const spaceError = validateSpaces(input);
            if (spaceError) {
                showError(input, errorElement, spaceError);
                return false;
            }
            
            if (value.length < 2) {
                showError(input, errorElement, 'الاسم يجب أن يكون حرفين على الأقل');
                return false;
            }
            
            
            const nameRegex = /^[A-Za-z\u0600-\u06FF\s]+$/u;
            if (!nameRegex.test(value)) {
                showError(input, errorElement, 'الاسم يجب أن يحتوي على أحرف عربية أو إنجليزية فقط');
                return false;
            }
            
           
            const dangerousPatterns = [
                /<script/i, /javascript:/i, /http:\/\//i, /https:\/\//i,
                /\.php$/i, /\.exe$/i, /\[url\]/i, /\[link\]/i,
                /<a\s+href/i, /<img/i, /\.(jpg|jpeg|png|gif|bmp)/i
            ];
            
            for (const pattern of dangerousPatterns) {
                if (pattern.test(value)) {
                    showError(input, errorElement, 'الاسم يحتوي على محتوى غير مسموح به');
                    return false;
                }
            }
            
            clearError(input, errorElement);
            return true;
        }
        
        function validateSubject(input) {
            const value = input.value.trim();
            const errorElement = document.getElementById('subjectError');
            
            
            const spaceError = validateSpaces(input);
            if (spaceError) {
                showError(input, errorElement, spaceError);
                return false;
            }
            
            if (value.length < 3) {
                showError(input, errorElement, 'الموضوع يجب أن يكون 3 أحرف على الأقل');
                return false;
            }
            
            if (value.length > 200) {
                showError(input, errorElement, 'الموضوع طويل جداً (الحد الأقصى 200 حرف)');
                return false;
            }
            
            
            const subjectRegex = /^[A-Za-z\u0600-\u06FF0-9\s\-\_،,.؟!()]+$/u;
            if (!subjectRegex.test(value)) {
                showError(input, errorElement, 'الموضوع يجب أن يحتوي على أحرف عربية أو إنجليزية فقط');
                return false;
            }
            
            // التحقق من المحتوى الضار
            const dangerousPatterns = [
                /<script/i, /javascript:/i, /onclick/i, /onload/i,
                /http:\/\//i, /https:\/\//i, /ftp:\/\//i, /mailto:/i,
                /\.php$/i, /\.html?$/i, /\[url\]/i, /\[img\]/i,
                /\[link\]/i, /www\./i, /<a\s+href/i, /<img/i,
                /\.(jpg|jpeg|png|gif|bmp|pdf|doc|docx)/i
            ];
            
            for (const pattern of dangerousPatterns) {
                if (pattern.test(value)) {
                    showError(input, errorElement, 'الموضوع يحتوي على محتوى غير مسموح به');
                    return false;
                }
            }
            
            clearError(input, errorElement);
            return true;
        }
        
        function validateMessage(input) {
            const value = input.value;
            const errorElement = document.getElementById('messageError');
            const trimmedValue = value.trim();
            
            
            if (/\s{2,}/.test(trimmedValue)) {
                showError(input, errorElement, 'يوجد مسافات زائدة في الرسالة');
                return false;
            }
            
            if (trimmedValue.length < 10) {
                showError(input, errorElement, 'الرسالة يجب أن تكون 10 أحرف على الأقل');
                return false;
            }
            
            if (trimmedValue.length > 2000) {
                showError(input, errorElement, 'الرسالة طويلة جداً (الحد الأقصى 2000 حرف)');
                return false;
            }
            
            // التحقق من المحتوى الضار
            const dangerousPatterns = [
                /<script/i, /javascript:/i, /onclick/i, /onload/i, /onerror/i,
                /data:/i, /vbscript:/i, /<iframe/i, /<object/i, /<embed/i,
                /<applet/i, /http:\/\//i, /https:\/\//i, /ftp:\/\//i,
                /mailto:/i, /tel:/i, /sms:/i, /\.php$/i, /\.exe$/i,
                /\.js$/i, /\.html?$/i, /\[url\]/i, /\[link\]/i,
                /\[img\]/i, /www\./i, /<\/?a\s+href/i, /<\/?img/i,
                /\.(jpg|jpeg|png|gif|bmp|pdf|doc|docx|xls|xlsx|zip|rar)/i,
                /\blink\b/i, /\burl\b/i, /\bhref\b/i, /\bsrc\b/i
            ];
            
            for (const pattern of dangerousPatterns) {
                if (pattern.test(trimmedValue)) {
                    showError(input, errorElement, 'الرسالة تحتوي على محتوى غير مسموح به (روابط، صور، ملفات، سكربتات)');
                    return false;
                }
            }

            
            const msgRegex = /^[A-Za-z\u0600-\u06FF\s]+$/u;
            if (!msgRegex.test(trimmedValue)) {
                showError(input, errorElement, 'الرسالة يجب أن تحتوي على أحرف عربية أو إنجليزية ومسافات فقط');
                return false;
            }

            clearError(input, errorElement);
            return true;
        }
        
        function validateCaptcha(input) {
            const value = input.value.trim();
            const errorElement = document.getElementById('captchaError');
            
            if (value === '') {
                showError(input, errorElement, 'يجب إدخال نتيجة المسألة');
                return false;
            }
            
            if (value !== '8') {
                showError(input, errorElement, 'الإجابة غير صحيحة. الناتج هو 8');
                return false;
            }
            
            clearError(input, errorElement);
            return true;
        }
        
        function showError(input, errorElement, message) {
            input.classList.add('error');
            errorElement.textContent = message;
            errorElement.style.display = 'block';
        }
        
        function clearError(input, errorElement) {
            input.classList.remove('error');
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }
        
        
        const contactForm = document.getElementById('contactForm');
        const submitBtn = document.getElementById('submitBtn');
        
        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();

                
                if (!window.isLoggedIn) {
                    showToast('يرجى تسجيل الدخول أولاً', 'error');
                    setTimeout(() => { window.location.href = 'login.php'; }, 900);
                    return false;
                }

                // التحقق من honeypot
                const honeypot = document.getElementById('honeypot');
                if (honeypot && honeypot.value !== '') {
                    showToast('تم اكتشاف محاولة غير مرغوبة', 'error');
                    return false;
                }
                
                // التحقق من جميع الحقول
                const isNameValid = nameInput ? validateName(nameInput) : true;
                const isSubjectValid = subjectInput ? validateSubject(subjectInput) : true;
                const isMessageValid = messageInput ? validateMessage(messageInput) : true;
                const isCaptchaValid = captchaInput ? validateCaptcha(captchaInput) : true;
                
                // التحقق من البريد الإلكتروني
                const emailInput = document.getElementById('email') || document.getElementById('email_display');
                const emailError = document.getElementById('emailError');
                const emailValue = emailInput ? emailInput.value.trim() : '';
                
                let isEmailValid = true;
                if (!emailValue) {
                    showError(emailInput, emailError, 'البريد الإلكتروني مطلوب');
                    isEmailValid = false;
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailValue)) {
                    showError(emailInput, emailError, 'البريد الإلكتروني غير صالح');
                    isEmailValid = false;
                } else {
                    clearError(emailInput, emailError);
                }
                
                
                if (isNameValid && isEmailValid && isSubjectValid && isMessageValid && isCaptchaValid) {
                   
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
                    }
                    
                   
                    this.submit();
                } else {
                    showToast('يرجى تصحيح الأخطاء في النموذج', 'error');
                }
            });
        }
        
        
        window.toggleFaq = function(button) {
            const faqItem = button.parentElement;
            const answer = faqItem.querySelector('.faq-answer');

            // إغلاق جميع العناصر الأخرى
            document.querySelectorAll('.faq-item').forEach(item => {
                if (item !== faqItem) {
                    const q = item.querySelector('.faq-question');
                    const a = item.querySelector('.faq-answer');
                    if (q) q.classList.remove('active');
                    if (a) a.style.maxHeight = null;
                }
            });

           
            button.classList.toggle('active');

            if (button.classList.contains('active')) {
                answer.style.maxHeight = answer.scrollHeight + 'px';
            } else {
                answer.style.maxHeight = null;
            }
        }

       
        document.querySelectorAll('.faq-question').forEach(button => {
            if (!button.getAttribute('onclick')) {
                button.addEventListener('click', () => toggleFaq(button));
            }
        });
        
        // ========== وظيفة Toast ==========
        window.showToast = function(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.textContent = message;
            
            const colors = {
                success: '#28a745',
                error: '#dc3545',
                info: '#17a2b8',
                warning: '#ffc107'
            };
            
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 10px 16px;
                background: ${colors[type] || colors.info};
                color: white;
                border-radius: 6px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                z-index: 9999;
                font-weight: 500;
                font-size: 0.9rem;
                animation: slideIn 0.3s ease;
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
            
            // إضافة أنيميشن
            if (!document.getElementById('toast-styles')) {
                const style = document.createElement('style');
                style.id = 'toast-styles';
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
            }
        };
    });
</script>

<?php
require_once 'includes/footer.php';
?>