<?php
/**
 * Template for property detail page
 * 
 * This file is loaded when a property detail page is called
 * URL format: ?property_id=12345&view=detail
 */



// Get property ID from URL parameter
$property_id = isset($_GET['property_id']) ? sanitize_text_field($_GET['property_id']) : '';

if (empty($property_id)) {
    header('Location: /');
    exit;
}

// Get plugin instance
global $justimmo_plugin;
if (!$justimmo_plugin) {
    $justimmo_plugin = new JustImmoGridView();
}

// Get property data
$property = $justimmo_plugin->get_single_property($property_id);

if (!$property) {
    // 404 if property not found
    http_response_code(404);
    echo '<h1>404 - Property not found</h1>';
    echo '<p>The requested property could not be found.</p>';
    echo '<a href="/">Back to homepage</a>';
    exit;
}
?>
<?php
// Load WordPress header
get_header();
?>

<div class="justimmo-detail-page">
    <div class="container">
        
        <!-- Back link -->
        <div class="justimmo-back-link">
            <a href="javascript:history.back()" class="back-button">← <?php echo esc_html__('Back to overview', 'justimmo-grid-view'); ?></a>
        </div>

        <!-- Property details -->
        <article class="justimmo-property-detail">
            
            <!-- Title -->
            <header class="property-header">
                <h1 class="property-title"><?php echo esc_html($property['titel']); ?></h1>
                <div class="property-meta-info">
                    <span class="property-id"><?php echo esc_html__('Property No:', 'justimmo-grid-view'); ?> <?php echo esc_html($property['objektnummer']); ?></span>
                    <?php if (!empty($property['aktualisiert_am'])): ?>
                        <span class="property-updated"><?php echo esc_html__('Updated:', 'justimmo-grid-view'); ?> <?php echo esc_html(date('d.m.Y', strtotime($property['aktualisiert_am']))); ?></span>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Hauptinhalt -->
            <div class="property-main-content">
                
                <!-- Bilder-Bereich -->
                <div class="property-images">
                    <?php if (!empty($property['erstes_bild'])): ?>
                        <div class="main-image">
                            <img src="<?php echo esc_url($property['erstes_bild']); ?>" alt="<?php echo esc_attr($property['titel']); ?>" />
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Informationen -->
                <div class="property-info">
                    
                    <!-- Price -->
                    <div class="property-price-section">
                        <h2><?php echo esc_html__('Price', 'justimmo-grid-view'); ?></h2>
                        <div class="price-main">
                            <strong>€ <?php echo number_format(floatval($property['preis']), 0, ',', '.'); ?>,-<?php echo isset($property['ist_miete']) && $property['ist_miete'] ? ' ' . esc_html__('per month', 'justimmo-grid-view') : ''; ?></strong>
                    </div>
                    <?php if (!empty($property['gesamtmiete']) && $property['gesamtmiete'] != $property['preis']): ?>
                        <div class="price-additional">
                            <?php echo esc_html__('Total rent:', 'justimmo-grid-view'); ?> € <?php echo number_format(floatval($property['gesamtmiete']), 0, ',', '.'); ?>,-<?php echo isset($property['ist_miete']) && $property['ist_miete'] ? ' ' . esc_html__('per month', 'justimmo-grid-view') : ''; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Location -->
                    <div class="property-location-section">
                        <h2>Location</h2>
                        <div class="location-details">
                            <strong><?php echo esc_html($property['ort']); ?></strong> (<?php echo esc_html($property['plz']); ?>)
                            <?php if (!empty($property['strasse'])): ?>
                                <br><?php echo esc_html($property['strasse']); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Property Details -->
                    <div class="property-specs-section">
                        <h2>Property Details</h2>
                        <div class="property-specs">
                            <?php if (!empty($property['zimmer'])): ?>
                                <span class="spec-item">🏠 <?php echo esc_html($property['zimmer']); ?> <?php echo esc_html__('Rooms', 'justimmo-grid-view'); ?></span>
                            <?php endif; ?>
                            
                            <?php if (!empty($property['wohnflaeche'])): ?>
                                <span class="spec-item">📐 <?php echo esc_html($property['wohnflaeche']); ?> m²</span>
                            <?php endif; ?>
                            
                            <?php if (!empty($property['etage'])): ?>
                                <span class="spec-item">🏢 <?php echo esc_html($property['etage']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Description -->
                    <?php if (!empty($property['beschreibung'])): ?>
                        <div class="property-description-section">
                            <h2>Description</h2>
                            <div class="description-content">
                                <?php 
                                $description = wp_strip_all_tags($property['beschreibung']);
                                // Remove leading and trailing whitespace
                                $description = trim($description);
                                // nl2br anwenden
                                $description = nl2br($description);
                                // Mehrfache <br> Tags durch einzelne ersetzen (auch mit Leerzeichen dazwischen)
                                $description = preg_replace('/(<br\s*\/?>\s*){2,}/i', '<br>', $description);
                                echo wp_kses_post($description);
                                ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

        </article>

        <!-- Zurück-Link unten -->
        <div class="justimmo-back-link bottom">
            <a href="javascript:history.back()" class="back-button">← <?php echo esc_html__('Back to overview', 'justimmo-grid-view'); ?></a>
        </div>

    </div>
</div>

<style>
/* CSS-Variablen für Farbanpassung */
:root {
    <?php
    // Farbwerte aus den Plugin-Einstellungen abrufen (mit Fallback-Werten)
    $primary_color = function_exists('get_option') ? get_option('justimmo_primary_color', '#007cba') : '#007cba';
    $secondary_color = function_exists('get_option') ? get_option('justimmo_secondary_color', '#005a87') : '#005a87';
    $slider_color = function_exists('get_option') ? get_option('justimmo_slider_color', '#007cba') : '#007cba';
    $text_color = function_exists('get_option') ? get_option('justimmo_text_color', '#333333') : '#333333';
    $border_color = function_exists('get_option') ? get_option('justimmo_border_color', '#ddd') : '#ddd';
    
    echo '--justimmo-primary-color: ' . esc_attr($primary_color) . ';';
    echo '--justimmo-secondary-color: ' . esc_attr($secondary_color) . ';';
    echo '--justimmo-slider-color: ' . esc_attr($slider_color) . ';';
    echo '--justimmo-text-color: ' . esc_attr($text_color) . ';';
    echo '--justimmo-border-color: ' . esc_attr($border_color) . ';';
    ?>
}

/* Basis-Styling für die Detailseite */
.justimmo-detail-page {
    padding: 20px 0;
}

.justimmo-detail-page .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.justimmo-back-link {
    margin-bottom: 20px;
}

.justimmo-back-link.bottom {
    margin-top: 40px;
    margin-bottom: 0;
}

.back-button {
    display: inline-block;
    padding: 10px 20px;
    background: #f8f9fa;
    color: var(--justimmo-text-color);
    text-decoration: none;
    border-radius: 5px;
    border: 1px solid var(--justimmo-border-color);
    transition: all 0.3s ease;
}

.back-button:hover {
    background: var(--justimmo-primary-color);
    color: #fff;
    text-decoration: none;
}

.property-header {
    margin-bottom: 30px;
    border-bottom: 2px solid var(--justimmo-border-color);
    padding-bottom: 20px;
}

.property-title {
    font-size: 2.5em;
    margin-bottom: 10px;
    color: var(--justimmo-text-color);
}

.property-meta-info {
    color: #666;
    font-size: 0.9em;
}

.property-meta-info span {
    margin-right: 20px;
}

.property-main-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    margin-bottom: 40px;
}

.property-images img {
    width: 100%;
    height: auto;
    border-radius: 8px;
    margin-bottom: 15px;
}

.property-info h2 {
    color: var(--justimmo-text-color);
    border-bottom: 1px solid var(--justimmo-border-color);
    padding-bottom: 10px;
    margin-bottom: 15px;
}

.property-price-section {
    margin-bottom: 30px;
}

.price-main {
    font-size: 2em;
    color: var(--justimmo-primary-color);
    margin-bottom: 5px;
}

.price-additional {
    color: #666;
    font-size: 0.9em;
}

.property-location-section,
.property-specs-section,
.property-description-section {
    margin-bottom: 30px;
}

.property-specs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
}

.spec-item {
    background-color: #00000012;
    color: var(--justimmo-text-color);
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    white-space: nowrap;
}

.description-content {
    line-height: 1.6;
    color: var(--justimmo-text-color);
}

/* Verhindert mehrfache Zeilenumbrüche */
.description-content br + br {
    display: none;
}

/* Responsive Design */
@media (max-width: 768px) {
    .property-main-content {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .property-title {
        font-size: 2em;
    }
}
</style>

<?php
// Load WordPress footer
get_footer();
?>