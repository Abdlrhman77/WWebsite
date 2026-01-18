<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = 'معرف المنتج غير صالح';
    $_SESSION['message_type'] = 'error';
    redirect('products.php');
}

$product_id = intval($_GET['id']);


// $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['message'] = 'المنتج غير موجود أو غير متاح';
    $_SESSION['message_type'] = 'error';
    redirect('products.php');
}

$page_title = htmlspecialchars($product['name']);


$category_id = $product['category_id'] ?? 0;
if ($category_id > 0) {
    $stmt = $pdo->prepare("
        SELECT * FROM products 
        WHERE category_id = ? 
        AND id != ? 
       
        ORDER BY RAND() 
        LIMIT 4
    ");
    $stmt->execute([$category_id, $product_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT * FROM products 
        WHERE id != ? 
       
        ORDER BY RAND() 
        LIMIT 4
    ");
    $stmt->execute([$product_id]);
}
$related_products = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<style>
.product-details-page {
    padding: 2rem 0;
}

.product-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    margin-top: 2rem;
}

.product-images img {
    width: 100%;
    max-height: 400px;
    object-fit: cover;
    border-radius: 10px;
}

.product-info h1 {
    color: #333;
    margin-bottom: 1rem;
}

.price {
    font-size: 2rem;
    color: #28a745;
    font-weight: bold;
    display: block;
    margin: 1rem 0;
}

.product-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}

.order-btn, .contact-btn, .share-btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.order-btn {
    background: #28a745;
    color: white;
}

.contact-btn {
    background: #17a2b8;
    color: white;
    text-decoration: none;
}

.share-btn {
    background: #007bff;
    color: white;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
}

.product-card {
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    transition: transform 0.3s;
}

.product-card:hover {
    transform: translateY(-5px);
}

.product-card img {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.product-card .product-info {
    padding: 1rem;
}

@media (max-width: 768px) {
    .product-details {
        grid-template-columns: 1fr;
    }
    
    .product-actions {
        flex-direction: column;
    }
}
</style>


<div class="product-details-page">
    <div class="container">
       
        <nav class="breadcrumb">
            <a href="index.php"><i class="fas fa-home"></i> الرئيسية</a>
            <i class="fas fa-chevron-left"></i>
            <a href="products.php">المنتجات</a>
            <i class="fas fa-chevron-left"></i>
            <span><?php echo htmlspecialchars($product['name']); ?></span>
        </nav>

        
        <div class="product-details">
            <div class="product-images">
                <div class="main-image">
                    <img src="<?php echo $product['image'] ?: 'images/service1.jpg'; ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                </div>
            </div>

            <div class="product-info">
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <?php if ($product['show_in_slider']): ?>
                    <span class="badge featured">مميز</span>
                <?php endif; ?>
                
                <div class="product-price">
                    <span class="price"><?php echo number_format($product['price'], 2); ?> SAR</span>
                </div>
                
                <div class="product-description">
                    <h3>الوصف</h3>
                    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                </div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <i class="fas fa-calendar-alt"></i>
                        <span>تاريخ الإضافة: <?php echo date('Y/m/d', strtotime($product['created_at'])); ?></span>
                    </div>
                    <?php if (is_admin()): ?>
                    <div class="meta-item">
                        <i class="fas fa-edit"></i>
                        <a href="dashboard/add.php?edit=<?php echo $product['id']; ?>">تعديل المنتج</a>
                    </div>
                    <?php endif; ?>
                </div>

               
                <div class="product-actions">
                    <?php if (is_logged_in()): ?>
                        <button id="orderBtn" class="order-btn" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-shopping-cart"></i> طلب المنتج
                        </button>
                    <?php else: ?>
                        <a href="login.php" class="order-btn">
                            <i class="fas fa-shopping-cart"></i> تسجيل الدخول للطلب
                        </a>
                    <?php endif; ?>
                    
                    <a href="contact.php?product=<?php echo $product['id']; ?>" class="contact-btn">
                        <i class="fas fa-envelope"></i> تواصل معنا
                    </a>
                    
                    <button class="share-btn" onclick="shareProduct()">
                        <i class="fas fa-share-alt"></i> مشاركة
                    </button>
                </div>
            </div>
        </div>

       
        <?php if (!empty($related_products)): ?>
        <section class="related-products">
            <h2>منتجات مشابهة</h2>
            <div class="products-grid">
                <?php foreach ($related_products as $related): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?php echo $related['image'] ?: 'images/service1.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($related['name']); ?>">
                    </div>
                    <div class="product-info">
                        <h3><?php echo htmlspecialchars($related['name']); ?></h3>
                        <p class="price"><?php echo number_format($related['price'], 2); ?> SAR</p>
                        <a href="product_details.php?id=<?php echo $related['id']; ?>" class="view-btn">
                            <i class="fas fa-eye"></i> عرض التفاصيل
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
</div>


<!-- Order Modal -->
<div id="orderModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeOrderModal()">&times;</span>
        <div class="modal-body">
            <h3>طلب المنتج: <?php echo htmlspecialchars($product['name']); ?></h3>
            <form id="orderForm" method="POST" action="customer/order.php">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                
                <div class="form-group">
                    <label for="orderMessage">رسالتك </label>
                    <textarea id="orderMessage" name="message" rows="4" 
                              placeholder="اكتب رسالتك للمسؤول..." 
                              maxlength="1000"></textarea>
                    <small class="char-count">عدد الأحرف: <span id="messageCharCount">0</span>/1000</small>
                    <small class="hint">لا يُسمح بالروابط، الصور، الملفات، أو السكربتات</small>
                    <span class="error-message" id="messageError"></span>
                </div>
                
                <div class="product-summary">
                    <div class="summary-item">
                        <span>المنتج:</span>
                        <span><?php echo htmlspecialchars($product['name']); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>السعر:</span>
                        <span class="price"><?php echo number_format($product['price'], 2); ?> SAR</span>
                    </div>
                    <?php if (is_logged_in()): ?>
                    <div class="summary-item">
                        <span>المشتري:</span>
                        <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'زائر'); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="submit-btn" id="submitOrderBtn">
                        <i class="fas fa-paper-plane"></i> إرسال الطلب
                    </button>
                    <button type="button" class="cancel-btn" onclick="closeOrderModal()">إلغاء</button>
                </div>
            </form>
        </div>
    </div>
</div>

<link rel="stylesheet" href="css/products.css">
<script>
       
    document.addEventListener('DOMContentLoaded', function() {
        
        const messageInput = document.getElementById('orderMessage');
        const charCount = document.getElementById('messageCharCount');
        
        if (messageInput && charCount) {
            messageInput.addEventListener('input', function() {
                const count = this.value.length;
                charCount.textContent = count;
                
                
                if (count > 1000) {
                    this.style.borderColor = 'var(--danger-color)';
                    charCount.style.color = 'var(--danger-color)';
                    document.getElementById('messageError').textContent = 'الرسالة طويلة جداً (الحد الأقصى 1000 حرف)';
                } else {
                    this.style.borderColor = '';
                    charCount.style.color = 'var(--text-secondary)';
                    document.getElementById('messageError').textContent = '';
                    
                   
                    if (!validateMessageContent(this.value)) {
                        document.getElementById('messageError').textContent = 'الرسالة تحتوي على محتوى غير مسموح به';
                    }
                }
            });
            
            
            messageInput.addEventListener('blur', function() {
                this.value = this.value.trim();
                charCount.textContent = this.value.length;
                validateMessageContent(this.value);
            });
        }
        
       
        function validateMessageContent(text) {
            if (!text) return false;

            
            const dangerousPatterns = [
                /<script/i, /javascript:/i, /onclick/i, /onload/i, /onerror/i,
                /data:/i, /vbscript:/i, /<iframe/i, /<object/i, /<embed/i,
                /<applet/i, /http:\/\//i, /https:\/\//i, /ftp:\/\//i,
                /mailto:/i, /tel:/i, /sms:/i, /\.php$/i, /\.exe$/i,
                /\.js$/i, /\.html?$/i, /\[url\]/i, /\[link\]/i,
                /\[img\]/i, /www\./i, /<a\s+href/i, /<img/i,
                /\.(jpg|jpeg|png|gif|bmp|pdf|doc|docx|xls|xlsx)/i,
                /\blink\b/i, /\burl\b/i, /\bhref\b/i, /\bsrc\b/i
            ];

            for (const pattern of dangerousPatterns) {
                if (pattern.test(text)) {
                    return false;
                }
            }

            
            let supportsUnicodeProperty = false;
            try {
                new RegExp('\\p{Script=Arabic}', 'u');
                supportsUnicodeProperty = true;
            } catch (e) {
                supportsUnicodeProperty = false;
            }

            if (supportsUnicodeProperty) {
                const allowedRegex = new RegExp('^(?:\\p{Script=Arabic}|\\p{Script=Latin}|\\s)+$', 'u');
                if (!allowedRegex.test(text)) return false;
            } else {
                const fallback = /^[A-Za-z\u0600-\u06FF\s]+$/u;
                if (!fallback.test(text)) return false;
            }

            return true;
        }
        
        
        const orderForm = document.getElementById('orderForm');
        const submitOrderBtn = document.getElementById('submitOrderBtn');
        
        if (orderForm) {
            orderForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const message = messageInput ? messageInput.value.trim() : '';
                let isValid = true;

                
                if (message.length === 0) {
                    document.getElementById('messageError').textContent = 'الرجاء إدخال رسالة';
                    isValid = false;
                } else if (message.length > 1000) {
                    document.getElementById('messageError').textContent = 'الرسالة طويلة جداً (الحد الأقصى 1000 حرف)';
                    isValid = false;
                } else if (!validateMessageContent(message)) {
                    document.getElementById('messageError').textContent = 'الرسالة يجب أن تحتوي أحرفاً عربية أو إنجليزية فقط، بدون روابط أو ملفات';
                    isValid = false;
                }
                
                if (isValid) {
                    
                    if (submitOrderBtn) {
                        submitOrderBtn.disabled = true;
                        submitOrderBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
                    }
                    
                    
                    this.submit();
                } else {
                    showToast('يرجى تصحيح الأخطاء في النموذج', 'error');
                }
            });
        }

       
        const orderBtn = document.getElementById('orderBtn');
        if (orderBtn) {
            orderBtn.addEventListener('click', function(e) {
                const pid = this.dataset.productId;
                if (window.orderProduct && typeof window.orderProduct === 'function') {
                    window.orderProduct(pid);
                } else {
                    // fallback: افتح المودال مباشرة
                    const modal = document.getElementById('orderModal');
                    if (modal) {
                        modal.style.display = 'block';
                        document.body.style.overflow = 'hidden';
                    }
                }
            });
        }
    });

    
    window.orderProduct = function(productId) {
       
        <?php if (is_logged_in()): ?>
            document.getElementById('orderModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        <?php else: ?>
            showToast('يجب تسجيل الدخول أولاً', 'warning');
            setTimeout(() => {
                window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
            }, 1500);
        <?php endif; ?>
    }

    window.closeOrderModal = function() {
        document.getElementById('orderModal').style.display = 'none';
        document.body.style.overflow = 'auto';
        
        
        const messageInput = document.getElementById('orderMessage');
        if (messageInput) {
            messageInput.value = '';
            document.getElementById('messageCharCount').textContent = '0';
            document.getElementById('messageError').textContent = '';
        }
        
        
        const submitOrderBtn = document.getElementById('submitOrderBtn');
        if (submitOrderBtn) {
            submitOrderBtn.disabled = false;
            submitOrderBtn.innerHTML = '<i class="fas fa-paper-plane"></i> إرسال الطلب';
        }
    }

    function shareProduct() {
        const url = window.location.href;
        const title = '<?php echo htmlspecialchars($product['name']); ?>';
        const text = 'تفضل بزيارة هذا المنتج الرائع';
        
        if (navigator.share) {
            navigator.share({
                title: title,
                text: text,
                url: url
            }).then(() => {
                showToast('تمت المشاركة بنجاح', 'success');
            }).catch(err => {
                console.log('Error sharing:', err);
            });
        } else {
           
            navigator.clipboard.writeText(url)
                .then(() => {
                    showToast('تم نسخ الرابط إلى الحافظة', 'success');
                })
                .catch(err => {
                    
                    const tempInput = document.createElement('input');
                    tempInput.value = url;
                    document.body.appendChild(tempInput);
                    tempInput.select();
                    document.execCommand('copy');
                    document.body.removeChild(tempInput);
                    showToast('تم نسخ الرابط', 'success');
                });
        }
    }

   
    window.onclick = function(event) {
        const modal = document.getElementById('orderModal');
        if (event.target == modal) {
            closeOrderModal();
        }
    }


    function showToast(message, type = 'info') {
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
            padding: 12px 20px;
            background: ${colors[type] || colors.info};
            color: white;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 9999;
            font-weight: bold;
            animation: slideIn 0.3s ease;
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    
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
</script>

<?php
require_once 'includes/footer.php';
?>