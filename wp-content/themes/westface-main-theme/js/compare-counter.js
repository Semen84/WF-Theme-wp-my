/**
 * Скрипт для динамического обновления счетчика сравнения товаров
 * 
 * Этот скрипт обновляет счетчик сравнения в меню шапки сайта
 * когда пользователь добавляет или удаляет товары из сравнения
 */

(function($) {
    'use strict';

    /**
     * Обновляет счетчик сравнения в меню
     * 
     * Получает актуальное количество товаров в сравнении через AJAX
     * и обновляет отображение счетчика в шапке сайта
     */
    function updateCompareCounter() {
        // Отправляем AJAX запрос для получения актуального количества товаров
        $.ajax({
            url: thwwac_var.ajaxurl, // URL для AJAX запросов WordPress
            type: 'POST',
            data: {
                action: 'get_compare_count' // Имя действия, зарегистрированного в functions.php
            },
            success: function(response) {
                // Если запрос успешен, обновляем счетчик
                if (response.success && response.data.count !== undefined) {
                    var count = response.data.count;
                    // Находим элемент счетчика и обновляем его значение
                    $('#thwwac_compare_count').text(count);
                    
                    // Дополнительно: можно скрыть счетчик, если товаров нет
                    if (count === 0) {
                        $('#thwwac_compare_count').text('0');
                    }
                }                
            },
            error: function(xhr, status, error) {
                // Логируем ошибку в консоль для отладки
                console.log('Ошибка при обновлении счетчика сравнения:', error);
            }
        });
    }

    /**
     * Инициализация скрипта при загрузке страницы
     */
    $(document).ready(function() {
        
        // Обновляем счетчик при первой загрузке страницы
        updateCompareCounter();
        
        // Слушаем события добавления товара в сравнение
        // Эти события генерируются плагином wishlist-and-compare
        $(document).on('thwwac_compare_added', function() {
            // Обновляем счетчик с небольшой задержкой
            // чтобы дать плагину время обновить данные
            setTimeout(function() {
                updateCompareCounter();
            }, 500);
        });
        
        // Слушаем события удаления товара из сравнения
        $(document).on('thwwac_compare_removed', function() {
            // Обновляем счетчик с небольшой задержкой
            setTimeout(function() {
                updateCompareCounter();
            }, 500);
        });
        
        // Дополнительно: обновляем счетчик при успешном выполнении AJAX запросов плагина
        // Отслеживаем успешное добавление в сравнение
        $(document).ajaxSuccess(function(event, xhr, settings) {
            // Проверяем, относится ли запрос к функционалу сравнения
            if (settings.data && typeof settings.data === 'string') {
                if (settings.data.indexOf('action=add_compare') !== -1 || 
                    settings.data.indexOf('action=remove_compare') !== -1) {
                    // Обновляем счетчик после операций со сравнением
                    setTimeout(function() {
                        updateCompareCounter();
                    }, 300);
                }
            }
        });
        
        // Обновляем счетчик при клике на кнопки добавления в сравнение
        $(document).on('click', '.thwwc-compare-btn a, .thwwc-compare-btn button', function() {
            // Обновляем счетчик через секунду после клика
            // (время для завершения AJAX запроса плагина)
            setTimeout(function() {
                updateCompareCounter();
            }, 1000);
        });
        
        // Обновляем счетчик при удалении товара из сравнения на странице сравнения
        $(document).on('click', '.thwwac-remove-icon', function() {
            setTimeout(function() {
                updateCompareCounter();
            }, 1000);
        });
        
        // Периодическое обновление счетчика (каждые 30 секунд)
        // Это полезно, если пользователь работает в нескольких вкладках
        setInterval(function() {
            updateCompareCounter();
        }, 30000); // 30000 миллисекунд = 30 секунд
    });

    function stripHtmlTags(html) {
        return html.textContent || html.innerText || '';
    }

    const modalID = 125759;
    window.popupID = modalID;
    $('.order-model-pieces-btn').click(e => {
        e.preventDefault();
        const { target } = e;
        const modal = document.getElementById(`popmake-${modalID}`);
        if(!modal) return;

        const title = target.innerText;
        const modalTitleElement = modal.querySelector('h2');
        if(modalTitleElement){
            modalTitleElement.innerText = title || modalTitleElement.innerText;
        }

        const inputSmaples = modal.querySelector('#product_samples');

        if(!inputSmaples) return;
        
        const type = target.dataset.type;

        if(type === 'all'){
            const wrapper = document.querySelector('.westface-compare-table') || document.querySelector('.wishlist-products-grid') || null;
            if(wrapper){
                const items = wrapper.classList.contains('wishlist-products-grid') ? wrapper.querySelectorAll('.professional-product-meta') : wrapper.classList.contains('westface-compare-table') ? wrapper.querySelectorAll('.compare-product-title') : [];
                const clearItems = Array.from(items)
                    .map(item => stripHtmlTags(item).replace(/\s+/g, ' ').trim().replace('/', '/ '));      
                    inputSmaples ? inputSmaples.value = clearItems.join(', ') : '';
            }            
        }else{
            const productTitle = target.dataset.productTitle || '';
            const productCategoryName = target.dataset.productCategory || '';
            inputSmaples ? inputSmaples.value = productCategoryName+' / '+productTitle : '';
        }
        if(PUM){
            PUM.open(modalID);
        }
    });

})(jQuery);


