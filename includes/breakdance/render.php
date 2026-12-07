<?php
defined('ABSPATH') || exit;

final class PH_Breakdance_Render {
    /** label, PH_Property attribute or method (prefixed @). */
    public static function fields() {
        return array(
            'property-address-full' => array('Full Address', '@get_formatted_full_address'),
            'property-address-name-number' => array('Address Name / Number', 'address_name_number'),
            'property-address-street' => array('Address Street', 'address_street'),
            'property-address-line-2' => array('Address Line 2', 'address_two'),
            'property-address-town-city' => array('Town / City', 'address_three'),
            'property-address-county' => array('County', 'address_four'),
            'property-address-postcode' => array('Postcode', 'address_postcode'),
            'property-price' => array('Price', '@get_formatted_price'),
            'property-price-qualifier' => array('Price Qualifier', 'price_qualifier'),
            'property-bedrooms' => array('Bedrooms', 'bedrooms'),
            'property-bathrooms' => array('Bathrooms', 'bathrooms'),
            'property-reception-rooms' => array('Reception Rooms', 'reception_rooms'),
            'property-availability' => array('Availability', 'availability'),
            'property-type' => array('Property Type', 'property_type'),
            'property-tenure' => array('Tenure', 'tenure'),
            'property-furnished' => array('Furnished', 'furnished'),
            'property-deposit' => array('Deposit', '@get_formatted_deposit'),
            'property-floor-area' => array('Floor Area', '@get_formatted_floor_area'),
            'property-council-tax-band' => array('Council Tax Band', 'council_tax_band'),
            'property-let-available-date' => array('Available Date', '@get_available_date'),
            'property-reference-number' => array('Reference Number', 'reference_number'),
            'property-location' => array('Location', 'location'),
            'property-marketing-flag' => array('Marketing Flag', 'marketing_flag'),
            'property-office-name' => array('Office Name', 'office_name'),
            'property-office-address' => array('Office Address', 'office_address'),
            'property-office-email-address' => array('Office Email', 'office_email_address'),
            'property-office-telephone-number' => array('Office Telephone', 'office_telephone_number'),
            'property-negotiator-name' => array('Negotiator Name', 'negotiator_name'),
            'property-negotiator-email-address' => array('Negotiator Email', 'negotiator_email_address'),
            'property-negotiator-telephone-number' => array('Negotiator Telephone', 'negotiator_telephone_number'),
            'property-summary-description' => array('Summary Description', 'post_excerpt'),
        );
    }
    public static function definitions() {
        return array_merge(self::fields(), array(
            'property-search-form' => array('Property Search Form'),
            'property-search-results' => array('Property Search Results'),
            'property-search-order' => array('Search Order'),
            'property-search-result-count' => array('Search Result Count'),
            'property-image' => array('Property Image'),
            'property-images' => array('Property Image Slideshow'),
            'property-gallery' => array('Property Gallery'),
            'property-features' => array('Property Features'),
            'property-full-description' => array('Full Description'),
            'property-enquiry-form' => array('Property Enquiry Form'),
            'property-enquiry-form-link' => array('Enquiry Form Link'),
            'property-map' => array('Property Map'),
            'property-map-link' => array('Map Link'),
            'property-street-view' => array('Street View'),
            'property-floorplans' => array('Floorplans'),
            'property-floorplans-link' => array('Floorplans Link'),
            'property-epcs' => array('EPCs'),
            'property-epcs-link' => array('EPCs Link'),
            'property-brochures-link' => array('Brochures Link'),
            'property-virtual-tours-link' => array('Virtual Tours Link'),
            'property-embedded-virtual-tours' => array('Embedded Virtual Tours'),
            'property-actions' => array('Property Actions'),
            'property-meta' => array('Property Meta'),
            'property-negotiator-photo' => array('Negotiator Photo'),
            'property-not-on-market-message' => array('Not On Market Message'),
            'property-tabbed-details' => array('Tabbed Property Details'),
            'property-additional-field' => array('Additional Field'),
            'back-to-search' => array('Back To Search'),
        ));
    }
    public static function controls($key) {
        $yesno = array('yes' => 'Yes', 'no' => 'No');
        $controls = array();
        if (!in_array($key, array('property-search-form', 'property-search-results', 'property-search-order', 'property-search-result-count'), true)) {
            $controls['property_id'] = array('Property ID (optional override)', 'number', '');
        }
        if (isset(self::fields()[$key]) || $key === 'property-additional-field') {
            $controls['before'] = array('Before', 'text', '');
            $controls['after'] = array('After', 'text', '');
        }
        if ($key === 'property-price') {
            $controls['show_qualifier'] = array('Show Price Qualifier', 'dropdown', 'yes', $yesno);
        }
        if ($key === 'property-additional-field') {
            $controls['field'] = array('Property Field / Meta Key', 'text', '');
        }
        if ($key === 'property-search-form') {
            $departments = array('' => 'Property Hive default');
            foreach (ph_get_departments() as $slug => $department) {
                $departments[$slug] = is_array($department) ? ($department['name'] ?? $slug) : $department;
            }
            $controls['form_id'] = array('Search Form ID', 'text', 'breakdance');
            $controls['department'] = array('Default Department', 'dropdown', '', $departments);
        }
        if (in_array($key, array('property-search-results', 'property-search-result-count'), true)) {
            $controls['query_mode'] = array('Query', 'dropdown', 'search', array('search' => 'Search / primary department', 'sales' => 'Sales', 'lettings' => 'Lettings', 'commercial' => 'Commercial', 'featured' => 'Featured'));
            $controls['query_id'] = array('Query ID (match custom loop)', 'text', 'default');
            $controls['per_page'] = array('Properties Per Page (match custom loop)', 'number', 12);
        }
        if ($key === 'property-search-results') {
            $controls['columns'] = array('Columns', 'number', 3);
            $controls['card_block'] = array('Breakdance Global Block ID (optional property card)', 'number', '');
            $controls['show_count'] = array('Show Result Count', 'dropdown', 'yes', $yesno);
            $controls['show_order'] = array('Show Ordering', 'dropdown', 'yes', $yesno);
        }
        if (in_array($key, array('property-image', 'property-gallery', 'property-images'), true)) {
            $sizes = array('full' => 'Full');
            foreach (get_intermediate_image_sizes() as $size) { $sizes[$size] = $size; }
            $controls['image_size'] = array('Image Size', 'dropdown', 'large', $sizes);
            $controls['link_to'] = array('Link To', 'dropdown', $key === 'property-image' ? 'property' : 'lightbox', array('property' => 'Property', 'lightbox' => 'Lightbox', 'none' => 'None', 'blank' => 'Image In New Tab'));
            $controls['max_images'] = array('Maximum Images (0 = all)', 'number', $key === 'property-image' ? 1 : 0);
        }
        if ($key === 'property-image') { $controls['image_number'] = array('Image Number', 'number', 1); }
        if (in_array($key, array('property-map', 'property-street-view'), true)) {
            $controls['height'] = array('Height (pixels)', 'number', 400);
            $controls['zoom'] = array('Zoom', 'number', 15);
            $controls['scrollwheel'] = array('Scrollwheel Zoom', 'dropdown', 'false', array('true' => 'Yes', 'false' => 'No'));
        }
        if (substr($key, -5) === '-link' || $key === 'back-to-search') {
            $controls['label'] = array('Link Label', 'text', $key === 'back-to-search' ? 'Back to search' : self::definitions()[$key][0]);
        }
        return $controls;
    }
    public static function property($id = 0) {
        if (!$id) { $id = get_the_ID(); }
        if (!$id || get_post_type($id) !== 'property') { return null; }
        if (get_post_status($id) !== 'publish' && !current_user_can('read_post', $id)) { return null; }
        return get_property((int) $id);
    }
    public static function value($key, $property) {
        if (!$property || !isset(self::fields()[$key])) { return ''; }
        $source = self::fields()[$key][1];
        if ($source === 'post_excerpt') { return get_post_field('post_excerpt', $property->id); }
        $value = $source[0] === '@' ? $property->{substr($source, 1)}() : $property->{$source};
        return is_scalar($value) ? (string) $value : '';
    }
    public static function render($key, $settings = array(), $builder = false) {
        $defaults = array();
        foreach (self::controls($key) as $name => $spec) { $defaults[$name] = $spec[2]; }
        $settings = array_merge($defaults, $settings);
        if (!isset(self::definitions()[$key])) { return ''; }
        $global = in_array($key, array('property-search-form', 'property-search-results', 'property-search-order', 'property-search-result-count'), true);
        $property = $global ? null : self::property(absint($settings['property_id'] ?? 0));
        if (!$global && !$property) {
            return $builder ? '<div class="phbd-placeholder">' . esc_html(self::definitions()[$key][0] . ': select a property in Preview or set Property ID.') . '</div>' : '';
        }
        // PH templates depend on both globals. Restore the caller's exact context even on errors.
        $previous = array();
        foreach (array('post', 'property', 'propertyhive_loop', 'id', 'authordata', 'currentday', 'currentmonth', 'page', 'pages', 'multipage', 'more', 'numpages') as $name) {
            $previous[$name] = array(array_key_exists($name, $GLOBALS), $GLOBALS[$name] ?? null);
        }
        $level = ob_get_level();
        ob_start();
        try {
            if ($property) {
                $GLOBALS['post'] = get_post($property->id);
                $GLOBALS['property'] = $property;
            }
            echo '<div class="phbd-content propertyhive" data-phbd-element="' . esc_attr($key) . '"' . ($property ? ' data-property-id="' . (int) $property->id . '"' : '') . '>';
            self::output($key, $settings, $property, $builder);
            echo '</div>';
            $html = ob_get_clean();
        } finally {
            while (ob_get_level() > $level) { ob_end_clean(); }
            foreach ($previous as $name => $snapshot) {
                if ($snapshot[0]) { $GLOBALS[$name] = $snapshot[1]; } else { unset($GLOBALS[$name]); }
            }
        }
        return $html;
    }
    private static function output($key, $s, $p, $builder) {
        if (isset(self::fields()[$key])) {
            echo wp_kses_post($s['before'] ?? '');
            if ($key === 'property-price') {
                echo '<div class="price">' . wp_kses_post($p->get_formatted_price());
                if (($s['show_qualifier'] ?? 'yes') === 'yes' && $p->price_qualifier) {
                    echo ' <span class="price-qualifier">' . esc_html($p->price_qualifier) . '</span>';
                }
                echo '</div>';
            } else {
                // Property fields contain text; only formatting methods produce trusted HTML.
                $source = self::fields()[$key][1];
                $value = self::value($key, $p);
                echo $source[0] === '@' ? wp_kses_post($value) : esc_html($value);
            }
            echo wp_kses_post($s['after'] ?? '');
            return;
        }
        $functions = array(
            'property-features' => 'propertyhive_template_single_features',
            'property-full-description' => 'propertyhive_template_single_description',
            'property-enquiry-form' => 'propertyhive_enquiry_form',
            'property-actions' => 'propertyhive_template_single_actions',
            'property-meta' => 'propertyhive_template_single_meta',
            'property-search-order' => 'propertyhive_catalog_ordering',
        );
        if (isset($functions[$key])) { call_user_func($functions[$key]); return; }
        switch ($key) {
            case 'property-search-form':
                echo PH_Shortcodes::property_search_form(array('id' => sanitize_key($s['form_id']), 'default_department' => $s['department']));
                break;
            case 'property-search-result-count':
                self::count(PH_Breakdance::results_query($s));
                break;
            case 'property-search-results':
                self::results($s, $builder);
                break;
            case 'property-image': case 'property-gallery': case 'property-images':
                self::images($key, $s, $p);
                break;
            case 'property-map': case 'property-street-view':
                $args = array('id' => wp_unique_id('phbd_'), 'init_on_load' => 'false', 'height' => max(100, (int) $s['height']), 'zoom' => min(20, max(1, (int) $s['zoom'])), 'scrollwheel' => $s['scrollwheel'] === 'true' ? 'true' : 'false');
                // PH street view uses one fixed canvas/function name. Its embed mode is safe to repeat.
                if ($key === 'property-street-view') { $args['embed'] = 'true'; }
                if ($key === 'property-map') { get_property_map($args); } else { get_property_street_view($args); }
                break;
            case 'property-floorplans': case 'property-epcs': case 'property-floorplans-link': case 'property-epcs-link': case 'property-brochures-link':
                self::documents($key, $s, $p);
                break;
            case 'property-virtual-tours-link': case 'property-embedded-virtual-tours':
                foreach ((array) $p->get_virtual_tours() as $tour) {
                    if (empty($tour['url'])) { continue; }
                    $label = $tour['label'] ?? 'Virtual tour';
                    if ($key === 'property-embedded-virtual-tours') {
                        $embed = wp_oembed_get($tour['url']);
                        if ($embed) { echo $embed; } else {
                            echo '<iframe loading="lazy" title="' . esc_attr($label) . '" src="' . esc_url($tour['url']) . '" width="100%" height="500" allowfullscreen></iframe>';
                        }
                    } else {
                        self::link($tour['url'], $s['label'] ?: $label, true);
                    }
                }
                break;
            case 'property-negotiator-photo': echo wp_kses_post($p->negotiator_photo); break;
            case 'property-additional-field':
                $field = sanitize_key($s['field']);
                // Only expose property fields; never read arbitrary WordPress post IDs.
                $value = $field ? $p->{$field} : '';
                if (is_array($value)) { $value = implode(', ', array_filter($value, 'is_scalar')); }
                if (is_scalar($value) && $value !== '') { echo wp_kses_post($s['before'] . $value . $s['after']); }
                break;
            case 'back-to-search':
                $url = isset($_SESSION['last_search']) && is_string($_SESSION['last_search']) ? $_SESSION['last_search'] : get_permalink(ph_get_page_id('search_results'));
                self::link($url, $s['label']);
                break;
            case 'property-not-on-market-message':
                if ($p->on_market !== 'yes') { echo '<div class="alert">' . esc_html__('This property is not currently available. It may be sold or temporarily removed from the market.', 'propertyhive') . '</div>'; }
                break;
            case 'property-enquiry-form-link':
                $id = wp_unique_id('phbd-enquiry-');
                echo '<a data-fancybox data-src="#' . esc_attr($id) . '" href="#' . esc_attr($id) . '">' . esc_html($s['label']) . '</a><div id="' . esc_attr($id) . '" style="display:none">';
                propertyhive_enquiry_form();
                echo '</div>';
                break;
            case 'property-map-link':
                $id = wp_unique_id('phbd-map-');
                echo '<a data-fancybox data-src="#' . esc_attr($id) . '" href="#' . esc_attr($id) . '">' . esc_html($s['label']) . '</a><div id="' . esc_attr($id) . '" style="display:none;width:800px;max-width:90vw">';
                get_property_map(array('id' => wp_unique_id('phbd_'), 'init_on_load' => 'false', 'height' => 400));
                echo '</div>';
                break;
            case 'property-tabbed-details': self::tabs($p); break;
        }
    }
    private static function link($url, $label, $blank = false) {
        if (!$url) { return; }
        echo '<a href="' . esc_url($url) . '"' . ($blank ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . esc_html($label) . '</a> ';
    }
    public static function photos($p, $size = 'large') {
        $photos = array();
        if (get_option('propertyhive_images_stored_as', '') === 'urls') {
            foreach ((array) $p->_photo_urls as $photo) {
                if (!empty($photo['url'])) { $photos[] = array('url' => $photo['url'], 'full' => $photo['url'], 'alt' => $photo['title'] ?? '', 'id' => 0); }
            }
        } else {
            foreach ((array) $p->get_gallery_attachment_ids() as $id) {
                $url = wp_get_attachment_image_url($id, $size);
                if ($url) { $photos[] = array('url' => $url, 'full' => wp_get_attachment_url($id), 'alt' => get_post_meta($id, '_wp_attachment_image_alt', true), 'id' => $id); }
            }
        }
        return $photos;
    }
    private static function images($key, $s, $p) {
        $photos = self::photos($p, $s['image_size']);
        if ($key === 'property-image') { $photos = array_slice($photos, max(0, (int) $s['image_number'] - 1), 1); }
        elseif ((int) $s['max_images'] > 0) { $photos = array_slice($photos, 0, (int) $s['max_images']); }
        $gallery = wp_unique_id('phbd-gallery-');
        $slideshow = $key === 'property-images';
        echo '<div class="' . ($slideshow ? 'phbd-slideshow' : 'phbd-gallery') . '"' . ($slideshow ? ' role="region" aria-roledescription="carousel" aria-label="Property photos" tabindex="0"' : '') . '>';
        foreach ($photos as $i => $photo) {
            echo '<div class="phbd-photo"' . ($slideshow && $i > 0 ? ' hidden' : '') . '>';
            if ($s['link_to'] === 'lightbox') {
                echo '<a data-fancybox="' . esc_attr($gallery) . '" href="' . esc_url($photo['full']) . '">';
            } elseif ($s['link_to'] !== 'none') {
                echo '<a href="' . esc_url($s['link_to'] === 'property' ? get_permalink($p->id) : $photo['full']) . '"' . ($s['link_to'] === 'blank' ? ' target="_blank" rel="noopener noreferrer"' : '') . '>';
            }
            if ($photo['id']) { echo wp_get_attachment_image($photo['id'], $s['image_size']); }
            else { echo '<img loading="lazy" src="' . esc_url($photo['url']) . '" alt="' . esc_attr($photo['alt']) . '">'; }
            if ($s['link_to'] !== 'none') { echo '</a>'; }
            echo '</div>';
        }
        if ($slideshow && count($photos) > 1) {
            echo '<div class="phbd-slideshow-controls"><button type="button" data-phbd-slide="-1" aria-label="Previous photo">&#8592;</button><span class="phbd-slide-count" aria-live="polite">1 / ' . count($photos) . '</span><button type="button" data-phbd-slide="1" aria-label="Next photo">&#8594;</button></div>';
        }
        echo '</div>';
    }
    private static function documents($key, $s, $p) {
        $type = strpos($key, 'floorplans') !== false ? 'floorplan' : (strpos($key, 'brochures') !== false ? 'brochure' : 'epc');
        $items = array();
        if (get_option('propertyhive_' . $type . 's_stored_as', '') === 'urls') {
            $items = (array) $p->{'_' . $type . '_urls'};
        } else {
            $method = 'get_' . $type . '_attachment_ids';
            foreach ((array) $p->{$method}() as $id) {
                $items[] = array('url' => wp_get_attachment_url($id), 'id' => $id);
            }
        }
        $group = wp_unique_id('phbd-documents-');
        foreach ($items as $item) {
            $url = $item['url'] ?? '';
            if (!$url) { continue; }
            $label = $s['label'] ?? ucfirst($type);
            $image = preg_match('/\.(jpe?g|png|gif|webp)(?:\?.*)?$/i', $url);
            echo '<a href="' . esc_url($url) . '"' . ($image ? ' data-fancybox="' . esc_attr($group) . '"' : ' target="_blank" rel="noopener noreferrer"') . '>';
            if (substr($key, -5) !== '-link' && $image) { echo '<img loading="lazy" src="' . esc_url($url) . '" alt="' . esc_attr(ucfirst($type)) . '">'; }
            else { echo esc_html($label); }
            echo '</a> ';
        }
    }
    private static function count($q) { propertyhive_result_count(max(1, (int) $q->get('paged')), (int) $q->get('posts_per_page'), (int) $q->found_posts); }
    private static function results($s, $builder) {
        $q = PH_Breakdance::results_query($s);
        if ($s['show_count'] === 'yes') { self::count($q); }
        if ($s['show_order'] === 'yes') { propertyhive_catalog_ordering(); }
        if (!$q->have_posts()) { echo '<p class="phbd-no-results">' . esc_html__('No properties found.', 'propertyhive-breakdance') . '</p>'; return; }
        $columns = min(6, max(1, (int) $s['columns']));
        echo '<div class="phbd-results" style="--phbd-columns:' . $columns . '">';
        $block = absint($s['card_block']);
        $posts = $q->posts;
        foreach ($posts as $post) {
            $GLOBALS['post'] = $post;
            setup_postdata($post);
            ph_setup_property_data($post);
            echo '<div class="phbd-result">';
            if ($block && get_post_type($block) === 'breakdance_block') {
                echo do_shortcode('[breakdance_block blockId="' . $block . '"]');
            } else {
                echo self::render('property-image', array('link_to' => 'property'), $builder);
                echo '<h3><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a></h3>';
                echo self::render('property-price', array(), $builder);
                echo self::render('property-meta', array(), $builder);
            }
            echo '</div>';
        }
        echo '</div>';
        echo '<nav class="phbd-pagination" aria-label="Property results pages">';
        $base = str_replace('999999999', '%#%', add_query_arg('phbd_page', 999999999));
        echo paginate_links(array('base' => $base, 'format' => '', 'total' => $q->max_num_pages, 'current' => max(1, (int) $q->get('paged')), 'type' => 'list'));
        echo '</nav>';
    }
    private static function tabs($p) {
        $tabs = array('description' => array('Description', 'property-full-description'), 'features' => array('Features', 'property-features'), 'floorplans' => array('Floorplans', 'property-floorplans'), 'epcs' => array('EPCs', 'property-epcs'), 'enquiry' => array('Enquire', 'property-enquiry-form'));
        $id = wp_unique_id('phbd-tabs-');
        echo '<div class="phbd-tabs"><div role="tablist" aria-label="Property details">';
        $i = 0;
        foreach ($tabs as $key => $tab) {
            echo '<button type="button" role="tab" id="' . esc_attr($id . $key . '-tab') . '" aria-controls="' . esc_attr($id . $key) . '" aria-selected="' . (!$i ? 'true' : 'false') . '" tabindex="' . (!$i ? '0' : '-1') . '">' . esc_html($tab[0]) . '</button>';
            ++$i;
        }
        echo '</div>';
        $i = 0;
        foreach ($tabs as $key => $tab) {
            echo '<div role="tabpanel" id="' . esc_attr($id . $key) . '" aria-labelledby="' . esc_attr($id . $key . '-tab') . '"' . ($i ? ' hidden' : '') . '>';
            echo self::render($tab[1], array('property_id' => $p->id));
            echo '</div>';
            ++$i;
        }
        echo '</div>';
    }
}
