// js/theme-fix.js - إصلاحات وإضافات للثيم

document.addEventListener('DOMContentLoaded', function() {
    console.log('🎨 تحميل إصلاحات الثيم...');
    
   
    applyThemeToAllElements();
    
    observeThemeChanges();
    
    addDynamicThemeStyles();
    
    console.log('✅ إصلاحات الثيم جاهزة');
});

function applyThemeToAllElements() {
    const theme = document.documentElement.getAttribute('data-theme') || 'light';
    console.log(`🎨 تطبيق الثيم (${theme}) على جميع العناصر...`);
    
    const elementsToStyle = [
        '.product-card-body',
        '.product-card-footer',
        '.product-meta-info',
        '.price-tag',
        '.slide-meta',
        '.modern-slide-content',
        '.product-overlay',
        '.quick-view-btn',
        '.quick-order-btn',
        '.slide-actions',
        '.view-details-btn',
        '.order-now-btn',
        '.stat-icon',
        '.action-buttons a',
        '.social-icons a',
        '.table-image',
        '.no-image'
    ];
    
    elementsToStyle.forEach(selector => {
        document.querySelectorAll(selector).forEach(element => {
            if (!element.hasAttribute('data-themed')) {
                element.setAttribute('data-themed', 'true');
                
                if (selector.includes('btn') || selector.includes('button')) {
                    element.style.backgroundColor = getComputedStyle(document.documentElement)
                        .getPropertyValue('--primary-color');
                    element.style.color = 'white';
                }
                
                if (selector.includes('card')) {
                    element.style.backgroundColor = getComputedStyle(document.documentElement)
                        .getPropertyValue('--card-bg');
                }
            }
        });
    });
}

function observeThemeChanges() {
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            if (mutation.attributeName === 'data-theme') {
                console.log(' تغيير في الثيم، إعادة تطبيق التنسيقات...');
                setTimeout(applyThemeToAllElements, 100);
            }
        });
    });
    
    observer.observe(document.documentElement, { attributes: true });
}

function addDynamicThemeStyles() {
    const styleId = 'dynamic-theme-styles';
    
    const oldStyle = document.getElementById(styleId);
    if (oldStyle) oldStyle.remove();
    
    const style = document.createElement('style');
    style.id = styleId;
    style.textContent = `
        [data-theme="dark"] .product-image-container {
            background: #1a1a1a;
        }
        
        [data-theme="dark"] .product-overlay {
            background: rgba(0, 0, 0, 0.7);
        }
        
        [data-theme="dark"] .quick-view-btn,
        [data-theme="dark"] .quick-order-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        [data-theme="dark"] .quick-view-btn:hover,
        [data-theme="dark"] .quick-order-btn:hover {
            background: var(--primary-color);
        }
        
        [data-theme="dark"] .modern-slide {
            background: #1e1e1e;
        }
        
        [data-theme="dark"] .slide-bg img {
            opacity: 0.8;
        }
        
        [data-theme="dark"] .slide-overlay {
            background: linear-gradient(to bottom, transparent, rgba(0, 0, 0, 0.8));
        }
        
        [data-theme="dark"] .modern-dot span {
            background: rgba(255, 255, 255, 0.3);
        }
        
        [data-theme="dark"] .modern-dot.active span {
            background: var(--primary-color);
        }
        
        [data-theme="dark"] .range-slider {
            background: #333;
        }
        
        [data-theme="dark"] .range-slider::-webkit-slider-thumb {
            background: var(--primary-color);
            border: 2px solid #fff;
        }
        
        [data-theme="dark"] .product-badge {
            background: linear-gradient(45deg, var(--primary-color), var(--primary-dark));
            color: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
    `;
    
    document.head.appendChild(style);
}

function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    
    console.log(`🎨 تغيير الثيم إلى: ${newTheme}`);
    applyThemeToAllElements();
    
    showThemeNotification(newTheme);
}

function showThemeNotification(theme) {
    const message = theme === 'dark' ? 'تم تفعيل الوضع الليلي 🌙' : 'تم تفعيل الوضع النهاري ☀️';
    
    // استخدام دالة showToast إذا كانت موجودة
    if (typeof showToast === 'function') {
        showToast(message, 'success', 2000);
    } else {
        const notification = document.createElement('div');
        notification.textContent = message;
        notification.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--primary-color);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            z-index: 10000;
            animation: fadeInOut 2s ease;
        `;
        
        document.body.appendChild(notification);
        setTimeout(() => notification.remove(), 2000);
    }
}

function resetThemeStyles() {
    document.querySelectorAll('[data-themed]').forEach(el => {
        el.removeAttribute('data-themed');
        el.style.cssText = '';
    });
    
    applyThemeToAllElements();
}

setInterval(applyThemeToAllElements, 2000);