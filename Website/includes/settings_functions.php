<?php
// دوال لإدارة الإعدادات

function get_setting($key, $default = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT setting_value, setting_type FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $setting = $stmt->fetch();
        
        if ($setting) {
            // تحويل القيمة حسب النوع
            switch ($setting['setting_type']) {
                case 'number':
                    return (int) $setting['setting_value'];
                case 'boolean':
                    return (bool) $setting['setting_value'];
                case 'json':
                    return json_decode($setting['setting_value'], true);
                default:
                    return $setting['setting_value'];
            }
        }
    } catch (PDOException $e) {
        error_log("Error getting setting: " . $e->getMessage());
    }
    
    return $default;
}

// حفظ أو تحديث إعداد
function save_setting($key, $value, $type = 'string', $category = 'general', $description = '') {
    global $pdo;
    
    try {
        // تحويل القيمة حسب النوع
        if ($type === 'boolean') {
            $value = $value ? '1' : '0';
        } elseif ($type === 'json' && is_array($value)) {
            $value = json_encode($value);
        }
        
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value, setting_type, category, description) 
                               VALUES (?, ?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE 
                               setting_value = VALUES(setting_value),
                               setting_type = VALUES(setting_type),
                               category = VALUES(category),
                               description = VALUES(description),
                               updated_at = CURRENT_TIMESTAMP");
        
        return $stmt->execute([$key, $value, $type, $category, $description]);
    } catch (PDOException $e) {
        error_log("Error saving setting: " . $e->getMessage());
        return false;
    }
}

// جلب جميع الإعدادات حسب التصنيف
function get_settings_by_category($category = null) {
    global $pdo;
    
    try {
        if ($category) {
            $stmt = $pdo->prepare("SELECT * FROM settings WHERE category = ? ORDER BY setting_key");
            $stmt->execute([$category]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM settings ORDER BY category, setting_key");
            $stmt->execute();
        }
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting settings: " . $e->getMessage());
        return [];
    }
}

// جلب جميع التصنيفات
function get_setting_categories() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT DISTINCT category FROM settings ORDER BY category");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Error getting categories: " . $e->getMessage());
        return [];
    }
}

// حذف إعداد
function delete_setting($key) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM settings WHERE setting_key = ?");
        return $stmt->execute([$key]);
    } catch (PDOException $e) {
        error_log("Error deleting setting: " . $e->getMessage());
        return false;
    }
}
?>