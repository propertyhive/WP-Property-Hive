<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

class PH_Elementor {

	private static $query_results = array();

	public function __construct()
	{
		add_action( 'plugins_loaded', array( $this, 'setup_propertyhive_elementor_functionality' ) );
		add_action( 'elementor/query/onmarketpropertyquery', array( $this, 'elementor_query_on_market_only' ) );
		add_action( 'elementor/query/onmarketsalespropertyquery', array( $this, 'elementor_query_on_market_sales_only' ) );
		add_action( 'elementor/query/onmarketlettingspropertyquery', array( $this, 'elementor_query_on_market_lettings_only' ) );
		add_action( 'elementor/query/onmarketcommercialpropertyquery', array( $this, 'elementor_query_on_market_commercial_only' ) );
		add_action( 'elementor/query/featuredpropertyquery', array( $this, 'elementor_query_featured_only' ) );
		add_filter( 'elementor/query/query_args', array( $this, 'elementor_query_args' ), 10, 2 );

		add_action( 'elementor/query/query_results', array( $this, 'capture_elementor_query_results' ), 10, 2 );
		add_filter( 'elementor/frontend/the_content', array( $this, 'replace_result_count_placeholder' ), 20 );

		add_action( 'propertyhive_elementor_widget_property_image_controls', array( $this, 'elementor_widget_property_image_controls' ), 10 );
        add_action( 'propertyhive_elementor_widget_property_image_render_after', array( $this, 'elementor_widget_property_image_render_after' ), 10, 2 );
	}

	/**
	 * Store completed Elementor queries by their Query ID.
	 *
	 * @param WP_Query               $query  Completed Elementor query.
	 * @param \Elementor\Widget_Base $widget Elementor widget.
	 */
	public function capture_elementor_query_results( $query, $widget ) {
	    if ( ! $query instanceof \WP_Query ) {
	        return;
	    }

	    $settings = $widget->get_data( 'settings' );

	    if (
	        ! isset( $settings['post_query_query_id'] ) ||
	        ! is_string( $settings['post_query_query_id'] )
	    ) {
	        return;
	    }

	    $query_id = sanitize_key( $settings['post_query_query_id'] );

	    if ( '' === $query_id ) {
	        return;
	    }

	    self::$query_results[ $query_id ] = $query;
	}

	/**
	 * Get the most recently completed Property Hive Elementor query.
	 *
	 * @return WP_Query|null
	 */
	public static function get_query_results() {
	    if ( empty( self::$query_results ) ) {
	        return null;
	    }

	    $query = end( self::$query_results );

	    return $query instanceof \WP_Query ? $query : null;
	}

	/**
	 * Replace the result-count placeholder after Elementor has rendered
	 * the complete document.
	 *
	 * @param string $content Rendered Elementor document content.
	 * @return string
	 */
	public function replace_result_count_placeholder( $content ) {
	    $placeholder = '<!-- propertyhive-elementor-result-count -->';

	    if ( false === strpos( $content, $placeholder ) ) {
	        return $content;
	    }

	    $query = self::get_query_results();

	    if ( ! $query instanceof \WP_Query ) {
	        return str_replace( $placeholder, '', $content );
	    }

	    $paged = max( 1, (int) $query->get( 'paged' ) );
	    $per_page = (int) $query->get( 'posts_per_page' );
	    $total = (int) $query->found_posts;

	    ob_start();

	    propertyhive_result_count(
	        $paged,
	        $per_page,
	        $total
	    );

	    $result_count = ob_get_clean();

	    return str_replace(
	        $placeholder,
	        $result_count,
	        $content
	    );
	}

	public function elementor_query_args( $query_vars, $widget )
	{
		// Check to see if this is the right Widget.
		$settings = $widget->get_data( 'settings' );

		if ( isset($settings['post_query_query_id']) && $settings['post_query_query_id'] == 'onmarketpropertyquery' )
		{
			$ordering = PH()->query->get_search_results_ordering_args();

			$query_vars['orderby'] = $ordering['orderby'] . ' post_title';
			$query_vars['order'] = $ordering['order'];
			if ( isset( $ordering['meta_key'] ) )
			{
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Elementor integration copies the ordering meta_key produced by PH_Query, whose supported order cases map to fixed Property Hive keys. The surrounding hook applies only to named Property Hive query IDs; Elementor supplies its own paginated widget query.
				$query_vars['meta_key'] = $ordering['meta_key'];
			}
		}

		return $query_vars;
	}

	public function setup_propertyhive_elementor_functionality()
	{
		add_filter( 'elementor_pro/utils/get_public_post_types', array( $this, 'register_public_post_type' ) );

		add_action( 'elementor/elements/categories_registered', array( $this, 'add_elementor_widget_category' ) );

		add_filter( 'elementor/image_size/get_attachment_image_html', array( $this, 'portfolio_use_property_image_url'), 10, 4 );

		add_action( 'elementor/preview/enqueue_scripts', array( 'PH_Frontend_Scripts', 'load_scripts' ) );
		add_action( 'elementor/preview/enqueue_scripts', array( $this, 'load_elementor_scripts' ) );

		if ( did_action( 'elementor/loaded' ) ) 
		{
		    // Widgets
		    add_action( 'init', array( $this, 'register_widgets' ) );
		}
	}

	public function elementor_query_on_market_only( $query )
	{
		PH()->query->property_query( $query );

		// Set the custom post type 
		$query->set( 'post_type', [ 'property' ] );

		// ensure a department is set as not set by default from property_query
		$meta_query = $query->get('meta_query');

		$new_meta_query = $meta_query;
		$department_found = false;
		foreach ( $meta_query as $key => $value )
		{
			if ( isset($value['key']) && $value['key'] == '_department' )
			{
				$department_found = true;
				break;
			}
		}

		if ( !$department_found )
		{
			$new_meta_query[] = array(
				'key' => '_department',
				'value' => get_option( 'propertyhive_primary_department', 'residential-sales' )
			);
		}

		$query->set( 'meta_query', $new_meta_query );
	}

	public function elementor_query_on_market_sales_only( $query )
	{
        $this->query_department( $query, 'residential-sales' );

		// Set the custom post type 
		$query->set( 'post_type', [ 'property' ] );

		// ensure a department is set as not set by default from property_query
		$new_meta_query = $this->remove_department_from_query( $query );

		$new_meta_query[] = array(
			'key' => '_department',
			'value' => 'residential-sales'
		);

		$query->set( 'meta_query', $new_meta_query );
	}

	public function elementor_query_on_market_lettings_only( $query )
	{
        $this->query_department( $query, 'residential-lettings' );

		// Set the custom post type 
		$query->set( 'post_type', [ 'property' ] );

		// ensure a department is set as not set by default from property_query
		$new_meta_query = $this->remove_department_from_query( $query );

		$new_meta_query[] = array(
			'key' => '_department',
			'value' => 'residential-lettings'
		);

		$query->set( 'meta_query', $new_meta_query );
	}

	public function elementor_query_on_market_commercial_only( $query )
	{
        $this->query_department( $query, 'commercial' );

		// Set the custom post type 
		$query->set( 'post_type', [ 'property' ] );

		// ensure a department is set as not set by default from property_query
		$new_meta_query = $this->remove_department_from_query( $query );

		$new_meta_query[] = array(
			'key' => '_department',
			'value' => 'commercial'
		);

		$query->set( 'meta_query', $new_meta_query );
	}

	public function elementor_query_featured_only( $query )
	{
		$original_orderby = $query->get( 'orderby' );
		$original_order = $query->get( 'order' );

		PH()->query->property_query( $query );

		// Set the custom post type 
		$query->set( 'post_type', [ 'property' ] );

		$meta_query = $this->remove_department_from_query( $query );

		$new_meta_query = $meta_query;
		
		$new_meta_query[] = array(
			'key' => '_featured',
			'value' => 'yes'
		);

		$query->set( 'meta_query', $new_meta_query );

		$query->set( 'orderby', $original_orderby );
		$query->set( 'order', $original_order );
	}

    /** Temporarily scope the public query while preserving the exact surrounding request. */
    private function query_department( $query, $department ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Snapshot only: this raw value is restored unchanged, never used in the scoped query. PH_Query separately validates request inputs.
        $original_request = array_key_exists( 'department', $_REQUEST ) ? array( $_REQUEST['department'] ) : array();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Snapshot only: preserve GET independently from REQUEST, including absence and the original slashing contract.
        $original_get = array_key_exists( 'department', $_GET ) ? array( $_GET['department'] ) : array();
        $_GET['department'] = $department;
        $_REQUEST['department'] = $department;
        try {
            PH()->query->property_query( $query );
        } finally {
            if ( $original_request ) {
                $_REQUEST['department'] = $original_request[0];
            } else {
                unset( $_REQUEST['department'] );
            }
            if ( $original_get ) {
                $_GET['department'] = $original_get[0];
            } else {
                unset( $_GET['department'] );
            }
        }
    }

	private function remove_department_from_query( $query )
	{
		$new_meta_query = array();

		$meta_query = $query->get('meta_query');

		foreach ( $meta_query as $key => $value )
		{
			if ( isset($value['key']) && $value['key'] == '_department' )
			{
				// remove department
			}
			else
			{
				$new_meta_query[$key] = $value;
			}
		}

		return $new_meta_query;
	}

	public function load_elementor_scripts()
	{
		$suffix               = '';
		$assets_path          = str_replace( array( 'http:', 'https:' ), '', PH()->plugin_url() ) . '/assets/';

		wp_enqueue_script( 'propertyhive_fancybox' );
		wp_enqueue_style( 'propertyhive_fancybox_css' );

	    wp_enqueue_script( 'flexslider', $assets_path . 'js/flexslider/jquery.flexslider' . $suffix . '.js', array( 'jquery' ), '2.2.2', true );
        wp_enqueue_script( 'flexslider-init', $assets_path . 'js/flexslider/jquery.flexslider.init' . $suffix . '.js', array( 'jquery','flexslider' ), PH_VERSION, true );
        wp_enqueue_style( 'flexslider_css', $assets_path . 'css/flexslider.css', array(), PH_VERSION );

        $api_key = get_option('propertyhive_google_maps_api_key');
	    wp_register_script('googlemaps', '//maps.googleapis.com/maps/api/js?' . ( ( $api_key != '' && $api_key !== FALSE ) ? 'key=' . $api_key : '' ), false, '3', true );
	    wp_enqueue_script('googlemaps');

		wp_enqueue_script( 'propertyhive_elementor', $assets_path . 'js/elementor/elementor.js', array( 'jquery','flexslider', 'googlemaps' ), PH_VERSION, true );
	}

	public function add_elementor_widget_category( $elements_manager )
	{
		$elements_manager->add_category(
			'property-hive',
			[
				'title' => __( 'Property Hive', 'propertyhive' ),
				'icon' => 'fa fa-home',
			]
		);
	}

	public function register_widgets()
	{
		$widgets = array(
			'Property Search Form',
			'Property Tabbed Details',
			'Property Images',
			'Property Image',
			'Property Gallery',
			'Property Address Name Number',
			'Property Address Street',
			'Property Address Line 2',
			'Property Address Town City',
			'Property Address County',
			'Property Address Postcode',
			'Property Address Full',
		);

		if ( taxonomy_exists('location') )
        {
            $args = array(
                'taxonomy' => 'location',
                'hide_empty' => false,
                'parent' => 0,
                'number' => 1,
                'fields' => 'ids',
            );
            $terms = get_terms( $args );

            if ( !empty( $terms ) && !is_wp_error( $terms ) )
            {
                $widgets[] = 'Property Location';
            }
        }

        $widgets = array_merge( $widgets, array(
			'Property Price',
			'Property Price Qualifier',
			'Property Features',
			'Property Summary Description',
			'Property Full Description',
			'Property Actions',
			'Property Meta',
			'Property Availability',
			'Property Type',
			'Property Bedrooms',
			'Property Bathrooms',
			'Property Reception Rooms',
			'Property Reference Number',
			'Property Floor Area',
			'Property Tenure',
			'Property Council Tax Band',
			'Property Let Available Date',
			'Property Deposit',
			'Property Furnished',
			'Property Marketing Flag',
			'Property Map',
			'Property Map Link',
			'Property Street View',
			'Property Floorplans',
			'Property Floorplans Link',
			'Property EPCs',
			'Property EPCs Link',
			'Property Enquiry Form',
			'Property Enquiry Form Link',
			'Property Brochures Link',
			'Property Embedded Virtual Tours',
			'Property Virtual Tours Link',
			'Property Office Name',
			'Property Office Telephone Number',
			'Property Office Email Address',
			'Property Office Address',
			'Property Negotiator Name',
			'Property Negotiator Telephone Number',
			'Property Negotiator Email Address',
			'Property Negotiator Photo',
			'Property Not On Market Message',
			'Back To Search',
			'Property Search Result Count',
			'Property Search Order',
		) );

		$current_settings = get_option( 'propertyhive_template_assistant', array() );

        $custom_fields = ( (isset($current_settings['custom_fields'])) ? $current_settings['custom_fields'] : array() );

        foreach ( $custom_fields as $custom_field )
        {
            if ( substr($custom_field['meta_box'], 0, 9) == 'property_' || substr($custom_field['meta_box'], 0, 7) == 'office_' )
            {
                $widgets[] = 'Property Additional Field';
                break;
            }
        }

		$widgets = apply_filters( 'propertyhive_elementor_widgets', $widgets );

		foreach ( $widgets as $widget )
		{
			$widget_dir = 'elementor-widgets';
			$widget_dir = apply_filters( 'propertyhive_elementor_widget_directory', dirname(__FILE__) . "/" . $widget_dir, $widget );
			if ( file_exists( $widget_dir . "/" . sanitize_title($widget) . ".php" ) )
			{
				require_once( $widget_dir . "/" . sanitize_title($widget) . ".php" );
				$class_name = '\Elementor_' . str_replace(" ", "_", $widget) . '_Widget';
				\Elementor\Plugin::instance()->widgets_manager->register( new $class_name() );
			}
		}
	}

	public function register_public_post_type( $post_types ) {
		
		if ( isset($post_types['property']) )
		{
			return $post_types;
		}

		$post_types['property'] = __( 'Property', 'propertyhive' );

		return $post_types;
	}

	public function portfolio_use_property_image_url( $html, $settings, $image_size_key, $image_key )
	{
		global $post;

		if ( !isset($settings['posts_post_type']) || ( isset($settings['posts_post_type']) && $settings['posts_post_type'] != 'property' ) )
		{
			return $html;
		}

		// We're viewing a property

		if ( get_option('propertyhive_images_stored_as', '') != 'urls' )
		{
			return $html;
		}

		// Images are stored as URLs

		$images = get_post_meta( $post->ID, '_photo_urls', TRUE );

		if ( empty($images) )
		{
			return $html;
		}

		$image_src = $images[0]['url'];

		$image_class = ! empty( $settings['hover_animation'] ) ? 'elementor-animation-' . $settings['hover_animation'] : '';
		$image_class_html = ! empty( $image_class ) ? ' class="' . esc_attr( $image_class ) . '"' : '';

		$html = sprintf( '<img src="%s" title="" alt=""%s />', esc_url( $image_src ), $image_class_html );
		return $html;
	}

    public function elementor_widget_property_image_controls( $widget )
    {
        $widget->add_control(
            'show_flag',
            [
                'label' => __( 'Show Availability Flag', 'propertyhive' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __( 'Yes', 'propertyhive' ),
                'label_off' => __( 'No', 'propertyhive' ),
                'return_value' => 'yes',
                'default' => '',
            ]
        );

        $widget->add_control(
            'flag_note',
            [
                'label' => '',
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw' => /* translators: %s: Template Assistant flags settings URL. */ sprintf( __( 'The flag shown will take its colour and position settings from the <a href="%s" target="_blank">Template Assistant Flags</a> settings area', 'propertyhive' ), esc_url( admin_url( 'admin.php?page=ph-settings&tab=frontend&section=flags' ) ) ),
                'condition' => [
                    'show_flag' => 'yes',
                ],
            ]
        );
    }

    public function elementor_widget_property_image_render_after( $settings, $property )
    {
        global $property;

        if ( isset($settings['show_flag']) && $settings['show_flag'] == 'yes' )
        {
            $flag = propertyhive_get_flag();

            if ( $flag != '' )
            {
                $current_settings = get_option( 'propertyhive_template_assistant', array() );

                echo '<div class="flag flag-' . esc_attr( sanitize_title( $flag ) ) . '" style="' . esc_attr( 'position:absolute; text-transform:uppercase; font-size:13px; box-sizing:border-box; padding:7px 20px; ' . propertyhive_get_flag_custom_style( $current_settings ) ) . '">' . esc_html( $flag ) . '</div>';
            }
        }
    }
}

PropertyHive::register_instance( new PH_Elementor() );
