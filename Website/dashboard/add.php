<?php
require_once '../includes/config.php';

// التحقق من صلاحيات المدير
if (!is_admin()) {
    $_SESSION['message'] = 'ليس لديك صلاحية للوصول إلى هذه الصفحة';
    $_SESSION['message_type'] = 'error';
    redirect('../index.php');
}

$page_title = 'إضافة منتج جديد';
$is_edit = false;
$product = null;

// التحقق إذا كان تعديل منتج موجود
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $product_id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if ($product) {
        $is_edit = true;
        $page_title = 'تعديل المنتج: ' . htmlspecialchars($product['name']);
    }
}

// معالجة حفظ المنتج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean_input($_POST['name']);
    $description = clean_input($_POST['description']);
    $price = floatval($_POST['price']);
    $show_in_slider = isset($_POST['show_in_slider']) ? 1 : 0;
    
    $errors = [];
    
    // التحقق من المدخلات
    if (empty($name) || strlen($name) < 2) {
        $errors[] = 'اسم المنتج يجب أن يكون حرفين على الأقل';
    }
    
    if (empty($description) || strlen($description) < 10) {
        $errors[] = 'وصف المنتج يجب أن يكون 10 أحرف على الأقل';
    }
    
    if ($price <= 0) {
        $errors[] = 'السعر يجب أن يكون أكبر من صفر';
    }
    
    // معالجة الصورة
    $image_path = $product ? ($product['image'] ?? '') : '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/products/';
        
        // إنشاء المجلد إذا لم يكن موجوداً
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // معلومات الملف
        $file_name = $_FILES['image']['name'];
        $file_tmp = $_FILES['image']['tmp_name'];
        $file_size = $_FILES['image']['size'];
        $file_error = $_FILES['image']['error'];
        
        // التحقق من الأخطاء
        if ($file_error !== UPLOAD_ERR_OK) {
            $errors[] = 'حدث خطأ أثناء رفع الصورة: ' . $file_error;
        } else {
            // التحقق من نوع الملف
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            $file_type = finfo_file($file_info, $file_tmp);
            finfo_close($file_info);
            
            if (!in_array($file_type, $allowed_types)) {
                $errors[] = 'نوع الملف غير مدعوم. فقط JPEG, PNG, GIF, WebP';
            } elseif ($file_size > 5 * 1024 * 1024) {
                $errors[] = 'حجم الملف كبير جداً. الحد الأقصى 5MB';
            } else {
                // إنشاء اسم فريد للملف
                $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
                $new_file_name = uniqid('product_', true) . '.' . $file_ext;
                $destination = $upload_dir . $new_file_name;
                
                // نقل الملف
                if (move_uploaded_file($file_tmp, $destination)) {
                    // حفظ المسار النسبي فقط
                    $image_path = 'uploads/products/' . $new_file_name;
                } else {
                    $errors[] = 'فشل رفع الصورة';
                }
            }
        }
    }
    
    if (empty($errors)) {
        try {
            if ($is_edit && $product) {
                // تحديث المنتج الموجود
                $sql = "UPDATE products SET 
                        name = ?, 
                        description = ?, 
                        price = ?, 
                        show_in_slider = ?, 
                        updated_at = CURRENT_TIMESTAMP";
                
                $params = [$name, $description, $price, $show_in_slider];
                
                if ($image_path) {
                    $sql .= ", image = ?";
                    $params[] = $image_path;
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $product['id'];
                
                $stmt = $pdo->prepare($sql);
                $success = $stmt->execute($params);
                
                if ($success) {
                    $_SESSION['message'] = 'تم تحديث المنتج بنجاح';
                    $_SESSION['message_type'] = 'success';
                    redirect('manage.php');
                }
            } else {
                // إضافة منتج جديد
                $stmt = $pdo->prepare("
                    INSERT INTO products (name, description, price, image, show_in_slider, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $success = $stmt->execute([
                    $name, 
                    $description, 
                    $price, 
                    $image_path, 
                    $show_in_slider,
                    $_SESSION['user_id']
                ]);
                
                if ($success) {
                    $_SESSION['message'] = 'تم إضافة المنتج بنجاح';
                    $_SESSION['message_type'] = 'success';
                    redirect('manage.php');
                }
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = 'حدث خطأ في الخادم: ' . $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }
    } else {
        $_SESSION['message'] = implode('<br>', $errors);
        $_SESSION['message_type'] = 'error';
    }
}

require_once '../includes/header.php';
?>

<div class="dashboard-main">
    <div class="dashboard-container">
        <!-- الشريط الجانبي -->
        <aside class="dashboard-sidebar">
            <h3>لوحة التحكم</h3>
            <ul class="sidebar-menu">
                <li><a href="index.php"><i class="fas fa-home"></i> نظرة عامة</a></li>
                <li><a href="add.php" class="active"><i class="fas fa-plus-circle"></i> إضافة منتج</a></li>
                <li><a href="manage.php"><i class="fas fa-boxes"></i> إدارة المنتجات</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> إدارة المستخدمين</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> الإعدادات</a></li>
                <li><a href="/Website/logout.php" id="logoutButton" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
                </a></li>
            </ul>
        </aside>

        <div class="dashboard-content">
            <div class="page-header">
                <h1><?php echo $page_title; ?></h1>
                <p>أضف منتجاً جديداً أو قم بتعديل منتج حالي</p>
            </div>

            <div class="form-container">
                <form id="productForm" method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">اسم المنتج *</label>
                            <input type="text" id="name" name="name" required
                                   value="<?php echo $product ? htmlspecialchars($product['name']) : ''; ?>"
                                   placeholder="أدخل اسم المنتج">
                            <span class="error-message" id="nameError"></span>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">السعر (SAR) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0.01" required
                                   value="<?php echo $product ? number_format($product['price'], 2) : ''; ?>"
                                   placeholder="0.00">
                            <span class="error-message" id="priceError"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">وصف المنتج *</label>
                        <textarea id="description" name="description" rows="5" required
                                  placeholder="أدخل وصفاً تفصيلياً للمنتج"><?php echo $product ? htmlspecialchars($product['description']) : ''; ?></textarea>
                        <span class="error-message" id="descriptionError"></span>
                        <small class="char-count">عدد الأحرف: <span id="descCharCount">0</span></small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="image">صورة المنتج <?php echo !$is_edit ? '*' : ''; ?></label>
                            <div class="file-upload">
                                <input type="file" id="image" name="image" accept="image/*" 
                                       <?php echo !$is_edit ? 'required' : ''; ?>
                                       onchange="previewImage(this)">
                                <label for="image" class="upload-label">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span>اختر صورة</span>
                                </label>
                                <small>الحد الأقصى: 5MB، الصيغ المدعومة: JPG, PNG, GIF, WebP</small>
                            </div>
                            <span class="error-message" id="imageError"></span>
                        </div>
                        
                        <div class="form-group">
                            <label>معاينة الصورة</label>
                            <div class="image-preview">
                                <?php 
                                $preview_image = '../images/placeholder.jpg';
                                if ($product && $product['image']) {
                                    if (strpos($product['image'], 'data:image') === 0) {
                                        $preview_image = $product['image'];
                                    } else {
                                        $preview_image = get_dashboard_image($product['image']);
                                    }
                                }
                                ?>
                                <img id="imagePreview" 
                                     src="<?php echo $preview_image; ?>" 
                                     alt="معاينة الصورة">
                                <div class="preview-text" id="previewText">
                                    <?php echo ($product && $product['image']) ? '' : 'سيظهر معاينة الصورة هنا'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group setting-item-horizontal">
                        <div class="setting-info">
                            <h3>عرض في السلايدر</h3>
                            <p>هل تريد عرض هذا المنتج في شريط الصور بالصفحة الرئيسية؟</p>
                        </div>
                        <div class="setting-control">
                            <label class="toggle-switch">
                                <input type="checkbox" id="showInSlider" name="show_in_slider" 
                                       <?php echo $product && $product['show_in_slider'] ? 'checked' : ''; ?>>
                                <span class="slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-save"></i> 
                            <?php echo $is_edit ? 'تحديث المنتج' : 'إضافة المنتج'; ?>
                        </button>
                        <a href="manage.php" class="cancel-btn">
                            <i class="fas fa-times"></i> إلغاء
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 500;
        color: var(--text-color);
    }

    .form-group input,
    .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 2px solid var(--border-color);
        border-radius: var(--border-radius);
        background: var(--bg-color);
        color: var(--text-color);
        font-size: 1rem;
        transition: var(--transition);
    }

    .form-group input:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(var(--primary-color-rgb), 0.1);
    }

    .char-count {
        display: block;
        text-align: left;
        margin-top: 5px;
        font-size: 0.85rem;
        color: var(--secondary-color);
    }

    .file-upload {
        border: 2px dashed var(--border-color);
        border-radius: var(--border-radius);
        padding: 2rem;
        text-align: center;
        cursor: pointer;
        transition: var(--transition);
        background: var(--bg-color);
    }

    .file-upload:hover {
        border-color: var(--primary-color);
        background: rgba(var(--primary-color-rgb), 0.05);
    }

    .file-upload input[type="file"] {
        display: none;
    }

    .upload-label {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        cursor: pointer;
    }

    .upload-label i {
        font-size: 2.5rem;
        color: var(--primary-color);
    }

    .upload-label span {
        font-size: 1.1rem;
        font-weight: 500;
        color: var(--text-color);
    }

    .file-upload small {
        display: block;
        margin-top: 10px;
        color: var(--secondary-color);
        font-size: 0.9rem;
    }

    .image-preview {
        width: 100%;
        height: 200px;
        border: 2px solid var(--border-color);
        border-radius: var(--border-radius);
        overflow: hidden;
        position: relative;
        background: var(--light-color);
    }

    .image-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: none;
    }

    .preview-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        color: var(--secondary-color);
        text-align: center;
    }

    .image-preview img:not([src=""]) {
        display: block;
    }

    .image-preview img:not([src=""]) + .preview-text {
        display: none;
    }

    .setting-item-horizontal {
        background: var(--light-color);
        padding: 1.5rem;
        border-radius: var(--border-radius);
        margin: 2rem 0;
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
    }
</style>

<script>
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const previewText = document.getElementById('previewText');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            previewText.style.display = 'none';
        }
        
        reader.readAsDataURL(input.files[0]);
        
      
        const file = input.files[0];
        const maxSize = 5 * 1024 * 1024; // 5MB
        
        if (file.size > maxSize) {
            showToast('حجم الصورة كبير جداً (الحد الأقصى 5MB)', 'error');
            input.value = '';
            preview.src = '../images/placeholder.jpg';
            preview.style.display = 'none';
            previewText.style.display = 'block';
        }
    }
}


document.getElementById('description')?.addEventListener('input', function() {
    const charCount = this.value.length;
    document.getElementById('descCharCount').textContent = charCount;
    
    if (charCount > 1000) {
        this.style.borderColor = 'var(--danger-color)';
        document.getElementById('descCharCount').style.color = 'var(--danger-color)';
    } else {
        this.style.borderColor = 'var(--border-color)';
        document.getElementById('descCharCount').style.color = 'var(--secondary-color)';
    }
});

// التحقق من النموذج
document.getElementById('productForm')?.addEventListener('submit', function(e) {
    let isValid = true;
    
    // مسح أخطاء سابقة
    document.querySelectorAll('.error-message').forEach(el => {
        el.textContent = '';
    });
    
    const name = document.getElementById('name').value.trim();
    const description = document.getElementById('description').value.trim();
    const price = parseFloat(document.getElementById('price').value);
    const imageInput = document.getElementById('image');
    const isEdit = <?php echo $is_edit ? 'true' : 'false'; ?>;
    
    // التحقق من الاسم
    if (name.length < 2) {
        document.getElementById('nameError').textContent = 'اسم المنتج يجب أن يكون حرفين على الأقل';
        isValid = false;
    }
    
    // التحقق من الوصف
    if (description.length < 10) {
        document.getElementById('descriptionError').textContent = 'وصف المنتج يجب أن يكون 10 أحرف على الأقل';
        isValid = false;
    }
    
    if (description.length > 1000) {
        document.getElementById('descriptionError').textContent = 'وصف المنتج طويل جداً (1000 حرف كحد أقصى)';
        isValid = false;
    }
    
    // التحقق من السعر
    if (isNaN(price) || price <= 0) {
        document.getElementById('priceError').textContent = 'السعر يجب أن يكون رقم أكبر من صفر';
        isValid = false;
    }
    
    // التحقق من الصورة
    if (!isEdit && (!imageInput.files || imageInput.files.length === 0)) {
        document.getElementById('imageError').textContent = 'صورة المنتج مطلوبة';
        isValid = false;
    }
    
    if (isValid) {
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...';
        submitBtn.disabled = true;
    } else {
        e.preventDefault();
        showToast('يوجد أخطاء في النموذج', 'error');
    }
});
</script>

<?php
require_once '../includes/footer.php';
?>