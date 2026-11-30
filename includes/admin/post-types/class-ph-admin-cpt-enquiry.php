<?php
/**
 * Admin functions for the enquiry post type
 *
 * @author      PropertyHive
 * @category    Admin
 * @package     PropertyHive/Admin/Post Types
 * @version     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

if ( ! class_exists( 'PH_Admin_CPT' ) ) {
    include( 'class-ph-admin-cpt.php' );
}

if ( ! class_exists( 'PH_Admin_CPT_Enquiry' ) ) :

/**
 * PH_Admin_CPT_Enquiry Class
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Legacy public global class PH_Admin_CPT_Enquiry; preserving the existing PH_* class name is required for plugin and extension compatibility.
class PH_Admin_CPT_Enquiry extends PH_Admin_CPT {

    /**
     * Constructor
     */
    public function __construct() {
        $this->type = 'enquiry';

        // Admin notices
        add_action( 'admin_notices', array( $this, 'enquiry_admin_notices') );

        // Post title fields
        add_filter( 'enter_title_here', array( $this, 'enter_title_here' ), 1, 2 );

        // Featured image text
        //add_filter( 'gettext', array( $this, 'featured_image_gettext' ) );
        //add_filter( 'media_view_strings', array( $this, 'media_view_strings' ), 10, 2 );

        // Visibility option
        //add_action( 'post_submitbox_misc_actions', array( $this, 'property_data_visibility' ) );

        // Before data updates
        add_action( 'pre_post_update', array( $this, 'pre_post_update' ) );
        add_filter( 'wp_insert_post_data', array( $this, 'wp_insert_post_data' ) );

        // Admin Columns
        add_filter( 'manage_edit-enquiry_columns', array( $this, 'edit_columns' ) );
        add_action( 'manage_enquiry_posts_custom_column', array( $this, 'custom_columns' ), 2 );
        add_filter( 'list_table_primary_column', array( $this, 'set_primary_column' ), 10, 2 );
        add_filter( 'post_row_actions', array( $this, 'remove_actions' ), 10, 2 );

        // Bulk / quick edit
        add_filter( 'bulk_actions-edit-enquiry', array( $this, 'remove_bulk_actions') );
        
        // Call PH_Admin_CPT constructor
        parent::__construct();
    }

    /**
     * Output admin notices relating to enquiry
     */
    public function enquiry_admin_notices()
    {
        $screen = get_current_screen();

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only enquiry screen context; no submitted mutation.
        $enquiry_id = isset( $_GET['post'] ) && is_string( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
        if ( $screen && $screen->id == 'enquiry' && $enquiry_id > 0 && get_post_type( $enquiry_id ) == 'enquiry' && current_user_can( 'edit_post', $enquiry_id ) )
        {
            $enquiry = new PH_Enquiry( $enquiry_id );

            // Get associated property_id(s), from either meta_key
            $property_ids = get_post_meta( $enquiry->id, '_property_id' );
            if ( empty($property_ids) )
            {
                $property_ids = get_post_meta( $enquiry->id, 'property_id' );
            }

            // If the enquiry has a property associated
            if ( !empty($property_ids) )
            {
                if ( !is_array($property_ids) )
                {
                    $property_ids = array( $property_ids );
                }

                $contact_ids = array();
                $contact_id = get_post_meta( $enquiry->id, '_contact_id', true );
                if ( !empty( $contact_id ) )
                {
                    $contact_ids[] = $contact_id;
                }
                else
                {
                    // The enquiry doesn't have a contact_id meta_key, so check for contacts with the same email address

                    // Get enquiry email address, from either meta_key
                    $email_address = get_post_meta( $enquiry->id, 'email_address', true );
                    if ( empty($email_address) )
                    {
                        $email_address = get_post_meta( $enquiry->id, 'email', true );
                    }

                    if ( !empty($email_address) )
                    {
                        // Get all contact with this email address
                        $args = array(
                            'post_type'   => 'contact',
                            'post_status' => 'any',
                            'nopaging'    => true,
                            'fields'      => 'ids',
                            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Enquiry association must find every matching email contact in existing metadata; retrieve IDs only.
                            'meta_query'  => array(
                                array(
                                    'key' => '_email_address',
                                    'value' => $email_address,
                                )
                            )
                        );
                        $contacts_query = new WP_Query( $args );
                        $contact_ids = $contacts_query->posts;
                        wp_reset_postdata();
                    }
                }

                if ( count($contact_ids) > 0 )
                {
                    // Get any viewings for the propert(y/ies) and contact(s) on this enquiry
                    $args = array(
                        'post_type'   => 'viewing',
                        'nopaging'    => true,
                        'fields'      => 'ids',
                        'post_status' => 'publish',
                        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The notice must link all existing viewings for the enquiry's contacts/properties using their stored relationships; IDs only.
                        'meta_query'  => array(
                            array(
                                'key'     => '_property_id',
                                'value'   => $property_ids,
                                'compare' => 'IN',
                            ),
                            array(
                                'key'     => '_applicant_contact_id',
                                'value'   => $contact_ids,
                                'compare' => 'IN',
                            ),
                        ),
                    );
                    $viewings_query = new WP_Query( $args );
                    $viewing_ids = $viewings_query->posts;
                    wp_reset_postdata();

                    $viewing_count = count( $viewing_ids );
                    if ( $viewing_count > 0 )
                    {
                        if ( 1 === $viewing_count ) 
                        {
                            $message = '<p>' . esc_html__( 'There is an existing viewing for this applicant at this property.', 'propertyhive' ) . '</p>';
                        }
                        else
                        {
                            $message = '<p>' . sprintf(
                                /* translators: %s: number of existing viewings */
                                esc_html__( 'There are %s existing viewings for this applicant at this property.', 'propertyhive' ),
                                esc_html( number_format_i18n( $viewing_count ) )
                            ) . '</p>';
                        }

                        foreach( $viewing_ids as $viewing_id )
                        {
                            $message .= '<p><a href="' . esc_url(get_edit_post_link( $viewing_id )) . '" class="button">' . esc_html(__( 'Edit viewing', 'propertyhive' )) . '</a></p>';
                        }
                        echo '<div class="notice notice-info">' . wp_kses_post( $message ) . '</div>';
                    }
                }
            }
        }
    }
    
    /**
     * Check if we're editing or adding an enquiry
     * @return boolean
     */
    private function is_editing_enquiry() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection; mutations have separate save guards.
        $post_type = isset( $_GET['post_type'] ) && is_string( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
        $post_id = isset( $_GET['post'] ) && is_string( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection for AJAX requests.
        $request_id = isset( $_REQUEST['post_id'] ) && is_string( $_REQUEST['post_id'] ) ? absint( $_REQUEST['post_id'] ) : 0;
        return 'enquiry' === $post_type || ( $post_id > 0 && 'enquiry' === get_post_type( $post_id ) ) || ( $request_id > 0 && 'enquiry' === get_post_type( $request_id ) );
    }

    /**
     * Change title boxes in admin.
     * @param  string $text
     * @param  object $post
     * @return string
     */
    public function enter_title_here( $text, $post ) {
        if ( is_admin() && $post->post_type == 'enquiry' ) {
            return __( 'Enter Enquiry Subject', 'propertyhive' );
        }

        return $text;
    }
    
    /**
     * Some functions, like the term recount, require the visibility to be set prior. Lets save that here.
     *
     * @param int $post_id
     */
    public function pre_post_update( $post_id ) {

    }

    /**
     * Forces certain product data based on the product's type, e.g. grouped products cannot have a parent.
     *
     * @param array $data
     * @return array
     */
    public function wp_insert_post_data( $data ) {
        

        return $data;
    }

    /**
     * Change the columns shown in admin.
     */
    public function edit_columns( $existing_columns ) {

        if ( empty( $existing_columns ) && ! is_array( $existing_columns ) ) {
            $existing_columns = array();
        }

        unset( $existing_columns['title'], $existing_columns['comments'] );

        $columns = array();
        $columns['cb'] = '<input type="checkbox" />';
        
        $columns['subject'] = __( 'Subject', 'propertyhive' );
        
        $columns['status'] = __( 'Status', 'propertyhive' );

        $columns['source'] = __( 'Source', 'propertyhive' );

        $columns['properties'] = __( 'Properties', 'propertyhive' );
        
        $columns['negotiator'] = __( 'Negotiator', 'propertyhive' );
        
        $columns['office'] = __( 'Office', 'propertyhive' );

        return array_merge( $columns, $existing_columns );
    }

    /**
     * Define our custom columns shown in admin.
     * @param  string $column
     */
    public function custom_columns( $column ) {
        global $post, $propertyhive, $the_enquiry;

        if ( empty( $the_enquiry ) || $the_enquiry->ID != $post->ID )
        {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Retain the legacy global name for compatibility with external admin column callbacks.
            $the_enquiry = new PH_Enquiry( $post->ID );
        }

        switch ( $column ) {
            case 'subject' :
                $edit_link        = get_edit_post_link( $post->ID );
                $title = _draft_or_post_title();
                
                echo '<strong><a class="row-title" href="' . esc_url( $edit_link ) .'">' . esc_html($title) . '</a></strong>';
                
                break;
            case 'status' :
                echo esc_html( $the_enquiry->status );
                break;
            case 'source' :

                $sources = array(
                    'office' => __( 'Office', 'propertyhive' ),
                    'website' => __( 'Website', 'propertyhive' )
                );

                $sources = apply_filters( 'propertyhive_enquiry_sources', $sources );

                echo esc_html( ( isset($sources[$the_enquiry->source]) ) ? $sources[$the_enquiry->source] : $the_enquiry->source );

                $utm_keys = array(
                    'utm_source',
                    'utm_medium',
                    'utm_term',
                    'utm_content',
                    'utm_campaign',
                    'gclid',
                    'fbclid'
                );

                foreach ( $utm_keys as $utm_key )
                {
                    $value = $the_enquiry->{$utm_key};
                    if ( !empty($value) )
                    {
                        echo '<br><em>' . esc_html($utm_key) . ': ' . esc_html($value) . '</em>';
                    }
                }

                break;
            case 'properties' :
                $property_ids = $the_enquiry->get_properties();

                if ( count($property_ids) > 0 )
                {
                    $properties_text_array = array();
                    foreach($property_ids as $property_id)
                    {
                        $properties_text_array[] = $the_enquiry->get_list_property_display_text( $property_id );
                    }
                    echo wp_kses_post( implode( '<br>', array_filter( $properties_text_array ) ) );
                }
                else
                {
                    echo '-';
                }
                break;
            case 'negotiator' :
                if ($the_enquiry->_negotiator_id == '' || $the_enquiry->_negotiator_id == 0)
                {
                    echo wp_kses_post('<em>-- ' . esc_html(__( 'Unassigned', 'propertyhive' )) . ' --</em>');
                }
                else
                {
                    $userdata = get_userdata( $the_enquiry->_negotiator_id );
                    if ( $userdata !== FALSE )
                    {
                        echo esc_html($userdata->display_name);
                    }
                    else
                    {
                        echo '<em>Unknown user</em>';
                    }
                }
                break;
            case 'office' :
                $office_id = $the_enquiry->_office_id;
                if ( !empty($office_id) )
                {
                    echo esc_html(get_the_title( $office_id ));
                }
                else
                {
                    echo '-';
                }
                break;
            default :
                break;
        }
    }

    public function set_primary_column( $default, $screen ) {
        
        if ( 'edit-enquiry' === $screen ) 
        {
            $default = 'subject';
        }

        return $default;
    }

    public function remove_actions($actions, $post) {

        if ( $post->post_type !== 'enquiry' )
        {
            return $actions;
        }

        // Remove 'Quick Edit' link
        if ( isset($actions['inline hide-if-no-js']) ) 
        {
            unset($actions['inline hide-if-no-js']);
        }

        if ( isset($actions['trash']) ) 
        {
            unset($actions['trash']);
        }

        return $actions;
    }

    /**
     * Remove bulk edit option
     * @param  array $actions
     */
    public function remove_bulk_actions( $actions ) {
        unset( $actions['edit'] );
        return $actions;
    }
    
}

endif;

return PropertyHive::register_instance( new PH_Admin_CPT_Enquiry() );
