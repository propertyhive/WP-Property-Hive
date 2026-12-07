<?php
defined('ABSPATH') || exit;
define('PH_BREAKDANCE_PATH', __DIR__ . '/breakdance');

final class PH_Breakdance {
    private static $queries = array();

    public static function boot() {
        if (!defined('BREAKDANCE_MODE') || BREAKDANCE_MODE !== 'breakdance') {
            return;
        }
        // Breakdance fires its loaded action on init. Also handle late activation/loading.
        if (did_action('breakdance_loaded')) {
            self::register();
        } else {
            add_action('breakdance_loaded', array(__CLASS__, 'register'), 20);
        }
        add_filter('breakdance_query_control_query', array(__CLASS__, 'query_args'));
        add_action('pre_get_posts', array(__CLASS__, 'prepare_query'), 30);
        add_filter('the_posts', array(__CLASS__, 'capture_query'), 20, 2);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'), 30);
    }

    public static function register() {
        if (!class_exists('Breakdance\\Elements\\Element')) {
            return;
        }
        require_once PH_BREAKDANCE_PATH . '/render.php';
        require_once PH_BREAKDANCE_PATH . '/element.php';
        require_once PH_BREAKDANCE_PATH . '/fields.php';
        \Breakdance\Elements\registerCategory('property-hive', 'Property Hive');
        foreach (PH_Breakdance_Render::definitions() as $key => $definition) {
            // One class per element gives Breakdance stable, serializable element identifiers.
            $file = PH_BREAKDANCE_PATH . '/elements/' . $key . '/element.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
        foreach (PH_Breakdance_Render::fields() as $key => $definition) {
            \Breakdance\DynamicData\registerField(new PH_Breakdance_Text_Field($key, $definition[0]));
        }
        \Breakdance\DynamicData\registerField(new PH_Breakdance_Image_Field());
    }

    public static function is_builder() {
        return function_exists('Breakdance\\isRequestFromBuilderIframe') && \Breakdance\isRequestFromBuilderIframe();
    }

    public static function assets() {
        if (!class_exists('PH_Breakdance_Render')) {
            return;
        }
        wp_enqueue_style('phbd', PH()->plugin_url() . '/assets/css/breakdance.css', array(), PH_VERSION);
        wp_enqueue_script('phbd', PH()->plugin_url() . '/assets/js/breakdance/breakdance.js', array('jquery', 'propertyhive_search'), PH_VERSION, true);
        wp_enqueue_script('propertyhive_fancybox');
        wp_enqueue_style('propertyhive_fancybox_css');
    }

    /** Opt in with phbd_query=search|sales|lettings|commercial|featured. */
    public static function query_args($args) {
        if (is_string($args)) {
            $parsed = array();
            wp_parse_str($args, $parsed);
            if (empty($parsed['phbd_query'])) {
                return $args;
            }
            $args = $parsed;
        }
        if (!is_array($args) || empty($args['phbd_query'])) {
            return $args;
        }
        $args['post_type'] = 'property';
        $args['post_status'] = 'publish';
        if (!isset($args['paged'])) {
            $args['paged'] = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
        }
        // Apply PH logic on the real query, where its SQL hooks can see ph_query.
        return $args;
    }

    public static function prepare_query($query) {
        $mode = $query->get('phbd_query');
        if (!in_array($mode, array('search', 'sales', 'lettings', 'commercial', 'featured'), true) || $query->get('phbd_prepared')) {
            return;
        }
        if (!isset(PH()->query) || !is_callable(array(PH()->query, 'property_query'))) {
            return;
        }
        $query->set('phbd_prepared', true);
        $query->set('post_type', 'property');
        $query->set('post_status', 'publish');
        $departments = array('sales' => 'residential-sales', 'lettings' => 'residential-lettings', 'commercial' => 'commercial');
        $department = $departments[$mode] ?? '';
        if (!$department && $mode === 'search') {
            $department = isset($_GET['department']) && is_string($_GET['department']) ? sanitize_text_field(wp_unslash($_GET['department'])) : get_option('propertyhive_primary_department', 'residential-sales');
        }
        // PH currently reads department from GET/REQUEST; restore both exactly afterwards.
        $get = $_GET;
        $request = $_REQUEST;
        // Keep the caller's OR group separate from the mandatory PH search predicates.
        $incoming_meta = (array) $query->get('meta_query');
        $query->set('meta_query', $incoming_meta ? array($incoming_meta) : array());
        try {
            if ($department) {
                $_GET['department'] = $department;
                $_REQUEST['department'] = $department;
            }
            PH()->query->property_query($query);
        } finally {
            $_GET = $get;
            $_REQUEST = $request;
        }
        $meta = (array) $query->get('meta_query');
        if ($department) {
            foreach ($meta as $key => $clause) {
                if (is_array($clause) && ($clause['key'] ?? '') === '_department') {
                    unset($meta[$key]);
                }
            }
            $meta[] = array('key' => '_department', 'value' => $department);
        }
        if ($mode === 'featured') {
            $meta[] = array('key' => '_featured', 'value' => 'yes');
        }
        // Enforce public visibility even if an incoming custom query uses OR.
        $query->set('meta_query', array('relation' => 'AND', $meta, array('key' => '_on_market', 'value' => 'yes')));
    }

    public static function capture_query($posts, $query) {
        if ($query->get('phbd_query')) {
            $key = self::query_cache_key($query->get('phbd_query_id') ?: 'default', $query->get('phbd_query'), $query->get('posts_per_page'), $query->get('paged'));
            self::$queries[$key] = $query;
        }
        return $posts;
    }

    public static function results_query($settings = array()) {
        global $wp_query;
        $id = sanitize_key($settings['query_id'] ?? 'default');
        $mode = $settings['query_mode'] ?? 'search';
        $per_page = max(1, (int) ($settings['per_page'] ?? 12));
        $paged = self::results_page();
        $archive = is_post_type_archive('property') || is_tax(get_object_taxonomies('property'));
        // Only the default Search mode inherits the current archive. Explicit modes must win.
        if ($mode === 'search' && $archive) {
            if ((int) $wp_query->get('posts_per_page') === $per_page && max(1, (int) $wp_query->get('paged')) === $paged) {
                return $wp_query;
            }
            // Inherit PH's filters and ordering, while applying this element's page size.
            // Do not mutate the main query: other archive elements may still depend on it.
            $args = $wp_query->query_vars;
            $args['posts_per_page'] = $per_page;
            $args['posts_per_archive_page'] = $per_page;
            $args['paged'] = $paged;
            $args['nopaging'] = false;
            $args['no_found_rows'] = false;
            unset($args['offset']);
            // A scoped main query already contains the PH predicates.
            unset($args['phbd_query'], $args['phbd_query_id'], $args['phbd_prepared']);
            return new WP_Query($args);
        }
        $key = self::query_cache_key($id, $mode, $per_page, $paged);
        if (isset(self::$queries[$key])) {
            return self::$queries[$key];
        }
        // Allows a count above a custom loop. Reuse the same explicit mode/per-page/query ID there.
        $args = array(
            'post_type' => 'property', 'post_status' => 'publish',
            'phbd_query' => $mode, 'phbd_query_id' => $id,
            'posts_per_page' => $per_page,
            'paged' => $paged,
        );
        // Changing department on a property taxonomy archive still respects that taxonomy.
        if ($archive && is_tax(get_object_taxonomies('property')) && isset($wp_query->tax_query)) {
            $args['tax_query'] = $wp_query->tax_query->queries;
        }
        return new WP_Query($args);
    }

    private static function query_cache_key($id, $mode, $per_page, $paged) {
        return implode('|', array(sanitize_key($id), $mode, (int) $per_page, max(1, (int) $paged)));
    }

    public static function results_page() {
        // A separate page parameter avoids WordPress returning a 404 when the widget
        // has more pages than the main archive's differently sized query.
        if (isset($_GET['phbd_page']) && is_scalar($_GET['phbd_page'])) {
            return max(1, (int) $_GET['phbd_page']);
        }
        return max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
    }
}

add_action('plugins_loaded', array('PH_Breakdance', 'boot'), 30);
