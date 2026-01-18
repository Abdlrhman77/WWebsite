</main> 


<footer>
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <h3><?php echo $site_name; ?></h3>
                <p>نحن نقدم أفضل الخدمات والمنتجات لعملائنا الكرام</p>
            </div>
            
            <div class="footer-section">
                <h3>روابط سريعة</h3>
                <ul class="footer-links">
                    <li><a href="<?php echo $relative_path; ?>index.php">الرئيسية</a></li>
                    <li><a href="<?php echo $relative_path; ?>products.php">المنتجات</a></li>
                    <li><a href="<?php echo $relative_path; ?>contact.php">اتصل بنا</a></li>
                    <?php if (is_logged_in()): ?>
                        <?php if (is_admin()): ?>
                            <li><a href="<?php echo $relative_path; ?>dashboard/index.php">لوحة التحكم</a></li>
                        <?php else: ?>
                            <li><a href="<?php echo $relative_path; ?>customer/profile.php">حسابي</a></li>
                        <?php endif; ?>
                        <li><a href="<?php echo $relative_path; ?>logout.php">تسجيل الخروج</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo $relative_path; ?>login.php">تسجيل الدخول</a></li>
                        <li><a href="<?php echo $relative_path; ?>register.php">إنشاء حساب</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>معلومات الاتصال</h3>
                <div class="contact-info">
                    <?php
                    $contact_address = get_setting('contact_address', 'اليمن صنعاء شارع الستين');
                    $contact_phone = get_setting('contact_phone', '+967 779708668');
                    $site_email = get_setting('site_email', 'info@website.com');
                    $working_hours = get_setting('working_hours', 'الأحد - الخميس: 9:00 ص - 6:00 م');
                    ?>
                    <p><i class="fas fa-map-marker-alt"></i> <?php echo $contact_address; ?></p>
                    <p><i class="fas fa-phone"></i> <?php echo $contact_phone; ?></p>
                    <p><i class="fas fa-envelope"></i> <?php echo $site_email; ?></p>
                    <p><i class="fas fa-clock"></i> <?php echo $working_hours; ?></p>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>تابعنا</h3>
                <div class="social-icons">
                    <a href="https://wa.me/967779708668" target="_blank" aria-label="واتساب">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                    <a href="https://www.facebook.com/share/19f9BU2FvX/" target="_blank" aria-label="فيسبوك">
                        <i class="fa-brands fa-facebook-f"></i>
                    </a>
                    <a href="https://www.instagram.com/abdalrhmanalshmere?igsh=MWZ0aHlueDA1ajZqMg==" target="_blank" aria-label="انستغرام">
                        <i class="fa-brands fa-instagram"></i>
                    </a>
                    <a href="https://twitter.com" target="_blank" aria-label="تويتر">
                        <i class="fa-brands fa-twitter"></i>
                    </a>
                    <a href="https://youtube.com" target="_blank" aria-label="يوتيوب">
                        <i class="fa-brands fa-youtube"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo $site_name; ?>. جميع الحقوق محفوظة.</p>
            <p class="developer-note">
                تم التطوير بواسطة <a href="https://github.com/abdlrhman77" target="_blank">عبدالرحمن الشميري</a>
            </p>
        </div>
    </div>
</footer>

<script src="<?php echo $relative_path; ?>js/main.js"></script>
<script src="<?php echo $relative_path; ?>js/theme-fix.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 تهيئة النظام الأساسي...');
    
    initThemeSystem();
    
    initMobileMenu();
    
    console.log('✅ النظام الأساسي جاهز');
});

function initThemeSystem() {
    const themeToggleBtn = document.getElementById('theme-toggle-button');
    
    if (!themeToggleBtn) {
        console.warn('⚠️ زر تبديل الثيم غير موجود');
        return;
    }
    
    const savedTheme = localStorage.getItem('theme') || 'light';
    
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateThemeIcons(savedTheme);
    
    themeToggleBtn.addEventListener('click', function() {
        toggleTheme(); // استدعاء الدالة من theme-fix.js
    });
}

function updateThemeIcons(theme) {
    const sunIcon = document.getElementById('theme-icon-sun');
    const moonIcon = document.getElementById('theme-icon-moon');
    
    if (sunIcon && moonIcon) {
        if (theme === 'dark') {
            sunIcon.style.opacity = '0';
            moonIcon.style.opacity = '1';
        } else {
            sunIcon.style.opacity = '1';
            moonIcon.style.opacity = '0';
        }
    }
}

function initMobileMenu() {
    const mobileMenu = document.getElementById('mobile-menu');
    const navMenu = document.querySelector('.nav-menu');
    
    if (!mobileMenu || !navMenu) return;
    
    mobileMenu.addEventListener('click', function(e) {
        e.stopPropagation();
        this.classList.toggle('active');
        navMenu.classList.toggle('active');
        
        if (navMenu.classList.contains('active')) {
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    });
    
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            mobileMenu.classList.remove('active');
            navMenu.classList.remove('active');
            document.body.style.overflow = '';
        });
    });
    
    document.addEventListener('click', function(event) {
        if (!navMenu.contains(event.target) && 
            !mobileMenu.contains(event.target) &&
            navMenu.classList.contains('active')) {
            
            mobileMenu.classList.remove('active');
            navMenu.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
}
</script>

</body>
</html>