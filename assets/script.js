/**
 * JustImmo Grid View JavaScript
 */

(function($) {
    'use strict';

    // Initialize plugin when DOM is ready
    $(document).ready(function() {
        initJustImmoGrid();
    });

    /**
     * Initialize grid
     */
    function initJustImmoGrid() {
        // Lazy loading for images
        initLazyLoading();
        
        // Responsive grid adjustments
        initResponsiveGrid();
        
        // Property card interactions
        initPropertyInteractions();
    }

    /**
     * Lazy loading for property images
     */
    function initLazyLoading() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        const src = img.getAttribute('data-src');
                        
                        if (src) {
                            img.setAttribute('src', src);
                            img.removeAttribute('data-src');
                            img.classList.add('loaded');
                        }
                        
                        observer.unobserve(img);
                    }
                });
            });

            // Observe all images with data-src attribute
            $('.justimmo-grid img[data-src]').each(function() {
                imageObserver.observe(this);
            });
        }
    }

    /**
     * Responsive grid adjustments
     */
    function initResponsiveGrid() {
        function adjustGrid() {
            $('.justimmo-grid').each(function() {
                const $grid = $(this);
                const columns = parseInt($grid.attr('data-columns')) || 3;
                const containerWidth = $grid.width();
                const minCardWidth = 280;
                
                // Calculate optimal column count based on container width
                const optimalColumns = Math.floor(containerWidth / minCardWidth);
                const actualColumns = Math.min(columns, optimalColumns);
                
                // Set CSS custom property for dynamic adjustment
                $grid.css('--dynamic-columns', actualColumns);
            });
        }

        // Adjust on window resize
        $(window).on('resize', debounce(adjustGrid, 250));
        
        // Initial adjustment
        adjustGrid();
    }

    /**
     * Property card interactions
     */
    function initPropertyInteractions() {
        // Hover effects for better UX
        $('.justimmo-property').on('mouseenter', function() {
            $(this).addClass('hovered');
        }).on('mouseleave', function() {
            $(this).removeClass('hovered');
        });

        // Click handler for property cards (if desired)
        $('.justimmo-property').on('click', function(e) {
            // Prevent default behavior if no link was clicked
            if (!$(e.target).is('a')) {
                const propertyId = $(this).data('property-id');
                if (propertyId) {
                    // Here a modal or detail page could be opened
                    console.log('Property clicked:', propertyId);
                }
            }
        });

        // Image error handling
        $('.justimmo-grid img').on('error', function() {
            const $img = $(this);
            const $container = $img.closest('.property-image');
            
            // Show fallback image or placeholder
            $img.hide();
            $container.addClass('image-error').append(
                '<div class="image-placeholder">' +
                    '<span class="placeholder-icon">🏠</span>' +
                    '<span class="placeholder-text">Image not available</span>' +
                '</div>'
            );
        });
    }

    /**
     * Debounce function for performance optimization
     * @param {Function} func - Function to execute
     * @param {number} wait - Wait time in milliseconds
     * @param {boolean} immediate - Immediate execution
     * @returns {Function} Debounced function
     */
    function debounce(func, wait, immediate) {
        let timeout;
        return function executedFunction() {
            const context = this;
            const args = arguments;
            const later = function() {
                timeout = null;
                if (!immediate) func.apply(context, args);
            };
            const callNow = immediate && !timeout;
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
            if (callNow) func.apply(context, args);
        };
    }

    // Utility functions for better performance
    const utils = {
        // Throttle function
        throttle: function(func, limit) {
            let inThrottle;
            return function() {
                const args = arguments;
                const context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => inThrottle = false, limit);
                }
            }
        },

        // Check if element is visible
        isElementVisible: function(element) {
            const rect = element.getBoundingClientRect();
            return (
                rect.top >= 0 &&
                rect.left >= 0 &&
                rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                rect.right <= (window.innerWidth || document.documentElement.clientWidth)
            );
        }
    };

    // Add CSS dynamically for better performance
    const dynamicCSS = `
        .justimmo-property.hovered {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .image-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 200px;
            background: #f5f5f5;
            color: #666;
        }
        
        .placeholder-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .placeholder-text {
            font-size: 0.9rem;
        }
    `;

    // Insert CSS into head
    $('<style>').prop('type', 'text/css').html(dynamicCSS).appendTo('head');

    /**
     * Utility-Funktionen für externe Nutzung
     */
    window.JustImmoGrid = {
        /**
         * Grid neu laden
         */
        refresh: function() {
            initJustImmoGrid();
        },

        /**
         * Add new properties to the grid
         */
        addProperties: function(properties) {
            // Implementation for dynamically adding properties
            console.log('Adding properties:', properties);
        },

        /**
         * Recalculate grid layout
         */
        recalculateLayout: function() {
            initResponsiveGrid();
        }
    };

})(jQuery);

/**
 * CSS for JavaScript-generated elements
 */
const additionalStyles = `
    <style>
        .justimmo-property.hovered {
            transform: translateY(-4px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }
        
        .property-image.image-error {
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f8f9fa;
            border: 2px dashed #dee2e6;
        }
        
        .image-placeholder {
            text-align: center;
            color: #6c757d;
        }
        
        .placeholder-icon {
            font-size: 48px;
            display: block;
            margin-bottom: 8px;
            opacity: 0.5;
        }
        
        .placeholder-text {
            font-size: 12px;
            font-weight: 500;
        }
        
        .justimmo-grid img.loaded {
            opacity: 1;
            transition: opacity 0.3s ease;
        }
        
        .justimmo-grid img[data-src] {
            opacity: 0;
        }
        
        @media (max-width: 768px) {
            .justimmo-property.hovered {
                transform: none;
            }
        }
    </style>
`;

// Add styles to head
if (document.head) {
    document.head.insertAdjacentHTML('beforeend', additionalStyles);
}