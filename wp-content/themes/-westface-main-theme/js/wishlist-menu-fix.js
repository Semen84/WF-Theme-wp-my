/**
 * Wishlist Menu Position Fix
 * 
 * Исправляет позицию wishlist ссылки в меню - перемещает ее
 * из подменю на верхний уровень меню
 */

document.addEventListener('DOMContentLoaded', function() {
    
    /**
     * Перемещает wishlist элемент из подменю на первый уровень
     */
    function fixWishlistMenuPosition() {
        // Ищем wishlist элемент в подменю
        const wishlistItem = document.querySelector('.sub-menu .thwwc-menu-item:not(.thwwc-compare-menu-item)');
        
        if (!wishlistItem) {
            return; // Элемент не найден
        }
        
        // Ищем основное меню (первый уровень)
        const primaryMenu = document.querySelector('#primary-menu');
        
        if (!primaryMenu) {
            return; // Основное меню не найдено
        }
        
        // Клонируем wishlist элемент
        const wishlistClone = wishlistItem.cloneNode(true);
        
        // Удаляем оригинальный элемент из подменю
        wishlistItem.remove();
        
        // Ищем элемент "Shop" для вставки wishlist после него
        const shopItem = primaryMenu.querySelector('#menu-item-125658');
        
        if (shopItem) {
            // Вставляем wishlist после Shop
            shopItem.parentNode.insertBefore(wishlistClone, shopItem.nextSibling);
        } else {
            // Если Shop не найден, вставляем в конец, но перед compare
            const compareItem = primaryMenu.querySelector('.thwwc-compare-menu-item');
            if (compareItem) {
                primaryMenu.insertBefore(wishlistClone, compareItem);
            } else {
                primaryMenu.appendChild(wishlistClone);
            }
        }
        
        console.log('Wishlist menu item moved to primary level');
    }
    
    /**
     * Наблюдает за изменениями DOM и исправляет позицию wishlist
     */
    function setupMutationObserver() {
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList') {
                    // Проверяем, не появился ли wishlist элемент в неправильном месте
                    const wrongWishlistItem = document.querySelector('.sub-menu .thwwc-menu-item:not(.thwwc-compare-menu-item)');
                    if (wrongWishlistItem) {
                        setTimeout(fixWishlistMenuPosition, 100);
                    }
                }
            });
        });
        
        // Наблюдаем за изменениями в меню
        const menuContainer = document.querySelector('.main-menu-container');
        if (menuContainer) {
            observer.observe(menuContainer, {
                childList: true,
                subtree: true
            });
        }
    }
    
    /**
     * Исправляет порядок элементов в основном меню
     */
    function reorderMainMenuItems() {
        const primaryMenu = document.querySelector('#primary-menu');
        if (!primaryMenu) return;
        
        // Получаем все элементы меню первого уровня
        const menuItems = Array.from(primaryMenu.children);
        
        // Ищем специальные элементы
        const wishlistItem = menuItems.find(item => item.classList.contains('thwwc-menu-item') && !item.classList.contains('thwwc-compare-menu-item'));
        const compareItem = menuItems.find(item => item.classList.contains('thwwc-compare-menu-item'));
        
        if (wishlistItem || compareItem) {
            // Удаляем специальные элементы из текущих позиций
            if (wishlistItem) wishlistItem.remove();
            if (compareItem) compareItem.remove();
            
            // Добавляем их в конец меню в правильном порядке
            if (wishlistItem) primaryMenu.appendChild(wishlistItem);
            if (compareItem) primaryMenu.appendChild(compareItem);
            
            console.log('Menu items reordered');
        }
    }
    
    // Исправляем позицию при загрузке страницы
    setTimeout(function() {
        fixWishlistMenuPosition();
        reorderMainMenuItems();
    }, 500);
    
    // Настраиваем наблюдатель за изменениями DOM
    setupMutationObserver();
    
    // Дополнительная проверка через интервал (на случай AJAX загрузки)
    let checkCount = 0;
    const checkInterval = setInterval(function() {
        checkCount++;
        
        const wrongWishlistItem = document.querySelector('.sub-menu .thwwc-menu-item:not(.thwwc-compare-menu-item)');
        if (wrongWishlistItem) {
            fixWishlistMenuPosition();
            reorderMainMenuItems();
        }
        
        // Останавливаем проверку через 10 попыток (5 секунд)
        if (checkCount >= 10) {
            clearInterval(checkInterval);
        }
    }, 500);
    
});

/**
 * Дополнительная проверка после полной загрузки страницы
 */
window.addEventListener('load', function() {
    setTimeout(function() {
        const wrongWishlistItem = document.querySelector('.sub-menu .thwwc-menu-item:not(.thwwc-compare-menu-item)');
        if (wrongWishlistItem) {
            console.log('Final wishlist position fix on window load');
            
            // Перемещаем элемент
            const primaryMenu = document.querySelector('#primary-menu');
            if (primaryMenu) {
                const wishlistClone = wrongWishlistItem.cloneNode(true);
                wrongWishlistItem.remove();
                
                // Ищем место для вставки (после Shop, но перед Compare)
                const compareItem = primaryMenu.querySelector('.thwwc-compare-menu-item');
                if (compareItem) {
                    primaryMenu.insertBefore(wishlistClone, compareItem);
                } else {
                    primaryMenu.appendChild(wishlistClone);
                }
            }
        }
    }, 1000);
});