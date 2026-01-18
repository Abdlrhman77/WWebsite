<?php
require_once 'includes/config.php';

$page_title = 'الصفحة الرئيسية';


$stmt = $pdo->prepare("SELECT * FROM products WHERE show_in_slider = 1 ORDER BY created_at DESC LIMIT 4");
$stmt->execute();
$slider_products = $stmt->fetchAll();


$stmt = $pdo->prepare("SELECT * FROM products ORDER BY created_at DESC LIMIT 6");
$stmt->execute();
$latest_products = $stmt->fetchAll();

require_once 'includes/header.php';
?>
<link rel="stylesheet" href="css/products.css">


<section class="hero page-header">
    <div class="hero-content">
        <h1>مرحباً بكم في موقعنا</h1>
        <p>نحن نقدم أفضل الخدمات والمنتجات لعملائنا الكرام</p>
        <?php if (!is_logged_in()): ?>
            <a href="login.php" class="cta-button">انضم إلينا</a>
        <?php else: ?>
            <a href="products.php" class="cta-button">تصفح المنتجات</a>
        <?php endif; ?>
    </div>
</section>


<section class="modern-slider-section">
    <div class="container">
        <div class="section-header">
            <h2><i class="fas fa-star"></i> المنتجات المميزة</h2>
            <p>أفضل التصاميم والعروض الحصرية</p>
        </div>
        
        <?php if (empty($slider_products)): ?>
            <div class="no-slider-card">
                <div class="no-slider-icon">
                    <i class="fas fa-images fa-3x"></i>
                </div>
                <h3>لا توجد منتجات مميزة حالياً</h3>
                <p>يمكنك إضافة منتجات مميزة من لوحة التحكم</p>
                <?php if (is_admin()): ?>
                    <a href="dashboard/add.php" class="modern-btn">
                        <i class="fas fa-plus-circle"></i> إضافة منتج مميز
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="modern-slider" id="modernSlider">
                <?php foreach ($slider_products as $index => $product): ?>
                    <div class="modern-slide <?php echo $index === 0 ? 'active' : ''; ?>" 
                         data-index="<?php echo $index; ?>">
                        
                        <?php
                        
                        $image_path = 'images/slide1.jpg';
                        if (!empty($product['image'])) {
                            $filename = basename($product['image']);
                            $test_path = 'uploads/products/' . $filename;
                            
                            if (file_exists($test_path)) {
                                $image_path = $test_path;
                            } elseif (file_exists($product['image'])) {
                                $image_path = $product['image'];
                            }
                        }
                        ?>
                        
                        
                        <div class="slide-bg">
                            <img src="<?php echo $image_path; ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 onerror="this.src='images/slide1.jpg';">
                            <div class="slide-overlay"></div>
                        </div>
                        
                        
                        <div class="modern-slide-content">
                            <span class="featured-badge">
                                <i class="fas fa-crown"></i> مميز
                            </span>
                            
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            
                            <p class="slide-excerpt">
                                <?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 120)) . '...'; ?>
                            </p>
                            
                            <div class="slide-meta">
                                <div class="price-tag">
                                    <i class="fas fa-tag"></i>
                                    <span><?php echo number_format($product['price'], 2); ?> SAR</span>
                                </div>
                                
                                <div class="slide-date">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span><?php echo date('Y/m/d', strtotime($product['created_at'])); ?></span>
                                </div>
                            </div>
                            
                            <div class="slide-actions">
                                <a href="product_details.php?id=<?php echo $product['id']; ?>" 
                                   class="view-details-btn">
                                    <i class="fas fa-eye"></i> عرض التفاصيل
                                </a>
                                
                                <?php if (is_logged_in()): ?>
                                    <a href="customer/orders.php?product_id=<?php echo $product['id']; ?>" 
                                       class="order-now-btn">
                                        <i class="fas fa-shopping-cart"></i> طلب الآن
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
           
            <button class="modern-nav prev-nav">
                <i class="fas fa-chevron-right"></i>
            </button>
            <button class="modern-nav next-nav">
                <i class="fas fa-chevron-left"></i>
            </button>
            
           
            <div class="modern-dots">
                <?php foreach ($slider_products as $index => $product): ?>
                    <button class="modern-dot <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>">
                        <span></span>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>


<section class="modern-products-section">
    <div class="container">
        <div class="section-header">
            <h2><i class="fas fa-bolt"></i> أحدث التصاميم</h2>
            <a href="products.php" class="view-all-link">
                عرض جميع المنتجات <i class="fas fa-arrow-left"></i>
            </a>
        </div>
        
        <?php if (empty($latest_products)): ?>
            <div class="no-products-card">
                <div class="no-products-icon">
                    <i class="fas fa-box-open fa-3x"></i>
                </div>
                <h3>لا توجد منتجات حالياً</h3>
                <p>كن أول من يضيف منتجات إلى المتجر</p>
                <?php if (is_admin()): ?>
                    <a href="dashboard/add.php" class="modern-btn">
                        <i class="fas fa-plus-circle"></i> إضافة منتج جديد
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="modern-products-grid">
                <?php foreach ($latest_products as $product): ?>
                    <div class="modern-product-card">
                        <div class="product-image-container">
                            <?php
                            $image_src = 'images/default-product.jpg';
                            if (!empty($product['image'])) {
                                $filename = basename($product['image']);
                                $test_path = 'uploads/products/' . $filename;
                                
                                if (file_exists($test_path)) {
                                    $image_src = $test_path;
                                }
                            }
                            ?>
                            
                            <img src="<?php echo $image_src; ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="product-image"
                                 onerror="this.src='images/default-product.jpg';">
                            
                            <?php if ($product['show_in_slider']): ?>
                                <div class="product-badge" title="تصميم مميز">
                                    <i class="fas fa-star"></i> مميز
                                </div>
                            <?php endif; ?>
                            
                            <div class="product-overlay">
                                <a href="product_details.php?id=<?php echo $product['id']; ?>" 
                                   class="quick-view-btn" title="عرض التفاصيل">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if (is_logged_in()): ?>
                                    <a href="customer/orders.php?product_id=<?php echo $product['id']; ?>" 
                                       class="quick-order-btn" title="طلب المنتج">
                                        <i class="fas fa-cart-plus"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="product-card-body">
                            <h3 class="product-title">
                                <a href="product_details.php?id=<?php echo $product['id']; ?>">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </a>
                            </h3>
                            
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 100)) . '...'; ?>
                            </p>
                            
                            <div class="product-meta-info">
                                <span class="meta-info-item">
                                    <i class="far fa-clock"></i>
                                    <?php echo date('d/m/Y', strtotime($product['created_at'])); ?>
                                </span>
                                
                                <span class="meta-info-item">
                                    <i class="fas fa-tag"></i>
                                    <?php echo number_format($product['price'], 2); ?> SAR
                                </span>
                            </div>
                        </div>
                        
                        <div class="product-card-footer">
                            <div class="product-price">
                                <span class="price-value"><?php echo number_format($product['price'], 2); ?></span>
                                <span class="price-label">SAR</span>
                            </div>
                            
                            <div class="product-actions">
                                <a href="product_details.php?id=<?php echo $product['id']; ?>" 
                                   class="view-product-btn">
                                    <i class="fas fa-eye"></i> عرض
                                </a>
                                
                                <?php if (is_logged_in()): ?>
                                    <a href="customer/orders.php?product_id=<?php echo $product['id']; ?>" 
                                       class="view-product-btn">
                                        <i class="fas fa-cart-plus"></i> طلب
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>


<script src="js/home.js"></script>

<?php
require_once 'includes/footer.php';
?>