(function ($) {
    'use strict';

    const WF_ProductFilters = {
        rangeTimeout: null,
        swatchTimeout: null,
        filterTimeout: null,
        selectedNCSColor: null,
        selectedSegmentPath: null,
        highlightLine: null,

        // Initialize the filtering system
        init: function () {
            this.bindEvents();
            this.initRangeSliders();
            this.initColorPicker();
            this.initAdvancedFiltersToggle();

            // Bind initial pagination links if any
            this.bindPaginationLinks();
        },

        // Bind event handlers
        bindEvents: function () {
            // Filter form submission
            $(document).on('submit', '#wf-product-filters', this.handleFormSubmit);
            $(document).on('click', '#wf-clear-filters', this.clearFilters);
            $(document).on('click', '#wf-apply-filters', this.applyFilters);

            // Checkbox changes
            $(document).on('change', '#wf-product-filters input[type="checkbox"]', this.handleFilterChange);

            // Range input changes
            $(document).on('input change', '#wf-product-filters input[type="number"]', this.handleRangeChange);

            // Select changes
            $(document).on('change', '#wf-product-filters select', this.handleSelectChange);

            // Color swatch clicks
            $(document).on('click', '.wf-color-swatch', this.handleColorSwatchClick);

            // Color picker modal
            $(document).on('click', '#wf-color-picker-btn', this.openColorPicker);
            $(document).on('click', '.wf-color-modal-close, #wf-color-cancel', this.closeColorPicker);
            $(document).on('click', '#wf-color-apply', this.applySelectedColor);

            // Advanced filters toggle
            $(document).on('click', '#wf-toggle-advanced-filters-btn', this.toggleAdvancedFilters);

            // Mobile filter toggle
            $(document).on('click', '#wf-mobile-filter-toggle', this.toggleMobileFilters);

            // Color filter buttons
            $(document).on('click', '.wf-color-btn', this.handleColorFilterClick);

            // Sorting buttons
            $(document).on('click', '.wf-sort-btn', this.handleSortClick);

            // Tab switching
            $(document).on('click', '.wf-tab-link', this.handleTabSwitch);
        },

        // Bind pagination links to AJAX
        bindPaginationLinks: function () {
            $(document).off('click', '.woocommerce-pagination a').on('click', '.woocommerce-pagination a', function (e) {
                e.preventDefault();
                const url = $(this).attr('href');
                const pageMatch = url.match(/\/page\/(\d+)\//) || url.match(/paged=(\d+)/) || url.match(/page\/(\d+)/);
                if (pageMatch) {
                    const page = pageMatch[1];
                    $('#wf-product-filters input[name="paged"]').val(page);
                    WF_ProductFilters.applyFilters();
                }
            });
        },

        // Toggle advanced filters visibility
        toggleAdvancedFilters: function (e) {
            e.preventDefault();

            const $toggleBtn = $('#wf-toggle-advanced-filters-btn');
            const $filtersArea = $('#wf-advanced-filters-area');

            console.log('Toggle button clicked');

            if ($filtersArea.hasClass('open')) {
                // Hide filters with animation
                console.log('Hiding filters...');
                $filtersArea.removeClass('open').slideUp(300);
                $toggleBtn.removeClass('active');
                $toggleBtn.find('i').removeClass('fa-times').addClass('fa-sliders-h');
                console.log('Filters hidden');
            } else {
                // Show filters with animation
                console.log('Showing filters...');
                $filtersArea.addClass('open').slideDown(300);
                $toggleBtn.addClass('active');
                $toggleBtn.find('i').removeClass('fa-sliders-h').addClass('fa-times');
                console.log('Filters shown');
            }
        },

        // Handle range input changes
        handleRangeChange: function () {
            clearTimeout(WF_ProductFilters.rangeTimeout);
            WF_ProductFilters.rangeTimeout = setTimeout(function () {
                WF_ProductFilters.applyFilters();
            }, 500);
        },

        // Handle select changes
        handleSelectChange: function () {
            WF_ProductFilters.applyFilters();
        },

        // Initialize range sliders
        initRangeSliders: function () {
            this.initDualRangeSlider('chromaticness');
            this.initDualRangeSlider('blackness');
        },

        // Initialize dual-control range slider
        initDualRangeSlider: function (type) {
            const minSlider = $(`#${type}-range-min`);
            const maxSlider = $(`#${type}-range-max`);
            const minInput = $(`#${type}-min`);
            const maxInput = $(`#${type}-max`);
            const progress = $(`#${type}-progress`);

            if (!minSlider.length || !maxSlider.length || !minInput.length || !maxInput.length) {
                return; // Elements don't exist
            }

            // Update progress bar
            const updateProgress = () => {
                const min = parseInt(minSlider.val());
                const max = parseInt(maxSlider.val());

                progress.css({
                    'left': min + '%',
                    'width': (max - min) + '%'
                });
            };

            // Min slider changes
            minSlider.on('input', function () {
                const value = parseInt($(this).val());
                const maxValue = parseInt(maxSlider.val());

                if (value > maxValue) {
                    $(this).val(maxValue);
                }

                minInput.val($(this).val());
                updateProgress();
            });

            // Max slider changes
            maxSlider.on('input', function () {
                const value = parseInt($(this).val());
                const minValue = parseInt(minSlider.val());

                if (value < minValue) {
                    $(this).val(minValue);
                }

                maxInput.val($(this).val());
                updateProgress();
            });

            // Min input changes
            minInput.on('input change', function () {
                let value = parseInt($(this).val());

                if (isNaN(value)) value = 0;
                if (value < 0) value = 0;
                if (value > 100) value = 100;

                const maxValue = parseInt(maxInput.val());
                if (value > maxValue) {
                    value = maxValue;
                }

                $(this).val(value);
                minSlider.val(value);
                updateProgress();
            });

            // Max input changes
            maxInput.on('input change', function () {
                let value = parseInt($(this).val());

                if (isNaN(value)) value = 100;
                if (value < 0) value = 0;
                if (value > 100) value = 100;

                const minValue = parseInt(minInput.val());
                if (value < minValue) {
                    value = minValue;
                }

                $(this).val(value);
                maxSlider.val(value);
                updateProgress();
            });

            // Initial update
            updateProgress();

            // Trigger filter update with debounce
            minSlider.add(maxSlider).add(minInput).add(maxInput).on('input change', function () {
                clearTimeout(WF_ProductFilters.rangeTimeout);
                WF_ProductFilters.rangeTimeout = setTimeout(function () {
                    WF_ProductFilters.applyFilters();
                }, 500);
            });
        },

        // Initialize color picker
        initColorPicker: function () {
            const container = document.getElementById('wf-ncs-color-circle');
            if (!container) return;

            // Загружаем доступные цвета из БД перед созданием колеса
            this.loadAvailableColors().then(() => {
                this.createSVGColorWheel(container);
            });
        },

        // Загрузка доступных цветов из базы данных
        loadAvailableColors: function () {
            return new Promise((resolve) => {
                $.ajax({
                    url: wf_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'wf_get_available_ncs_colors',
                        nonce: wf_ajax.nonce
                    },
                    success: (response) => {
                        if (response.success && response.data) {
                            this.availableColors = response.data;
                        } else {
                            this.availableColors = [];
                        }
                        resolve();
                    },
                    error: () => {
                        this.availableColors = [];
                        resolve();
                    }
                });
            });
        },

        // Create SVG color wheel with complete NCS specification
        createSVGColorWheel: function (container) {
            const size = 400; // Increased size for better visibility
            const centerX = size / 2;
            const centerY = size / 2;
            const radius = 150; // Increased radius

            // Clear container
            container.innerHTML = '';

            // Create SVG element
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('width', '100%');
            svg.setAttribute('height', '100%');
            svg.setAttribute('viewBox', `0 0 ${size} ${size}`);
            svg.style.cursor = 'pointer';

            // Create highlight line (initially hidden)
            this.highlightLine = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            this.highlightLine.setAttribute('x1', centerX);
            this.highlightLine.setAttribute('y1', centerY);
            this.highlightLine.setAttribute('x2', centerX);
            this.highlightLine.setAttribute('y2', centerY - radius);
            this.highlightLine.setAttribute('stroke', '#fff');
            this.highlightLine.setAttribute('stroke-width', '3');
            this.highlightLine.setAttribute('stroke-linecap', 'round');
            this.highlightLine.style.display = 'none';
            svg.appendChild(this.highlightLine);

            // Create 40 segments
            const colors = ['Y', 'R', 'B', 'G'];

            for (let i = 0; i < 40; i++) {
                const angle = (i * 9) - 90; // Start from top
                const startAngle = angle;
                const endAngle = angle + 9;
                const midAngle = (startAngle + endAngle) / 2;

                // Determine segment label
                const quadrant = Math.floor(i / 10);
                const position = (i % 10 + 1) * 10;
                const fromColor = colors[quadrant];
                const toColor = colors[(quadrant + 1) % 4];
                const segmentLabel = `${fromColor}${position}${toColor}`;

                let displayName = segmentLabel;
                if (segmentLabel === 'Y100R') displayName = 'Red';
                if (segmentLabel === 'R100B') displayName = 'Blue';
                if (segmentLabel === 'B100G') displayName = 'Green';
                if (segmentLabel === 'G100Y') displayName = 'Yellow';

                // Improved HSL color interpolation
                const color = this.interpolateHSLColor(fromColor, toColor, position / 100);

                // Create path
                const startAngleRad = (startAngle * Math.PI) / 180;
                const endAngleRad = (endAngle * Math.PI) / 180;

                const x1 = centerX + radius * Math.cos(startAngleRad);
                const y1 = centerY + radius * Math.sin(startAngleRad);
                const x2 = centerX + radius * Math.cos(endAngleRad);
                const y2 = centerY + radius * Math.sin(endAngleRad);

                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                const pathData = `M ${centerX} ${centerY} L ${x1} ${y1} A ${radius} ${radius} 0 0 1 ${x2} ${y2} Z`;

                // Проверяем доступность цвета в БД
                const isAvailable = !this.availableColors || this.availableColors.includes(segmentLabel);

                path.setAttribute('d', pathData);
                path.setAttribute('fill', isAvailable ? color : '#e0e0e0'); // Серый для недоступных
                path.setAttribute('stroke', '#333');
                path.setAttribute('stroke-width', '1');
                path.setAttribute('data-segment', segmentLabel);
                path.setAttribute('data-mid-angle', midAngle);
                path.setAttribute('data-available', isAvailable);
                path.style.cursor = isAvailable ? 'pointer' : 'not-allowed';
                path.style.opacity = isAvailable ? '1' : '0.5';

                // Add hover effect (только для доступных цветов)
                if (isAvailable) {
                    path.addEventListener('mouseenter', function () {
                        if (this !== WF_ProductFilters.selectedSegmentPath) {
                            this.setAttribute('stroke-width', '2');
                            this.setAttribute('stroke', '#000');
                        }
                    });

                    path.addEventListener('mouseleave', function () {
                        if (this !== WF_ProductFilters.selectedSegmentPath) {
                            this.setAttribute('stroke-width', '1');
                            this.setAttribute('stroke', '#333');
                        }
                    });
                }

                // Add click handler (только для доступных цветов)
                if (isAvailable) {
                    path.addEventListener('click', function () {
                        WF_ProductFilters.handleSegmentClick(segmentLabel, this);
                    });
                }

                svg.appendChild(path);

                // Add segment label
                const midAngleRad = (midAngle * Math.PI) / 180;
                const labelX = centerX + (radius + 20) * Math.cos(midAngleRad);
                const labelY = centerY + (radius + 20) * Math.sin(midAngleRad);

                const text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                text.setAttribute('x', labelX);
                text.setAttribute('y', labelY);
                text.setAttribute('text-anchor', 'middle');
                text.setAttribute('dominant-baseline', 'middle');
                text.setAttribute('font-size', '10');
                text.setAttribute('fill', isAvailable ? '#666' : '#ccc');
                text.setAttribute('font-family', 'Arial, sans-serif');
                text.style.opacity = isAvailable ? '1' : '0.5';
                text.textContent = displayName;

                // Добавляем tooltip для недоступных цветов
                if (!isAvailable) {
                    const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
                    title.textContent = `${displayName} - Ei saatavilla tuotteissa`;
                    path.appendChild(title);
                    text.appendChild(title.cloneNode(true));
                }

                svg.appendChild(text);
            }

            // Add center circle with black fill
            const centerCircle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            centerCircle.setAttribute('cx', centerX);
            centerCircle.setAttribute('cy', centerY);
            centerCircle.setAttribute('r', '25');
            centerCircle.setAttribute('fill', '#000'); // Changed to black
            centerCircle.setAttribute('stroke', '#333');
            centerCircle.setAttribute('stroke-width', '2');
            svg.appendChild(centerCircle);

            // Add perfectly aligned axis labels
            const axisLabels = [
                { text: 'Y', x: centerX, y: centerY - radius - 35 }, // North
                { text: 'R', x: centerX + radius + 35, y: centerY + 5 }, // East
                { text: 'B', x: centerX, y: centerY + radius + 40 }, // South
                { text: 'G', x: centerX - radius - 35, y: centerY + 5 } // West
            ];

            axisLabels.forEach(label => {
                const text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                text.setAttribute('x', label.x);
                text.setAttribute('y', label.y);
                text.setAttribute('text-anchor', 'middle');
                text.setAttribute('font-family', 'Arial, sans-serif');
                text.setAttribute('font-size', '20');
                text.setAttribute('font-weight', 'bold');
                text.setAttribute('fill', '#d0d0d0ff');
                text.textContent = label.text;
                svg.appendChild(text);
            });

            container.appendChild(svg);
        },

        // Improved HSL color interpolation
        interpolateHSLColor: function (fromColor, toColor, t) {
            const colorHSL = {
                'Y': [60, 100, 50],   // Yellow
                'R': [0, 100, 50],    // Red
                'B': [240, 100, 50],  // Blue
                'G': [120, 100, 50]   // Green
            };

            const fromHSL = colorHSL[fromColor];
            const toHSL = colorHSL[toColor];

            // Handle hue wraparound
            let fromH = fromHSL[0];
            let toH = toHSL[0];

            if (Math.abs(toH - fromH) > 180) {
                if (toH > fromH) {
                    fromH += 360;
                } else {
                    toH += 360;
                }
            }

            const h = (fromH + (toH - fromH) * t) % 360;
            const s = fromHSL[1] + (toHSL[1] - fromHSL[1]) * t;
            const l = fromHSL[2] + (toHSL[2] - fromHSL[2]) * t;

            return `hsl(${h}, ${s}%, ${l}%)`;
        },

        // Handle segment click (Issue 4 fix)
        handleSegmentClick: function (segmentLabel, pathElement) {
            // Store selected color
            this.selectedNCSColor = segmentLabel;

            let displayName = segmentLabel;
            if (segmentLabel === 'Y100R') displayName = 'Red';
            if (segmentLabel === 'R100B') displayName = 'Blue';
            if (segmentLabel === 'B100G') displayName = 'Green';
            if (segmentLabel === 'G100Y') displayName = 'Yellow';

            // Reset previous selection
            if (this.selectedSegmentPath) {
                this.selectedSegmentPath.setAttribute('stroke', '#333');
                this.selectedSegmentPath.setAttribute('stroke-width', '1');
            }

            // Highlight current selection
            this.selectedSegmentPath = pathElement;
            pathElement.setAttribute('stroke', '#fff');
            pathElement.setAttribute('stroke-width', '3');

            // Update highlight line
            const midAngle = parseFloat(pathElement.getAttribute('data-mid-angle'));
            const midAngleRad = (midAngle * Math.PI) / 180;
            const size = 400;
            const centerX = size / 2;
            const centerY = size / 2;
            const radius = 150;

            const lineEndX = centerX + radius * Math.cos(midAngleRad);
            const lineEndY = centerY + radius * Math.sin(midAngleRad);

            this.highlightLine.setAttribute('x2', lineEndX);
            this.highlightLine.setAttribute('y2', lineEndY);
            this.highlightLine.style.display = 'block';

            // ↓↓↓ НОВОЕ: красим превью выбранным цветом сектора ↓↓↓
            const fillColor = pathElement.getAttribute('fill'); // например: "hsl(54, 100%, 50%)"
            const previewEl = document.querySelector('.wf-selected-color-preview');
            if (previewEl) {
                previewEl.style.background = fillColor;
                // опционально: чтобы было видно, что выбрано
                previewEl.setAttribute('data-ncs', segmentLabel); // например "Y10R"

                // если нужен hidden-инпут для формы — сохраним туда
                const hidden = document.getElementById('wf-ncs-color-taka-value');
                if (hidden) hidden.value = segmentLabel; // или fillColor, если нужно именно значение цвета
            }
            // внутри handleSegmentClick, сразу после previewEl/style.background = fillColor;
            const nameEl = document.querySelector('.wf-result-color-name');
            if (nameEl) {
                nameEl.textContent = displayName;               // только имя NCS
                nameEl.dataset.ncs = segmentLabel;               // опционально — в data-атрибут
                // если хочешь показывать и сам цвет:
                // nameEl.textContent = `${displayName} — ${fillColor}`;
            }

            console.log('Selected NCS color:', segmentLabel);
        },

        // Handle color swatch clicks
        handleColorSwatchClick: function (e) {
            e.preventDefault();

            const $swatch = $(this);
            const colorValue = $swatch.data('color');

            // Toggle active state
            if ($swatch.hasClass('active')) {
                $swatch.removeClass('active');
                $('#wf-ncs-color-taka-value').val('');
            } else {
                $('.wf-color-swatch').removeClass('active');
                $swatch.addClass('active');
                $('#wf-ncs-color-taka-value').val(colorValue);
            }

            // Apply filters
            WF_ProductFilters.applyFilters();
        },

        // Handle filter change
        handleFilterChange: function () {
            // Debounce filter application
            clearTimeout(WF_ProductFilters.swatchTimeout);
            WF_ProductFilters.swatchTimeout = setTimeout(function () {
                WF_ProductFilters.applyFilters();
            }, 300);
        },

        // Handle form submit
        handleFormSubmit: function (e) {
            e.preventDefault();
            WF_ProductFilters.applyFilters();
        },

        // Clear all filters
        clearFilters: function (e) {
            e.preventDefault();

            // Clear all form inputs
            $('#wf-product-filters')[0].reset();

            // Clear hidden inputs
            $('#wf-ncs-ending-value').val('');

            // Reset paged to 1
            $('input[name="paged"]').val(1);

            // Clear color swatch selections
            $('.wf-color-swatch').removeClass('active');

            // Reset range sliders
            $('#chromaticness-min, #blackness-min').val(0);
            $('#chromaticness-max, #blackness-max').val(100);
            $('#chromaticness-range-min, #blackness-range-min').val(0);
            $('#chromaticness-range-max, #blackness-range-max').val(100);

            // Update progress bars
            $('#chromaticness-progress, #blackness-progress').css({
                'left': '0%',
                'width': '100%'
            });

            // Clear color picker selection
            if (WF_ProductFilters.selectedSegmentPath) {
                WF_ProductFilters.selectedSegmentPath.setAttribute('stroke', '#333');
                WF_ProductFilters.selectedSegmentPath.setAttribute('stroke-width', '1');
                WF_ProductFilters.selectedSegmentPath = null;
            }

            if (WF_ProductFilters.highlightLine) {
                WF_ProductFilters.highlightLine.style.display = 'none';
            }

            WF_ProductFilters.selectedNCSColor = null;

            // Clear displayed selected color name and reset preview background
            const resultNameEl = document.querySelector('.wf-result-color-name');
            if (resultNameEl) {
                resultNameEl.textContent = '';
                // remove optional data attribute if present
                if (resultNameEl.dataset && resultNameEl.dataset.ncs) {
                    delete resultNameEl.dataset.ncs;
                }
            }

            const previewEl = document.querySelector('.wf-selected-color-preview');
            if (previewEl) {
                previewEl.style.background = 'white';
                // remove optional data attribute if present
                if (previewEl.dataset && previewEl.dataset.ncs) {
                    delete previewEl.dataset.ncs;
                }
            }

            // Clear hidden inputs related to color filter
            $('#wf-ncs-ending-value').val('');
            $('#wf-ncs-color-taka-value').val('');

            // Clear color category filter buttons
            $('.wf-color-btn').removeClass('active');
            // Полностью очистить color_category
            // 1) Снять выбор со всех кнопок/свотчей
            $('.wf-color-btn, .wf-color-swatch').removeClass('active is-selected')
                .attr('aria-pressed', 'false')
                .removeData('selected');

            // 2) Сбросить все input’ы (checkbox/radio), если они существуют
            $('[name="_color_category[]"]').each(function () {
                // если это чекбокс/радио — снимаем checked
                if (this.type === 'checkbox' || this.type === 'radio') {
                    this.checked = false;
                }
            });

            // 3) Удалить все скрытые инпуты, которые могли добавляться скриптом
            $('input[type="hidden"][name="_color_category[]"]').remove();

            // 4) Обнулить кэш/стейт, если он используется в applyFilters()
            if (WF_ProductFilters && WF_ProductFilters.state) {
                WF_ProductFilters.state.color_category = [];
            }

            // 5) (Опционально) подчистить URL-параметры, чтобы бэкенд/рефреш не тянул старые значения
            if (window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.delete('_color_category[]');
                // Если есть несколько значений — удалить все
                [...url.searchParams.keys()]
                    .filter(k => k === '_color_category[]')
                    .forEach(k => url.searchParams.delete(k));
                window.history.replaceState({}, '', url.toString());
            }

            // Полностью очистить blackness_preset
            // 1) Снять выбор с кнопок/свотчей пресетов (подставь свои классы, если отличаются)
            $('.wf-blackness-btn, .wf-blackness-swatch')
                .removeClass('active is-selected')
                .attr('aria-pressed', 'false')
                .removeData('selected');

            // 2) Сбросить все input’ы (checkbox/radio), если используются в форме
            $('[name="blackness_preset[]"]').each(function () {
                if (this.type === 'checkbox' || this.type === 'radio') {
                    this.checked = false;
                }
            });

            // 3) Удалить все скрытые инпуты, которые могли добавляться скриптом
            $('input[type="hidden"][name="blackness_preset[]"]').remove();

            // 4) Обнулить кэш/стейт, если он хранится в объекте фильтров
            if (WF_ProductFilters && WF_ProductFilters.state) {
                WF_ProductFilters.state.blackness_preset = [];
            }

            // 5) Подчистить URL-параметры, чтобы не подтянулись старые значения
            if (window.history && window.history.replaceState) {
                const url = new URL(window.location.href);

                // удалить все вхождения параметра blackness_preset[]
                // (некоторые роутеры дублируют ключи)
                Array.from(url.searchParams.keys())
                    .filter(k => k === 'blackness_preset[]')
                    .forEach(k => url.searchParams.delete(k));

                window.history.replaceState({}, '', url.toString());
            }

            $('#wf-color-category-input').remove();

            // Apply filters (which will show all products)
            WF_ProductFilters.applyFilters();
        },

        // Apply filters via AJAX
        applyFilters: function () {
            const $form = $('#wf-product-filters');
            const $container = $('#wf-products-container');

            if (!$form.length || !$container.length) {
                return;
            }

            // Add loading state
            $container.addClass('wf-loading');

            // Get form data
            const formData = $form.serialize();

            // Debug: log form data to see what's being sent
            console.log('Filter form data:', formData);

            // Check specifically for NCS ending value
            const ncsValue = $('#wf-ncs-ending-value').val();
            if (ncsValue) {
                console.log('NCS ending value being sent:', ncsValue);
            }

            // Get current page from form
            const page = $('#wf-product-filters input[name="paged"]').val() || 1;

            // Update URL without page reload
            const newUrl = window.location.pathname + '?' + formData;
            history.pushState(null, '', newUrl);

            // Add page parameter and action
            const data = formData + '&paged=' + page + '&action=wf_filter_products';

            // Make AJAX request
            $.ajax({
                url: wf_ajax.ajax_url,
                type: 'POST',
                data: data,
                success: function (response) {
                    console.log('Filter response:', response);

                    if (response.success) {
                        $container.html(response.data.products);

                        // Update pagination if exists
                        if (response.data.pagination) {
                            // Remove any existing pagination
                            $('.woocommerce-pagination').remove();
                            // Append after products container
                            $('#wf-products-container').after(response.data.pagination);
                        } else {
                            // No pagination, remove any existing
                            $('.woocommerce-pagination').remove();
                        }

                        // Update results count if exists
                        if (response.data.results_count) {
                            $('.wf-results-count').html(response.data.results_count);
                        }

                        // Update visible product count
                        if (response.data.visible_count) {
                            $('#wf-visible-product-count').text(response.data.visible_count);
                            console.log('Found products:', response.data.visible_count);
                        }

                        // Bind pagination links to AJAX
                        WF_ProductFilters.bindPaginationLinks();
                    } else {
                        console.error('Filter failed:', response);
                    }
                    // history.replaceState(null, '', window.location.pathname);
                },
                error: function (xhr, status, error) {
                    console.error('Filter request failed:', error, xhr.responseText);
                },
                complete: function () {
                    $container.removeClass('wf-loading');
                }
            });
        },

        // Open color picker modal
        openColorPicker: function (e) {
            e.preventDefault();
            $('#wf-color-modal').fadeIn(300);
        },

        // Close color picker modal
        closeColorPicker: function (e) {
            e.preventDefault();
            $('#wf-color-modal').fadeOut(300);
        },

        // Apply selected color (Updated for _ncs_ending meta field)
        applySelectedColor: function (e) {
            e.preventDefault();

            if (WF_ProductFilters.selectedNCSColor) {
                // Set the hidden input field value with the selected NCS color
                $('#wf-ncs-ending-value').val(WF_ProductFilters.selectedNCSColor);
                console.log('Applied NCS color filter:', WF_ProductFilters.selectedNCSColor);
            }

            // Close modal
            WF_ProductFilters.closeColorPicker(e);
            // Apply filters to trigger AJAX update
            WF_ProductFilters.applyFilters();
        },

        // Toggle mobile filters visibility
        toggleMobileFilters: function (e) {
            e.preventDefault();

            const $container = $('.wf-filter-container');
            const $button = $('#wf-mobile-filter-toggle');
            const $icon = $button.find('i');

            // Toggle the filters container
            $container.toggleClass('wf-filters-open');

            // Update button text and icon based on state
            if ($container.hasClass('wf-filters-open')) {
                // Filters are now open - show close state
                $button.html('<i class="fas fa-times"></i> Sulje suodattimet');
            } else {
                // Filters are now closed - show open state
                $button.html('<i class="fas fa-filter"></i> Suodattimet');
            }
        },

        // Handle color filter button clicks - REFACTORED IMPLEMENTATION
        handleColorFilterClick: function (e) {
            e.preventDefault();

            const $button = $(this);
            const color = $button.data('color');
            const isNeutral = ['valkoinen', 'vaaleanharmaa', 'tummanharmaa', 'musta'].includes(color);

            // Toggle active class for the clicked button
            $button.toggleClass('active');

            // Remove existing hidden input for this color to prevent duplicates
            $(`#wf-product-filters input[name="${isNeutral ? 'blackness_preset[]' : '_color_category[]'}"][value="${color}"]`).remove();

            if ($button.hasClass('active')) {
                // Add a new hidden input
                const inputName = isNeutral ? 'blackness_preset[]' : '_color_category[]';
                const newInput = `<input type="hidden" name="${inputName}" value="${color}">`;
                $('#wf-product-filters').append(newInput);
            }

            // Apply filters to trigger AJAX request
            WF_ProductFilters.applyFilters();
        },

        // Handle sorting button clicks
        handleSortClick: function (e) {
            e.preventDefault();

            const $button = $(this);
            const sortType = $button.data('sort');

            // Toggle active state
            $('.wf-sort-btn').removeClass('active');
            $button.addClass('active');

            // Set hidden sort input (add to form if doesn't exist)
            let $sortInput = $('#wf-sort-input');
            if (!$sortInput.length) {
                $sortInput = $('<input type="hidden" name="sort_by" id="wf-sort-input">');
                $('#wf-product-filters').append($sortInput);
            }
            $sortInput.val(sortType);

            // Apply filters with sorting
            WF_ProductFilters.applyFilters();
        },

        // Handle tab switching
        handleTabSwitch: function (e) {
            e.preventDefault();

            const $tab = $(this);
            const tabName = $tab.data('tab');

            // Update tab states
            $('.wf-tab-link').removeClass('active');
            $tab.addClass('active');

            // Show/hide content panels
            $('.wf-tab-panel').hide();
            $(`#wf-tab-content-${tabName}`).show();
        },

        // Handle filter changes with debouncing
        handleFilterChange: function () {
            clearTimeout(WF_ProductFilters.filterTimeout);
            WF_ProductFilters.filterTimeout = setTimeout(function () {
                WF_ProductFilters.applyFilters();
            }, 300);
        }
    };

    // Initialize when document is ready
    $(document).ready(function () {
        WF_ProductFilters.init();
    });

})(jQuery);
