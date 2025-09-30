jQuery(document).ready(function($) {
    // Slider-Konfiguration aus Backend-Einstellungen abrufen
    var sliderConfig = window.justimmoSliderConfig || {
        price_max: 500000,
        area_max: 500,
        rooms_max: 10
    };
    
    // Debouncing for filter application
    var filterTimeout;
    function debouncedFilterProperties() {
        clearTimeout(filterTimeout);
        filterTimeout = setTimeout(function() {
            filterProperties();
        }, 300); // 300ms delay
    }
    
    // Range Slider Initialisierung
    function initRangeSliders() {
        // Price Range Slider
        if ($('#price-slider').length) {
            $('#price-slider').slider({
                range: true,
                min: 0,
                max: sliderConfig.price_max,
                step: 1000,
                values: [0, sliderConfig.price_max],
                slide: function(event, ui) {
                    $('#price-min').val(ui.values[0]);
                    $('#price-max').val(ui.values[1]);
                    $('#price-min-value').text('€ ' + formatNumber(ui.values[0]));
                    $('#price-max-value').text(ui.values[1] >= sliderConfig.price_max ? '€ ' + formatNumber(sliderConfig.price_max) + '+' : '€ ' + formatNumber(ui.values[1]));
                    
                    // Update hidden fields for form submission
                    $('#price-min').trigger('change');
                    $('#price-max').trigger('change');
                },
                stop: function(event, ui) {
                    // Auto-Filter nach Änderung (mit Debouncing)
                    debouncedFilterProperties();
                }
            });
        }
        
        // Living Area Range Slider
        if ($('#area-slider').length) {
            $('#area-slider').slider({
                range: true,
                min: 0,
                max: sliderConfig.area_max,
                step: 5,
                values: [0, sliderConfig.area_max],
                slide: function(event, ui) {
                    $('#area-min').val(ui.values[0]);
                    $('#area-max').val(ui.values[1]);
                    $('#area-min-value').text(ui.values[0] + ' m²');
                    $('#area-max-value').text(ui.values[1] >= sliderConfig.area_max ? sliderConfig.area_max + ' m²+' : ui.values[1] + ' m²');
                },
                stop: function(event, ui) {
                    // Auto-Filter nach Änderung (mit Debouncing)
                    debouncedFilterProperties();
                }
            });
        }
        
        // Zimmeranzahl Range Slider
        if ($('#rooms-slider').length) {
            $('#rooms-slider').slider({
                range: true,
                min: 1,
                max: sliderConfig.rooms_max,
                step: 1,
                values: [1, sliderConfig.rooms_max],
                slide: function(event, ui) {
                    $('#rooms-min').val(ui.values[0]);
                    $('#rooms-max').val(ui.values[1]);
                    $('#rooms-min-value').text(ui.values[0]);
                    $('#rooms-max-value').text(ui.values[1] >= sliderConfig.rooms_max ? sliderConfig.rooms_max + '+' : ui.values[1]);
                },
                stop: function(event, ui) {
                    // Auto-Filter nach Änderung (mit Debouncing)
                    debouncedFilterProperties();
                }
            });
        }
    }
    
    // Format numbers with thousand separators
    function formatNumber(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }
    
    // Prevent form submission (filters are applied automatically)
    $('#justimmo-filter-form').on('submit', function(e) {
        e.preventDefault();
        return false;
    });
    
    // Reset button
    $('.filter-reset').on('click', function() {
        resetFilters();
    });
    
    // Marketing type radio buttons
    $('input[name="vermarktungsart"]').on('change', function() {
        // Auto-filter after change
        filterProperties();
    });
    
    // Price Range Slider
    $('#price-range').on('input', function() {
        var value = $(this).val();
        $('#price-display').text(formatNumber(value) + ' €');
        
        // Auto-filter after change (with debouncing)
        debouncedFilterProperties();
    });

    // Living area Range Slider
    $('#area-range').on('input', function() {
        var value = $(this).val();
        $('#area-display').text(value + ' m²');
        
        // Auto-filter after change (with debouncing)
        debouncedFilterProperties();
    });

    // Rooms Range Slider
    $('#rooms-range').on('input', function() {
        var value = $(this).val();
        $('#rooms-display').text(value);
        
        // Auto-filter after change (with debouncing)
        debouncedFilterProperties();
    });
    
    // Filter anwenden
    function filterProperties() {
        var $form = $('#justimmo-filter-form');
        var $loading = $('.filter-loading');
        var $results = $('.justimmo-results-container');
        
        // Show loading
        $loading.show();
        $results.css('opacity', '0.5');
        
        // Collect form data
        var formData = {
            action: 'justimmo_filter_properties',
            justimmo_filter_nonce: justimmo_ajax.nonce,
            current_url: window.location.href,
            price_min: $('#price-min').val(),
            price_max: $('#price-max').val(),
            area_min: $('#area-min').val(),
            area_max: $('#area-max').val(),
            rooms_min: $('#rooms-min').val(),
            rooms_max: $('#rooms-max').val(),
            vermarktungsart: $('input[name="vermarktungsart"]:checked').val(),
            plz_filter: $('#plz-selected').val()
        };
        
        // AJAX request
        $.ajax({
            url: justimmo_ajax.ajax_url,
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                $loading.hide();
                $results.css('opacity', '1');
                
                console.log('AJAX Response:', response);
                
                // Prüfen ob response ein Objekt ist
                if (typeof response === 'object' && response !== null) {
                    if (response.success) {
                        $results.html(response.data.html);
                        
                        // Update result counter (if present)
                        if ($('.results-count').length) {
                            $('.results-count').text(response.data.count + ' properties found');
                        }
                        
                        // Scroll to results
                        $('html, body').animate({
                            scrollTop: $results.offset().top - 100
                        }, 500);
                    } else {
                        alert('Error loading properties: ' + (response.data || 'Unknown error'));
                    }
                } else {
                    // If response is not JSON, try to parse as HTML
                    console.warn('Response is not JSON:', response);
                    alert('Error: Server response is not in expected format');
                }
            },
            error: function(xhr, status, error) {
                $loading.hide();
                $results.css('opacity', '1');
                console.error('AJAX Error:', error);
                console.error('Response Text:', xhr.responseText);
                alert('Connection error while loading properties.');
            }
        });
    }
    
    // Reset filters
    function resetFilters() {
        // Reset range sliders
        if ($('#price-slider').length) {
            $('#price-slider').slider('values', [0, sliderConfig.price_max]);
            $('#price-min').val(0);
            $('#price-max').val(sliderConfig.price_max);
            $('#price-min-value').text('€ 0');
            $('#price-max-value').text('€ ' + formatNumber(sliderConfig.price_max) + '+');
        }
        
        if ($('#area-slider').length) {
            $('#area-slider').slider('values', [0, sliderConfig.area_max]);
            $('#area-min').val(0);
            $('#area-max').val(sliderConfig.area_max);
            $('#area-min-value').text('0 m²');
            $('#area-max-value').text(sliderConfig.area_max + ' m²+');
        }
        
        if ($('#rooms-slider').length) {
            $('#rooms-slider').slider('values', [1, sliderConfig.rooms_max]);
            $('#rooms-min').val(1);
            $('#rooms-max').val(sliderConfig.rooms_max);
            $('#rooms-min-value').text('1');
            $('#rooms-max-value').text(sliderConfig.rooms_max + '+');
        }
        
        // Reset radio buttons
        $('input[name="vermarktungsart"][value=""]').prop('checked', true);
        
        // Reset PLZ filter
        $('#plz-selected').val('');
        $('.plz-selected-text').text('Alle Regionen');
        
        // Apply filters (show all properties)
        filterProperties();
    }
    
    // Load PLZ data and populate filter
    function loadPlzData() {
        $.ajax({
            url: justimmo_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'justimmo_load_plz_data'
            },
            dataType: 'json',
            success: function(response) {
                console.log('PLZ Data Response:', response);
                
                if (response.success && response.data.regions) {
                    populatePlzFilter(response.data.regions);
                } else {
                    console.error('Error loading PLZ data:', response.data || 'Unknown error');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error loading PLZ data:', error);
                console.error('Response Text:', xhr.responseText);
            }
        });
    }
    
    // Populate PLZ filter with dynamic data
    function populatePlzFilter(regions) {
        var $container = $('#plz-states-container');
        $container.empty();
        
        // Create a group for each region (state)
        $.each(regions, function(regionName, plzCodes) {
            if (plzCodes.length > 0) {
                var $regionGroup = $('<div class="plz-region-group">');
                
                // Region header with checkbox for all PLZ codes of the region
                var $regionHeader = $('<div class="plz-region-header">').html(
                    '<label>' +
                    '<input type="checkbox" class="plz-region-checkbox" data-region="' + regionName + '">' +
                    '<span class="plz-region-name">' + regionName + ' (' + plzCodes.length + ')</span>' +
                    '</label>'
                );
                
                $regionGroup.append($regionHeader);
                
                // PLZ codes for this region
                var $plzList = $('<div class="plz-codes-list">');
                
                $.each(plzCodes, function(index, plzCode) {
                    var $plzOption = $('<div class="plz-option">').html(
                        '<label>' +
                        '<input type="checkbox" class="plz-code-checkbox" value="' + plzCode + '" data-region="' + regionName + '">' +
                        '<span>' + plzCode + '</span>' +
                        '</label>'
                    );
                    $plzList.append($plzOption);
                });
                
                $regionGroup.append($plzList);
                $container.append($regionGroup);
            }
        });
        
        // Event handlers for PLZ filter
        setupPlzFilterEvents();
    }
    
    // Set up event handlers for PLZ filter
    function setupPlzFilterEvents() {
        // Region checkbox handler (select/deselect all PLZ codes of a region)
        $(document).on('change', '.plz-region-checkbox', function() {
            var $this = $(this);
            var region = $this.data('region');
            var isChecked = $this.is(':checked');
            
            // Set all PLZ codes of this region accordingly
            $('.plz-code-checkbox[data-region="' + region + '"]').prop('checked', isChecked);
            
            updatePlzSelection();
            // Auto-filter after PLZ change
            filterProperties();
        });
        
        // Individual PLZ checkbox handler
        $(document).on('change', '.plz-code-checkbox', function() {
            var $this = $(this);
            var region = $this.data('region');
            
            // Check if all PLZ codes of this region are selected
            var $regionCheckboxes = $('.plz-code-checkbox[data-region="' + region + '"]');
            var $checkedRegionCheckboxes = $regionCheckboxes.filter(':checked');
            var $regionHeader = $('.plz-region-checkbox[data-region="' + region + '"]');
            
            if ($checkedRegionCheckboxes.length === $regionCheckboxes.length) {
                $regionHeader.prop('checked', true);
            } else {
                $regionHeader.prop('checked', false);
            }
            
            updatePlzSelection();
            // Auto-filter after PLZ change
            filterProperties();
        });
        
        // "Clear all" button
        $(document).on('click', '.plz-clear-all', function() {
            $('.plz-code-checkbox, .plz-region-checkbox').prop('checked', false);
            updatePlzSelection();
            // Auto-filter after PLZ change
            filterProperties();
        });
        
        // PLZ dropdown closing on outside click is handled automatically
        
        // Dropdown Toggle
        $(document).on('click', '#plz-dropdown-toggle', function() {
            $('#plz-dropdown-menu').toggle();
        });
        
        // Clicking outside closes dropdown
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.plz-filter-container').length) {
                $('#plz-dropdown-menu').hide();
            }
        });
        
        // PLZ search
        $(document).on('input', '#plz-search-input', function() {
            var searchTerm = $(this).val().toLowerCase();
            
            $('.plz-option').each(function() {
                var $option = $(this);
                var text = $option.text().toLowerCase();
                
                if (text.includes(searchTerm)) {
                    $option.show();
                } else {
                    $option.hide();
                }
            });
            
            // Filter region headers as well
            $('.plz-region-group').each(function() {
                var $group = $(this);
                var hasVisibleOptions = $group.find('.plz-option:visible').length > 0;
                
                if (hasVisibleOptions || searchTerm === '') {
                    $group.show();
                } else {
                    $group.hide();
                }
            });
        });
    }
    
    // Update PLZ selection
    function updatePlzSelection() {
        var selectedPlz = [];
        $('.plz-code-checkbox:checked').each(function() {
            selectedPlz.push($(this).val());
        });
        
        // Update hidden field
        $('#plz-selected').val(selectedPlz.join(','));
        
        // Update display text
        var displayText = 'Alle Regionen';
        if (selectedPlz.length > 0) {
            if (selectedPlz.length === 1) {
                displayText = selectedPlz[0];
            } else {
                displayText = selectedPlz.length + ' PLZ ausgewählt';
            }
        }
        $('.plz-selected-text').text(displayText);
    }
    
    // Range Slider initialisieren
    initRangeSliders();
    
    // PLZ-Daten beim Seitenload laden
    loadPlzData();
    
    // Ergebnis-Counter hinzufügen (falls nicht vorhanden)
    if (!$('.results-count').length) {
        $('.justimmo-results-container').before('<div class="results-count"></div>');
    }
});