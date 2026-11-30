<?php
/**
 * PropertyHive Features Settings
 *
 * @author 		PropertyHive
 * @category 	Admin
 * @package 	PropertyHive/Admin
 * @version     1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'PH_Settings_Features' ) ) :

/**
 * PH_Settings_Features
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Legacy public global class PH_Settings_Features; preserving the existing PH_* class name is required for plugin and extension compatibility.
class PH_Settings_Features extends PH_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'features';
		$this->label = __( 'Features', 'propertyhive' );

		add_filter( 'propertyhive_settings_tabs_array', array( $this, 'add_settings_page' ), 20 );
		add_action( 'propertyhive_settings_' . $this->id, array( $this, 'output' ) );
        add_action( 'propertyhive_admin_field_pro_features', array( $this, 'pro_features_setting' ) );
	}

    public function get_settings() {

        $settings = array(

            array( 'title' => __( 'Active Features', 'propertyhive' ), 'type' => 'title', 'desc' => '', 'id' => 'pro_active_features_settings' )

        );

        $settings[] = array(
            'type' => 'pro_features',
        );

        $settings[] = array( 'type' => 'sectionend', 'id' => 'pro_active_features_settings');

        return $settings;
    }

    public function pro_features_setting()
    {
        $features = get_ph_pro_features();
        $features = is_array( $features ) ? $features : array();

        echo '<div class="pro-feature-settings">';

        // filters
        $categories = array(
            '' => 'All',
            'import' => 'Property Import',
            'export' => 'Portal Feeds',
            'website' => 'Website Tools',
            'crm' => 'CRM Tools',
            'data-bridges' => 'Data Bridges',
            'free' => 'Free',
        );

        // Read-only category selection: no settings are changed by this query parameter.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Publicly linkable display filter only; no state mutation.
        $requested_category = isset( $_GET['profilter'] ) && is_string( $_GET['profilter'] ) ? sanitize_text_field( wp_unslash( $_GET['profilter'] ) ) : '';
        $selected_category = array_key_exists( $requested_category, $categories ) ? $requested_category : '';

        echo '<div class="pro-filters">';
            echo '<ul>';
            $i = 0;
            foreach ( $categories as $key => $value )
            {
                echo '<li ' . ( $selected_category == $key ? ' class="active"' : '' ) . '><a href="" data-filter="' . esc_attr($key) . '">' . esc_html($value) . '</a></li>';
                ++$i;
            }
        echo '</ul>';
        echo '</div>';

        // Check if AI Property Search is in list. If not, it can't have been launched yet and to show promo instead
        /*$ai_property_search_found = false;
        foreach ( $features as $feature )
        {
            $slug = explode("/", $feature['wordpress_plugin_file']);
            $slug = $slug[0];

            if ( strpos($slug, 'propertyhive-ai-property-search') !== false )
            {
                $ai_property_search_found = true;
                break;
            }
        }*/

        // list of features
        echo '<div class="pro-features">';
        echo '<ul>';
        $i = 0;
        foreach ( $features as $feature )
        {
            /*if ( $i == 0 && $ai_property_search_found === false )
            {
                // Show ad
                $feature_status = false;

                if ( is_dir( WP_PLUGIN_DIR . '/' . $slug ) )
                {
                    $feature_status = 'installed';
                }
                if ( is_plugin_active( $feature['wordpress_plugin_file'] ) ) 
                {
                    $feature_status = 'active';
                }

                echo '<li style="visibility:hidden" class="website">
                    <div class="inner" style="background:#0c2442; color:#FFF">
                        <h3><img src="' . esc_url(PH()->plugin_url() . '/assets/images/admin/settings/ai-property-search.png') . '" style="height:28px;" alt="AI Property Search - Coming Soon"></h3>';

                    $links = array();
                    
                    $links[] = '<span style="color:#999;" class="help_tip" data-tip="' . esc_attr( __('Integrate with ai-property-search.com and add natural language search to your website.', 'propertyhive') ) . '"><span class="dashicons dashicons-info-outline"></span></span>';

                    $links[] = '<a href="https://ai-property-search.com/?src=plugin-feature-settings" target="_blank" style="text-decoration:none; color:#FFF;">' . esc_html(__( 'Coming Soon', 'propertyhive' )) . '</a>';

                    $links[] = '<a href="https://ai-property-search.com/?src=plugin-feature-settings" target="_blank" style="text-decoration:none; color:#FFF;">' . esc_html(__( 'More Info', 'propertyhive' )) . '</a>';
                    

                    echo '<div style="float:right; padding-top:6px;">';
                    echo wp_kses_post( implode( "&nbsp;&nbsp;|&nbsp;&nbsp;", $links ) );
                    echo '</div>';

                    echo '<label class="switch">
                      <input type="checkbox" name="" disabled value="">
                      <span class="slider round" style="pointer-events:none; opacity:0.5"></span>
                    </label>';

                    echo '</div>';
                echo '</li>';

                ++$i;
            }*/

            $slug = explode("/", $feature['wordpress_plugin_file']);
            $slug = $slug[0];

            if ( $slug == 'propertyhive-template-assistant' )
            {
                echo '<li style="visibility:hidden" class="';
                if ( isset($feature['categories']) && is_array($feature['categories']) && !empty($feature['categories']) )
                {
                    echo esc_attr(implode(" ", $feature['categories']));
                }

                $pro = false;
                $can_use = true;

                echo '">
                    <div class="inner"' . ( !$can_use ? ' style="border:1px solid #900"' : '' ) . '>
                        <h3>' . ( ( isset($feature['dashicon']) && !empty($feature['dashicon']) ) ? '<span class="dashicons ' . esc_attr($feature['dashicon']) . '"></span> ' : '' ) . esc_html($feature['name']) . '</h3> 
                        <span class="free"><span>FREE</span></span>
                    ';

                    $links = array();
                    $links[] = 'This feature has moved. <a href="https://wp-property-hive.com/template-assistant-is-now-part-of-property-hive-core-plugin?src=plugin-feature-settings" target="_blank" style="text-decoration:none">' . esc_html(__( 'Read More', 'propertyhive' )) . '</a>';
                    
                    echo '<div style="float:right; padding-top:6px;">';
                    echo wp_kses_post( implode( "&nbsp;&nbsp;|&nbsp;&nbsp;", $links ) );
                    echo '</div>';

                    echo '<label class="switch">
                      <input type="checkbox" name="" disabled value="">
                      <span class="slider round" style="pointer-events:none; opacity:0.5"></span>
                    </label>';

                    echo '<div class="loading"><img src="' . esc_url(PH()->plugin_url() . '/assets/images/admin/loading.gif') . '" alt=""></div>';

                    echo '</div>';
                echo '</li>';

                continue;
            }

            $feature_status = false;

            if ( is_dir( WP_PLUGIN_DIR . '/' . $slug ) )
            {
                $feature_status = 'installed';
            }
            if ( is_plugin_active( $feature['wordpress_plugin_file'] ) ) 
            {
                $feature_status = 'active';
            }

            echo '<li style="visibility:hidden" class="';
            if ( isset($feature['categories']) && is_array($feature['categories']) && !empty($feature['categories']) )
            {
                echo esc_attr(implode(" ", $feature['categories']));
            }

            $pro = false;
            $plans = (isset($feature['plans']) && is_array($feature['plans'])) ? $feature['plans'] : array();
            if ( !in_array('free', $plans) )
            {
                $pro = true;
            }

            $entitlement = PH()->license->get_add_on_entitlement( $slug );
            $can_use = 'active' !== $feature_status || false !== apply_filters( 'propertyhive_add_on_can_be_used', true, $slug );

            echo '">
                <div class="inner"' . ( !$can_use ? ' style="border:1px solid #900"' : '' ) . '>
                    <h3>' . ( ( isset($feature['dashicon']) && !empty($feature['dashicon']) ) ? '<span class="dashicons ' . esc_attr($feature['dashicon']) . '"></span> ' : '' ) . esc_html($feature['name']) . '</h3>' . 
                    ( $pro ? '<span class="pro"><span><a href="https://wp-property-hive.com/pricing/?src=plugin-feature-settings" target="_blank">PRO</a></span></span>' : '' ) . 
                    ( !$pro ? '<span class="free"><span>FREE</span></span>' : '' ) . '
                ';

                $links = array();
                if ( isset($feature['description']) && !empty($feature['description']) )
                {
                    $links[] = '<span style="color:#999;" class="help_tip" data-tip="' . esc_attr($feature['description']) . '"><span class="dashicons dashicons-info-outline"></span></span>';
                }
                if ( isset($feature['url']) && !empty($feature['url']) )
                {
                    $links[] = '<a href="' . esc_url($feature['url']) . '" target="_blank" style="text-decoration:none">' . esc_html(__( 'Details', 'propertyhive' )) . '</a>';
                }
                if ( isset($feature['docs_url']) && !empty($feature['docs_url']) )
                {
                    $links[] = '<a href="' . esc_url($feature['docs_url']) . '" target="_blank" style="text-decoration:none">' . esc_html(__( 'Docs', 'propertyhive' )) . '</a>';
                }
                if ( $feature_status == 'active' )
                {
                    $transient = get_site_transient( 'update_plugins' );
                    if ( isset($transient->response) && is_array($transient->response) && isset($transient->response[$feature['wordpress_plugin_file']]) && isset($transient->response[$feature['wordpress_plugin_file']]->new_version) )
                    {
                        $plugin_data = get_plugin_data( WP_PLUGIN_DIR . '/' . $feature['wordpress_plugin_file'] );

                        if ( version_compare($plugin_data['Version'], $transient->response[$feature['wordpress_plugin_file']]->new_version, '<') )
                        {
                            $links[] = '<a href="' . esc_url(admin_url('plugins.php?plugin_status=upgrade')) . '" style="text-decoration:none"><span class="dashicons dashicons-update"></span> ' . esc_html(__( 'Update', 'propertyhive' )) . '</a>';
                        }
                    }
                }

                echo '<div style="float:right; padding-top:6px;">';
                echo wp_kses_post( implode( "&nbsp;&nbsp;|&nbsp;&nbsp;", $links ) );
                echo '</div>';

                echo '<label class="switch">
                  <input type="checkbox" name="active_plugins[]" value="' . esc_attr($slug) . '"' . ( $feature_status == 'active' ? ' checked' : '' ) . '>
                  <span class="slider round"></span>
                </label>';

                echo '<div class="loading"><img src="' . esc_url(PH()->plugin_url() . '/assets/images/admin/loading.gif') . '" alt=""></div>';

                if ( ! $can_use ) {
                    $access_message = $entitlement['can_use']
                        ? __( 'Restricted by another site integration.', 'propertyhive' ) : $entitlement['message'];
                    echo '<div class="propertyhive-feature-access" style="color:#900;margin-top:10px;">' . esc_html( $access_message ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=ph-settings&tab=licensekey' ) ) . '">' . esc_html__( 'License settings', 'propertyhive' ) . '</a></div>';
                }

                echo '</div>';
            echo '</li>';

            ++$i;
        }
        echo '</ul><div style="clear:both"></div></div>';

        echo '</div>';
    }

	/**
     * Output the settings
     */
    public function output() {
    	global $current_section, $hide_save_button;

        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Shared admin settings-view state; this global is intentionally used to control the common settings template and is not an arbitrary application global.
        $hide_save_button = true;
        $settings = $this->get_settings(); 

        PH_Admin_Settings::output_fields( $settings );
    }

}

endif;

return PropertyHive::register_instance( new PH_Settings_Features() );
