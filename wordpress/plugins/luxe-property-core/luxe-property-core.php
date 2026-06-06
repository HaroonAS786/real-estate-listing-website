<?php
/**
 * Plugin Name: Luxe Property Core
 * Description: Lightweight real estate property and agent CPTs, search form, property cards, and single-property lead sections for an MVP listing website.
 * Version: 1.0.0
 * Author: LuxePoint Realty
 * License: GPL-2.0-or-later
 * Text Domain: luxe-property-core
 */

if (!defined('ABSPATH')) {
    exit;
}

const LUXE_PROPERTY_META = [
    '_luxe_price' => 'Price',
    '_luxe_currency' => 'Currency',
    '_luxe_price_label' => 'Price Label',
    '_luxe_address' => 'Address',
    '_luxe_bedrooms' => 'Bedrooms',
    '_luxe_bathrooms' => 'Bathrooms',
    '_luxe_area' => 'Area',
    '_luxe_area_unit' => 'Area Unit',
    '_luxe_video_url' => 'Video Tour URL',
    '_luxe_map_url' => 'Map URL',
    '_luxe_agent_name' => 'Agent Name',
    '_luxe_agent_phone' => 'Agent Phone',
    '_luxe_agent_email' => 'Agent Email',
    '_luxe_whatsapp' => 'WhatsApp Number',
    '_luxe_featured' => 'Featured Property',
];

add_action('init', 'luxe_register_content_types');
add_action('add_meta_boxes', 'luxe_add_property_meta_boxes');
add_action('save_post_luxe_property', 'luxe_save_property_meta');
add_action('wp_enqueue_scripts', 'luxe_enqueue_assets');
add_shortcode('luxe_property_search', 'luxe_property_search_shortcode');
add_shortcode('luxe_featured_properties', 'luxe_featured_properties_shortcode');
add_shortcode('luxe_recent_properties', 'luxe_recent_properties_shortcode');
add_shortcode('luxe_mortgage_calculator', 'luxe_mortgage_calculator_shortcode');
add_filter('the_content', 'luxe_append_single_property_details');
add_action('pre_get_posts', 'luxe_apply_archive_filters');

register_activation_hook(__FILE__, function (): void {
    luxe_register_content_types();
    luxe_seed_default_terms();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function (): void {
    flush_rewrite_rules();
});

function luxe_register_content_types(): void
{
    register_post_type('luxe_property', [
        'labels' => [
            'name' => __('Properties', 'luxe-property-core'),
            'singular_name' => __('Property', 'luxe-property-core'),
            'add_new_item' => __('Add New Property', 'luxe-property-core'),
            'edit_item' => __('Edit Property', 'luxe-property-core'),
        ],
        'public' => true,
        'has_archive' => 'properties',
        'menu_icon' => 'dashicons-admin-home',
        'rewrite' => ['slug' => 'property'],
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
        'show_in_rest' => true,
    ]);

    register_post_type('luxe_agent', [
        'labels' => [
            'name' => __('Agents', 'luxe-property-core'),
            'singular_name' => __('Agent', 'luxe-property-core'),
            'add_new_item' => __('Add New Agent', 'luxe-property-core'),
            'edit_item' => __('Edit Agent', 'luxe-property-core'),
        ],
        'public' => true,
        'has_archive' => 'agents',
        'menu_icon' => 'dashicons-businessperson',
        'rewrite' => ['slug' => 'agents'],
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail', 'revisions'],
        'show_in_rest' => true,
    ]);

    $taxonomies = [
        'luxe_property_status' => ['Property Status', 'property-status', ['For Sale', 'For Rent']],
        'luxe_property_type' => ['Property Type', 'property-type', ['Apartment', 'Villa', 'Townhouse', 'Commercial', 'Land']],
        'luxe_property_location' => ['Property Location', 'property-location', ['Miami', 'London', 'Dubai', 'Kuala Lumpur', 'Amsterdam', 'Bali']],
        'luxe_property_feature' => ['Property Feature', 'property-feature', ['Pool', 'Gym', 'Balcony', 'Parking', 'Furnished', 'Sea View']],
    ];

    foreach ($taxonomies as $taxonomy => [$label, $slug]) {
        register_taxonomy($taxonomy, ['luxe_property'], [
            'labels' => [
                'name' => __($label, 'luxe-property-core'),
                'singular_name' => __($label, 'luxe-property-core'),
            ],
            'public' => true,
            'hierarchical' => true,
            'rewrite' => ['slug' => $slug],
            'show_admin_column' => true,
            'show_in_rest' => true,
        ]);
    }
}

function luxe_seed_default_terms(): void
{
    $terms = [
        'luxe_property_status' => ['For Sale', 'For Rent'],
        'luxe_property_type' => ['Apartment', 'Villa', 'Townhouse', 'Commercial', 'Land'],
        'luxe_property_location' => ['Miami', 'London', 'Dubai', 'Kuala Lumpur', 'Amsterdam', 'Bali'],
        'luxe_property_feature' => ['Pool', 'Gym', 'Balcony', 'Parking', 'Furnished', 'Sea View'],
    ];

    foreach ($terms as $taxonomy => $names) {
        foreach ($names as $name) {
            if (!term_exists($name, $taxonomy)) {
                wp_insert_term($name, $taxonomy);
            }
        }
    }
}

function luxe_add_property_meta_boxes(): void
{
    add_meta_box(
        'luxe_property_details',
        __('Property Details', 'luxe-property-core'),
        'luxe_render_property_meta_box',
        'luxe_property',
        'normal',
        'high'
    );
}

function luxe_render_property_meta_box(WP_Post $post): void
{
    wp_nonce_field('luxe_save_property_meta', 'luxe_property_meta_nonce');

    echo '<div class="luxe-admin-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;">';

    foreach (LUXE_PROPERTY_META as $key => $label) {
        $value = get_post_meta($post->ID, $key, true);
        $type = in_array($key, ['_luxe_video_url', '_luxe_map_url'], true) ? 'url' : 'text';
        $type = in_array($key, ['_luxe_price', '_luxe_bedrooms', '_luxe_bathrooms', '_luxe_area'], true) ? 'number' : $type;

        echo '<label style="display:grid;gap:6px;font-weight:600;">';
        echo esc_html($label);

        if ($key === '_luxe_featured') {
            printf(
                '<select name="%1$s"><option value="">No</option><option value="1" %2$s>Yes</option></select>',
                esc_attr($key),
                selected($value, '1', false)
            );
        } else {
            printf(
                '<input type="%1$s" name="%2$s" value="%3$s" style="width:100%%;" />',
                esc_attr($type),
                esc_attr($key),
                esc_attr($value)
            );
        }

        echo '</label>';
    }

    echo '</div>';
}

function luxe_save_property_meta(int $post_id): void
{
    if (!isset($_POST['luxe_property_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['luxe_property_meta_nonce'])), 'luxe_save_property_meta')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    foreach (array_keys(LUXE_PROPERTY_META) as $key) {
        $raw = isset($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
        $value = in_array($key, ['_luxe_video_url', '_luxe_map_url'], true)
            ? esc_url_raw($raw)
            : sanitize_text_field($raw);

        update_post_meta($post_id, $key, $value);
    }
}

function luxe_enqueue_assets(): void
{
    wp_enqueue_style(
        'luxe-property-core',
        plugin_dir_url(__FILE__) . 'assets/css/luxe-property-core.css',
        [],
        '1.0.0'
    );
}

function luxe_property_search_shortcode(): string
{
    $action = get_post_type_archive_link('luxe_property') ?: home_url('/properties/');
    ob_start();
    ?>
    <form class="luxe-search-panel" action="<?php echo esc_url($action); ?>" method="get">
        <input type="search" name="keyword" placeholder="<?php esc_attr_e('Location, keyword, or property ID', 'luxe-property-core'); ?>" value="<?php echo esc_attr($_GET['keyword'] ?? ''); ?>" />
        <?php luxe_taxonomy_select('luxe_property_status', 'status', __('Sale or Rent', 'luxe-property-core')); ?>
        <?php luxe_taxonomy_select('luxe_property_type', 'type', __('Property Type', 'luxe-property-core')); ?>
        <input type="number" name="max_price" placeholder="<?php esc_attr_e('Max Price', 'luxe-property-core'); ?>" value="<?php echo esc_attr($_GET['max_price'] ?? ''); ?>" />
        <select name="bedrooms">
            <option value=""><?php esc_html_e('Bedrooms', 'luxe-property-core'); ?></option>
            <?php foreach ([1, 2, 3, 4, 5] as $bedroom) : ?>
                <option value="<?php echo esc_attr((string) $bedroom); ?>" <?php selected($_GET['bedrooms'] ?? '', (string) $bedroom); ?>><?php echo esc_html($bedroom . '+'); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit"><?php esc_html_e('Search', 'luxe-property-core'); ?></button>
    </form>
    <?php
    return (string) ob_get_clean();
}

function luxe_taxonomy_select(string $taxonomy, string $name, string $placeholder): void
{
    $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false]);
    $current = sanitize_text_field(wp_unslash($_GET[$name] ?? ''));

    echo '<select name="' . esc_attr($name) . '">';
    echo '<option value="">' . esc_html($placeholder) . '</option>';

    if (!is_wp_error($terms)) {
        foreach ($terms as $term) {
            printf(
                '<option value="%1$s" %2$s>%3$s</option>',
                esc_attr($term->slug),
                selected($current, $term->slug, false),
                esc_html($term->name)
            );
        }
    }

    echo '</select>';
}

function luxe_featured_properties_shortcode(array $atts): string
{
    $atts = shortcode_atts(['limit' => 3], $atts, 'luxe_featured_properties');

    return luxe_render_property_grid([
        'posts_per_page' => absint($atts['limit']),
        'meta_key' => '_luxe_featured',
        'meta_value' => '1',
    ]);
}

function luxe_recent_properties_shortcode(array $atts): string
{
    $atts = shortcode_atts(['limit' => 3], $atts, 'luxe_recent_properties');

    return luxe_render_property_grid([
        'posts_per_page' => absint($atts['limit']),
    ]);
}

function luxe_render_property_grid(array $args): string
{
    $query = new WP_Query(array_merge([
        'post_type' => 'luxe_property',
        'post_status' => 'publish',
        'posts_per_page' => 3,
    ], $args));

    if (!$query->have_posts()) {
        return '<p>' . esc_html__('No properties found.', 'luxe-property-core') . '</p>';
    }

    ob_start();
    echo '<div class="luxe-property-grid">';
    while ($query->have_posts()) {
        $query->the_post();
        luxe_render_property_card(get_the_ID());
    }
    echo '</div>';
    wp_reset_postdata();

    return (string) ob_get_clean();
}

function luxe_render_property_card(int $post_id): void
{
    $price = luxe_format_price($post_id);
    $location_terms = get_the_terms($post_id, 'luxe_property_location');
    $location = (!is_wp_error($location_terms) && $location_terms) ? $location_terms[0]->name : get_post_meta($post_id, '_luxe_address', true);
    $beds = get_post_meta($post_id, '_luxe_bedrooms', true);
    $baths = get_post_meta($post_id, '_luxe_bathrooms', true);
    $area = get_post_meta($post_id, '_luxe_area', true);
    $area_unit = get_post_meta($post_id, '_luxe_area_unit', true) ?: 'sq ft';
    ?>
    <article class="luxe-property-card">
        <a href="<?php echo esc_url(get_permalink($post_id)); ?>" class="luxe-property-card__media">
            <?php if (has_post_thumbnail($post_id)) : ?>
                <?php echo get_the_post_thumbnail($post_id, 'large', ['class' => 'luxe-property-card__image']); ?>
            <?php else : ?>
                <span class="luxe-property-card__placeholder"><?php esc_html_e('Property Image', 'luxe-property-core'); ?></span>
            <?php endif; ?>
        </a>
        <div class="luxe-property-card__body">
            <div class="luxe-property-card__price"><?php echo esc_html($price); ?></div>
            <h3 class="luxe-property-card__title"><a href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php echo esc_html(get_the_title($post_id)); ?></a></h3>
            <div class="luxe-property-card__location"><?php echo esc_html($location); ?></div>
            <div class="luxe-property-card__meta">
                <?php if ($beds !== '') : ?><span><?php echo esc_html($beds); ?> beds</span><?php endif; ?>
                <?php if ($baths !== '') : ?><span><?php echo esc_html($baths); ?> baths</span><?php endif; ?>
                <?php if ($area !== '') : ?><span><?php echo esc_html($area . ' ' . $area_unit); ?></span><?php endif; ?>
            </div>
            <a class="luxe-property-card__button" href="<?php echo esc_url(get_permalink($post_id)); ?>"><?php esc_html_e('View Details', 'luxe-property-core'); ?></a>
        </div>
    </article>
    <?php
}

function luxe_format_price(int $post_id): string
{
    $currency = get_post_meta($post_id, '_luxe_currency', true) ?: 'USD';
    $price = (float) get_post_meta($post_id, '_luxe_price', true);
    $label = get_post_meta($post_id, '_luxe_price_label', true);

    if ($price <= 0) {
        return __('Price on request', 'luxe-property-core');
    }

    $formatted = $currency . ' ' . number_format($price);

    return $label ? $formatted . ' / ' . $label : $formatted;
}

function luxe_mortgage_calculator_shortcode(): string
{
    ob_start();
    ?>
    <section class="luxe-mortgage-box">
        <h3><?php esc_html_e('Estimate Your Monthly Payment', 'luxe-property-core'); ?></h3>
        <div class="luxe-mortgage-box__grid">
            <label><?php esc_html_e('Property Price', 'luxe-property-core'); ?><input type="number" placeholder="850000" /></label>
            <label><?php esc_html_e('Down Payment', 'luxe-property-core'); ?><input type="number" placeholder="170000" /></label>
            <label><?php esc_html_e('Interest Rate', 'luxe-property-core'); ?><input type="number" placeholder="5.5" step="0.1" /></label>
            <label><?php esc_html_e('Loan Term', 'luxe-property-core'); ?><input type="number" placeholder="25" /></label>
        </div>
        <p><?php esc_html_e('Calculator-ready section for client demos. Connect to a mortgage calculator plugin or custom JavaScript in phase two.', 'luxe-property-core'); ?></p>
    </section>
    <?php
    return (string) ob_get_clean();
}

function luxe_append_single_property_details(string $content): string
{
    if (!is_singular('luxe_property') || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    $post_id = get_the_ID();
    $whatsapp = get_post_meta($post_id, '_luxe_whatsapp', true);
    $phone = get_post_meta($post_id, '_luxe_agent_phone', true);
    $email = get_post_meta($post_id, '_luxe_agent_email', true);
    $video = get_post_meta($post_id, '_luxe_video_url', true);
    $map = get_post_meta($post_id, '_luxe_map_url', true);
    $message = rawurlencode('I would like more details about ' . get_the_title($post_id));

    ob_start();
    ?>
    <section class="luxe-property-detail">
        <div class="luxe-property-detail__facts">
            <strong><?php echo esc_html(luxe_format_price($post_id)); ?></strong>
            <span><?php echo esc_html(get_post_meta($post_id, '_luxe_bedrooms', true)); ?> beds</span>
            <span><?php echo esc_html(get_post_meta($post_id, '_luxe_bathrooms', true)); ?> baths</span>
            <span><?php echo esc_html(get_post_meta($post_id, '_luxe_area', true) . ' ' . (get_post_meta($post_id, '_luxe_area_unit', true) ?: 'sq ft')); ?></span>
        </div>
        <?php if ($video) : ?>
            <p><a href="<?php echo esc_url($video); ?>" target="_blank" rel="noopener"><?php esc_html_e('Watch Video Tour', 'luxe-property-core'); ?></a></p>
        <?php endif; ?>
        <?php if ($map) : ?>
            <p><a href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener"><?php esc_html_e('View Map Location', 'luxe-property-core'); ?></a></p>
        <?php endif; ?>
        <aside class="luxe-agent-panel">
            <h3><?php esc_html_e('Ask About This Property', 'luxe-property-core'); ?></h3>
            <p><?php echo esc_html(get_post_meta($post_id, '_luxe_agent_name', true)); ?></p>
            <?php if ($phone) : ?><p><a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo esc_html($phone); ?></a></p><?php endif; ?>
            <?php if ($email) : ?><p><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></p><?php endif; ?>
            <?php if ($whatsapp) : ?><a class="luxe-whatsapp-button" href="https://wa.me/<?php echo esc_attr(preg_replace('/[^0-9]/', '', $whatsapp)); ?>?text=<?php echo esc_attr($message); ?>" target="_blank" rel="noopener"><?php esc_html_e('WhatsApp Inquiry', 'luxe-property-core'); ?></a><?php endif; ?>
        </aside>
    </section>
    <?php

    return $content . (string) ob_get_clean();
}

function luxe_apply_archive_filters(WP_Query $query): void
{
    if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive('luxe_property')) {
        return;
    }

    if (!empty($_GET['keyword'])) {
        $query->set('s', sanitize_text_field(wp_unslash($_GET['keyword'])));
    }

    $tax_query = [];
    $taxonomy_filters = [
        'status' => 'luxe_property_status',
        'type' => 'luxe_property_type',
    ];

    foreach ($taxonomy_filters as $param => $taxonomy) {
        if (!empty($_GET[$param])) {
            $tax_query[] = [
                'taxonomy' => $taxonomy,
                'field' => 'slug',
                'terms' => sanitize_text_field(wp_unslash($_GET[$param])),
            ];
        }
    }

    if ($tax_query) {
        $query->set('tax_query', $tax_query);
    }

    $meta_query = [];

    if (!empty($_GET['max_price'])) {
        $meta_query[] = [
            'key' => '_luxe_price',
            'value' => (float) $_GET['max_price'],
            'type' => 'NUMERIC',
            'compare' => '<=',
        ];
    }

    if (!empty($_GET['bedrooms'])) {
        $meta_query[] = [
            'key' => '_luxe_bedrooms',
            'value' => (int) $_GET['bedrooms'],
            'type' => 'NUMERIC',
            'compare' => '>=',
        ];
    }

    if ($meta_query) {
        $query->set('meta_query', $meta_query);
    }
}

