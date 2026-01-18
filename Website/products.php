<?php
require_once 'includes/config.php';

$page_title = 'منتجاتنا';


try {
    
    $price_info_stmt = $pdo->query("SELECT MIN(price) as min_price, MAX(price) as max_price FROM products");
    $price_info = $price_info_stmt->fetch();
    
    $absolute_min_price = $price_info['min_price'] ?: 0;
    $absolute_max_price = $price_info['max_price'] ?: 10000;
    
    error_log("🔍 معلومات الأسعار - الأدنى: " . $absolute_min_price . ", الأعلى: " . $absolute_max_price);
    
} catch (PDOException $e) {
    error_log("خطأ في جلب معلومات الأسعار: " . $e->getMessage());
    $absolute_min_price = 0;
    $absolute_max_price = 10000;
}


$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$category = isset($_GET['category']) ? clean_input($_GET['category']) : 'all';


$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : $absolute_min_price;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : $absolute_max_price;

if ($max_price < $min_price) {
    $temp = $max_price;
    $max_price = $min_price;
    $min_price = $temp;
}

$sort = isset($_GET['sort']) ? clean_input($_GET['sort']) : 'newest';


$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($category !== 'all') {
   
}

$sql .= " AND price BETWEEN ? AND ?";
$params[] = $min_price;
$params[] = $max_price;


switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY price DESC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY name ASC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY name DESC";
        break;
    default: // newest
        $sql .= " ORDER BY created_at DESC";
}


try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
    
    error_log(" تم جلب " . count($products) . " منتج");
    error_log(" نطاق السعر المطبق: من " . $min_price . " إلى " . $max_price);
    
} catch (PDOException $e) {
    error_log("خطأ في جلب المنتجات: " . $e->getMessage());
    $products = [];
}

require_once 'includes/header.php';
?>
<link rel="stylesheet" href="css/products.css">


<style>

    .price-filter-container {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    
    .price-range-inputs {
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .price-input-group {
        flex: 1;
    }
    
    .price-input-group label {
        display: block;
        margin-bottom: 5px;
        font-size: 0.9rem;
        color: var(--text-secondary);
    }
    
    .price-input {
        width: 100%;
        padding: 10px 15px;
        border: 2px solid var(--border-color);
        border-radius: 8px;
        font-size: 1rem;
        text-align: center;
        direction: ltr;
    }
    
    .price-slider-container {
        margin-top: 15px;
    }
    
    .price-range-display {
        display: flex;
        justify-content: space-between;
        margin-top: 10px;
        color: var(--text-secondary);
        font-size: 0.9rem;
    }
    
    .price-statistics {
        background: var(--light-color);
        padding: 15px;
        border-radius: 10px;
        margin-top: 15px;
        border: 1px solid var(--border-color);
    }
    
    .stat-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 5px;
    }
    
    .stat-label {
        color: var(--text-secondary);
    }
    
    .stat-value {
        color: var(--primary-color);
        font-weight: bold;
    }
    
</style>



<section class="page-header">
    <div class="container">
        <h1>منتجاتنا</h1>
        <p>اكتشف مجموعة واسعة من المنتجات المميزة</p>
    </div>
</section>


<section class="filters-section">
    <div class="container">
        <div class="filters-container">
            <form method="GET" class="filters-form" id="filtersForm">
                <!-- بحث -->
                <div class="filter-group search-group">
                    <label for="search"><i class="fas fa-search"></i> البحث عن منتج</label>
                    <input type="text" 
                           id="search" 
                           name="search" 
                           class="filter-input" 
                           placeholder="اكتب اسم المنتج..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
                
                
                <div class="filter-group">
                    <label for="sort"><i class="fas fa-sort"></i> ترتيب حسب</label>
                    <select name="sort" id="sort" class="filter-input">
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>الأحدث أولاً</option>
                        <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>السعر: من الأقل للأعلى</option>
                        <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>السعر: من الأعلى للأقل</option>
                        <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>الاسم: أ-ي</option>
                        <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>الاسم: ي-أ</option>
                    </select>
                </div>
                
                
                <div class="filter-group">
                    <label><i class="fas fa-tag"></i> نطاق السعر</label>
                    <div class="price-filter-container">
                        
                        <div class="price-range-inputs">
                            <div class="price-input-group">
                                <label>الحد الأدنى (SAR)</label>
                                <input type="number" 
                                       id="min_price_input" 
                                       name="min_price" 
                                       class="price-input" 
                                       min="<?php echo $absolute_min_price; ?>" 
                                       max="<?php echo $absolute_max_price; ?>" 
                                       value="<?php echo $min_price; ?>"
                                       step="0.01"
                                       onchange="updatePriceSlider()">
                            </div>
                            
                            <div style="color: var(--text-secondary);">إلى</div>
                            
                            <div class="price-input-group">
                                <label>الحد الأقصى (SAR)</label>
                                <input type="number" 
                                       id="max_price_input" 
                                       name="max_price" 
                                       class="price-input" 
                                       min="<?php echo $absolute_min_price; ?>" 
                                       max="<?php echo $absolute_max_price; ?>" 
                                       value="<?php echo $max_price; ?>"
                                       step="0.01"
                                       onchange="updatePriceSlider()">
                            </div>
                        </div>
                        
                       
                        <div class="price-slider-container">
                            <input type="range" 
                                   id="price_range_min" 
                                   class="range-slider" 
                                   min="<?php echo $absolute_min_price; ?>" 
                                   max="<?php echo $absolute_max_price; ?>" 
                                   value="<?php echo $min_price; ?>"
                                   step="100"
                                   oninput="updatePriceInputs('min', this.value)">
                            
                            <input type="range" 
                                   id="price_range_max" 
                                   class="range-slider" 
                                   min="<?php echo $absolute_min_price; ?>" 
                                   max="<?php echo $absolute_max_price; ?>" 
                                   value="<?php echo $max_price; ?>"
                                   step="100"
                                   oninput="updatePriceInputs('max', this.value)">
                            
                            <div class="price-range-display">
                                <span id="min_price_display"><?php echo number_format($min_price, 2); ?> SAR</span>
                                <span id="max_price_display"><?php echo number_format($max_price, 2); ?> SAR</span>
                            </div>
                        </div>
                        
                        
                    </div>
                </div>
                
               
                <div class="form-actions">
                    <button type="submit" class="filter-submit-btn">
                        <i class="fas fa-filter"></i> تطبيق الفلاتر
                    </button>
                    <a href="products.php" class="reset-btn">
                        <i class="fas fa-redo"></i> عرض الكل
                    </a>
                </div>
            </form>
        </div>
    </div>
</section>


<section class="products-section">
    <div class="container">
        <div class="products-header">
            <h2><i class="fas fa-box-open"></i> جميع المنتجات</h2>
            <span class="products-count">عرض <?php echo count($products); ?> منتج</span>
        </div>
        
        <?php if (empty($products)): ?>
            <div class="no-products-card">
                <div class="no-products-icon">
                    <i class="fas fa-search fa-3x"></i>
                </div>
                <h3>لا توجد منتجات في نطاق السعر المحدد</h3>
                <p>حاول تغيير نطاق السعر أو الفلاتر الأخرى</p>
                <button onclick="resetPriceFilter()" class="cta-button">
                    <i class="fas fa-redo"></i> عرض جميع المنتجات
                </button>
            </div>
        <?php else: ?>
            <div class="products-grid" id="productsGrid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-image-container">
                            <?php
                            $image_src = 'images/default-product.jpg';
                            if (!empty($product['image'])) {
                                $filename = basename($product['image']);
                                $test_path = 'uploads/products/' . $filename;
                                
                                if (file_exists($test_path)) {
                                    $image_src = $test_path;
                                } elseif (file_exists($product['image'])) {
                                    $image_src = $product['image'];
                                }
                            }
                            ?>
                            
                            <img src="<?php echo $image_src; ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="product-image"
                                 onerror="this.src='images/default-product.jpg';">
                            
                            <?php if (isset($product['show_in_slider']) && $product['show_in_slider']): ?>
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
                                       class="order-product-btn">
                                        <i class="fas fa-cart-plus"></i> طلب
                                    </a>
                                <?php else: ?>
                                    <a href="login.php" class="order-product-btn">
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

<script>

const ABSOLUTE_MIN_PRICE = <?php echo $absolute_min_price; ?>;
const ABSOLUTE_MAX_PRICE = <?php echo $absolute_max_price; ?>;

// تحديث المدخلات عند تغيير السلايدر
function updatePriceInputs(type, value) {
    const minInput = document.getElementById('min_price_input');
    const maxInput = document.getElementById('max_price_input');
    const minSlider = document.getElementById('price_range_min');
    const maxSlider = document.getElementById('price_range_max');
    const minDisplay = document.getElementById('min_price_display');
    const maxDisplay = document.getElementById('max_price_display');
    
    if (type === 'min') {
        // التأكد من أن الحد الأدنى لا يتجاوز الحد الأقصى
        const maxValue = parseFloat(maxInput.value);
        const newMin = Math.min(parseFloat(value), maxValue - 1);
        
        minInput.value = newMin.toFixed(2);
        minSlider.value = newMin;
        minDisplay.textContent = formatPrice(newMin) + ' SAR';
        
        
        if (newMin >= maxValue) {
            maxInput.value = (newMin + 1).toFixed(2);
            maxSlider.value = newMin + 1;
            maxDisplay.textContent = formatPrice(newMin + 1) + ' SAR';
        }
    } else if (type === 'max') {
        
        const minValue = parseFloat(minInput.value);
        const newMax = Math.max(parseFloat(value), minValue + 1);
        
        maxInput.value = newMax.toFixed(2);
        maxSlider.value = newMax;
        maxDisplay.textContent = formatPrice(newMax) + ' SAR';
        
       
        if (newMax <= minValue) {
            minInput.value = (newMax - 1).toFixed(2);
            minSlider.value = newMax - 1;
            minDisplay.textContent = formatPrice(newMax - 1) + ' SAR';
        }
    }
}


function updatePriceSlider() {
    const minInput = document.getElementById('min_price_input');
    const maxInput = document.getElementById('max_price_input');
    const minSlider = document.getElementById('price_range_min');
    const maxSlider = document.getElementById('price_range_max');
    const minDisplay = document.getElementById('min_price_display');
    const maxDisplay = document.getElementById('max_price_display');
    
    let minValue = parseFloat(minInput.value);
    let maxValue = parseFloat(maxInput.value);
    
    
    if (minValue < ABSOLUTE_MIN_PRICE) minValue = ABSOLUTE_MIN_PRICE;
    if (maxValue > ABSOLUTE_MAX_PRICE) maxValue = ABSOLUTE_MAX_PRICE;
    if (minValue > maxValue) {
        
        const temp = minValue;
        minValue = maxValue;
        maxValue = temp;
    }
    
    
    minInput.value = minValue.toFixed(2);
    maxInput.value = maxValue.toFixed(2);
    minSlider.value = minValue;
    maxSlider.value = maxValue;
    minDisplay.textContent = formatPrice(minValue) + ' SAR';
    maxDisplay.textContent = formatPrice(maxValue) + ' SAR';
}


function formatPrice(price) {
    return new Intl.NumberFormat('ar-SA', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(price);
}


function resetPriceFilter() {
    const minInput = document.getElementById('min_price_input');
    const maxInput = document.getElementById('max_price_input');
    const minSlider = document.getElementById('price_range_min');
    const maxSlider = document.getElementById('price_range_max');
    const minDisplay = document.getElementById('min_price_display');
    const maxDisplay = document.getElementById('max_price_display');
    
    minInput.value = ABSOLUTE_MIN_PRICE.toFixed(2);
    maxInput.value = ABSOLUTE_MAX_PRICE.toFixed(2);
    minSlider.value = ABSOLUTE_MIN_PRICE;
    maxSlider.value = ABSOLUTE_MAX_PRICE;
    minDisplay.textContent = formatPrice(ABSOLUTE_MIN_PRICE) + ' SAR';
    maxDisplay.textContent = formatPrice(ABSOLUTE_MAX_PRICE) + ' SAR';
    
    
    document.getElementById('filtersForm').submit();
}


document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ صفحة المنتجات محملة');
    console.log('💰 نطاق الأسعار: من ' + ABSOLUTE_MIN_PRICE + ' إلى ' + ABSOLUTE_MAX_PRICE);
    
    
    updatePriceSlider();
    
   
    const productCards = document.querySelectorAll('.product-card');
    productCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-10px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
    
    
    const productsGrid = document.getElementById('productsGrid');
    if (productsGrid) {
        productsGrid.style.display = 'grid';
    }
    
   
    const sortSelect = document.getElementById('sort');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            this.form.submit();
        });
    }
});


function checkForPriceUpdates() {
    
    console.log('🔍 التحقق من تحديثات الأسعار...');
}


setInterval(checkForPriceUpdates, 30000);
</script>

<?php
require_once 'includes/footer.php';
?>