// js/main.js - ملف JavaScript الرئيسي البسيط

console.log('✅ تم تحميل ملف JavaScript الرئيسي');


function checkBrokenImages() {
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('error', function() {
            console.warn(`⚠️ فشل تحميل الصورة: ${this.src}`);
            this.src = 'images/default-product.jpg';
        });
    });
}

function checkBrokenLinks() {
    document.querySelectorAll('a').forEach(link => {
        if (link.getAttribute('href') === '#' || !link.getAttribute('href')) {
            console.warn(`⚠️ رابط غير محدد: ${link.textContent}`);
        }
    });
}

if (typeof window.pageInit === 'function') {
    window.pageInit();
}

