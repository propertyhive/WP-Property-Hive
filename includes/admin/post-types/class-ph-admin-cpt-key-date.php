<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

if ( ! class_exists( 'PH_Admin_CPT' ) ) {
	include( 'class-ph-admin-cpt.php' );
}

if ( ! class_exists( 'PH_Admin_CPT_Key_Date' ) )
{
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound -- Legacy public global class PH_Admin_CPT_Key_Date; preserving the existing PH_* class name is required for plugin and extension compatibility.
	class PH_Admin_CPT_Key_Date extends PH_Admin_CPT {

		public function __construct() {
			$this->type = 'key_date';

			add_filter( 'manage_edit-key_date_columns', array( $this, 'edit_columns' ) );
			add_action( 'manage_key_date_posts_custom_column', array( $this, 'custom_columns' ) );
			add_filter( 'list_table_primary_column', array( $this, 'set_primary_column' ), 10, 2 );
			add_filter( 'post_row_actions', array( $this, 'remove_actions' ), 10, 2 );
			add_filter( 'manage_edit-key_date_sortable_columns', array( $this, 'sortable_columns' ) );
			add_filter( 'request', array( $this, 'custom_sorts' ) );
			add_action( 'quick_edit_custom_box', array( $this, 'key_date_custom_quick_edit_box' ), 10, 3 );
			add_action( 'save_post', array( $this, 'save_key_date' ) );

			add_filter( 'bulk_actions-edit-key_date', array( $this, 'remove_bulk_actions') );

			parent::__construct();
		}

		function key_date_custom_quick_edit_box( $column_name, $post_type, $taxonomy ) {
			global $post;

			if ($post_type == 'key_date' && $column_name == 'description')
			{
                wp_nonce_field( 'propertyhive-save-key-date', 'propertyhive_key_date_nonce' );
				?>
						<fieldset class="inline-edit-col-left inline-edit-ph inline-edit-key_date">
							<legend class="inline-edit-legend">Quick Edit</legend>
							<div class="inline-edit-col">
								<label>
									<span class="title">Description</span>
									<span class="input-text-wrap">
										<input type="text" name="_key_date_description" class="short" style="width:200px;" value="">
									</span>
								</label>
								<label>
									<span class="title">Property</span>
									<span class="key_date-property"></span>
								</label>
								<label>
									<span class="title">Status</span>
									<span class="input-text-wrap">
										<?php
											$selected_value = get_post_meta( $post->ID, '_key_date_status', true );

											$output = '<select name="_key_date_status">';

											foreach ( array( 'pending', 'booked', 'complete', 'on_hold', 'cancelled' ) as $status )
											{
													$output .= '<option value="' . esc_attr($status) . '"';
													$output .= selected($status, $selected_value, false );
													$output .= '>' . esc_html(ucwords(str_replace("_", " ", $status))) . '</option>';
											}

											$output .= '</select>';

											// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Select markup is assembled above with fixed status values, escaped labels/values and core selected().
                                            echo $output;
										?>
									</span>
								</label>
								<label id="book_next_key_date_label" style="display: none;">
									Book next key date?&nbsp;&nbsp;<input type="checkbox" id="book_next_key_date_checkbox" name="book_next_key_date" >
								</label>
								<label id="next_date_due_label" style="display: none;">
									<span class="title">Next Date</span>
									<span class="input-text-wrap">
										<input type="text" id="next_date_due" name="next_date_due" class="short" placeholder="yyyy-mm-dd" style="width:120px;" value="">
									</span>
								</label>
							</div>
						</fieldset>
					<?php
			}
		}

		/**
		 * Change the columns shown in admin.
		 */
		public function edit_columns( $existing_columns ) {

			if ( empty( $existing_columns ) && ! is_array( $existing_columns ) )
			{
				$existing_columns = array();
			}

			unset( $existing_columns['title'], $existing_columns['comments'], $existing_columns['date'] );

			$columns                = array();
			$columns['cb']          = '<input type="checkbox" />';
			$columns['description'] = __( 'Description', 'propertyhive' );
			$columns['notes']       = __( 'Notes', 'propertyhive' );
			$columns['property']    = __( 'Property', 'propertyhive' );
			$columns['tenants']     = __( 'Tenants', 'propertyhive' );
			$columns['date_due']    = __( 'Date Due', 'propertyhive' );
			$columns['status']      = __( 'Status', 'propertyhive' );

			return array_merge( $columns, $existing_columns );
		}

		/**
		 * Define our custom columns shown in admin.
		 *
		 * @param string $column
		 */
		public function custom_columns( $column ) {
			global $post;

			$key_date = new PH_Key_Date( $post );
			$property = $key_date->property();
			$tenancy  = $key_date->tenancy();

			switch ( $column ) {

				case 'description' :

					$post_type_object = get_post_type_object( $post->post_type );

					echo '<div class="cell-main-content">';
					$opening_link_tag = false;
					if ( !empty($key_date->tenancy_id) ) 
					{
						echo '<a href="' . esc_url(get_edit_post_link((int)$key_date->tenancy_id)) . '#propertyhive-tenancy-management%7Cpropertyhive-management-dates">'; 
						$opening_link_tag = true; 
					}
					else
					{ 
						if ( !empty($key_date->property_id) ) 
						{
							echo '<a href="' . esc_url(get_edit_post_link((int)$key_date->property_id)) . '#propertyhive-property-tenancies%7Cpropertyhive-management-dates">'; 
							$opening_link_tag = true; 
						}
					}
					echo esc_html( $key_date->description() ) . ( $opening_link_tag ? '</a>' : '' ) . '</div>';
					echo '<div class="row-actions">';
					break;

				case 'notes' :
					echo '<div class="cell-main-content">' . ( !empty($key_date->notes()) ? nl2br( esc_html( $key_date->notes() ) ) : '-' ) . '</div>';
					break;

				case 'property' :
					echo '<div class="cell-main-content">' . esc_html($property->get_formatted_full_address()) . '</div>';
					break;

				case 'tenants' :
					if ( $tenancy->id )
					{
						echo wp_kses_post( $tenancy->get_tenants(false, true) );
					}
					else
					{
						echo '-';
					}
					break;

				case 'date_due' :
					echo '<div class="cell-main-content">' . esc_html($key_date->date_due()->format( 'jS F Y' )) . '</div>';
					break;

				case 'status' :
					echo '<div class="cell-main-content">' . esc_html(ucwords( $key_date->status() )) . '</div>';
					break;

				default :
					break;
			}
		}

		public function set_primary_column( $default, $screen ) {
        
	        if ( 'edit-key_date' === $screen ) 
	        {
	            $default = 'description';
	        }

	        return $default;
	    }

	    public function remove_actions($actions, $post) {

	        if ( $post->post_type !== 'key_date' )
	        {
	            return $actions;
	        }

	        if ( isset($actions['edit']) ) 
	        {
	            unset($actions['edit']);
	        }

	        return $actions;
	    }

		public function sortable_columns( $columns ) {
			$custom = array(
				'date_due' => 'date_due',
			);

			return wp_parse_args( $custom, $columns );
		}

		function custom_sorts( $vars ) {

			if ( ! isset( $vars['orderby'] ) )
			{
				return $vars;
			}

			switch ( $vars['orderby'] )
			{
				case 'date_due':
					$vars['orderby']  = 'meta_value';
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- All these meta_key values are literal, supported CPT date/status/price keys used by paginated WordPress admin list ordering. Core admin post queries provide pagination; no arbitrary request key is copied into these lines.
					$vars['meta_key'] = '_date_due';
					break;
			}

			return $vars;
		}

		/**
		 * Remove bulk edit actions
		 * @param  array $actions
		 */
		public function remove_bulk_actions( $actions ) {
			return array();
		}

        function save_key_date( $post_id ) {
            if ( 'key_date' !== get_post_type( $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
                return;
            }
            if ( ! current_user_can( 'manage_propertyhive' ) || ! current_user_can( 'edit_post', $post_id ) ) {
                return;
            }
            if ( empty( $_POST['propertyhive_key_date_nonce'] ) || ! is_string( $_POST['propertyhive_key_date_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['propertyhive_key_date_nonce'] ) ), 'propertyhive-save-key-date' ) ) {
                return;
            }
            if ( ! isset( $_POST['post_ID'] ) || ! is_scalar( $_POST['post_ID'] ) || absint( $_POST['post_ID'] ) !== (int) $post_id ) {
                return;
            }
            $status = isset( $_POST['_key_date_status'] ) && is_string( $_POST['_key_date_status'] ) ? sanitize_key( wp_unslash( $_POST['_key_date_status'] ) ) : '';
            if ( ! in_array( $status, array( 'pending', 'booked', 'complete', 'on_hold', 'cancelled' ), true ) ) {
                return;
            }
            $description = isset( $_POST['_key_date_description'] ) && is_string( $_POST['_key_date_description'] ) ? sanitize_text_field( wp_unslash( $_POST['_key_date_description'] ) ) : get_post_field( 'post_title', $post_id, 'raw' );
            $next_date = isset( $_POST['next_date_due'] ) && is_string( $_POST['next_date_due'] ) ? sanitize_text_field( wp_unslash( $_POST['next_date_due'] ) ) : '';
            $parsed_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $next_date );

			update_post_meta( $post_id, '_key_date_status', $status );

			$existing_description = get_post_field( 'post_title', $post_id, 'raw' );

			if ( '' !== $description && $description !== $existing_description )
			{
				$post_update = array(
					'ID'         => $post_id,
					'post_title' => wp_slash( $description ),
				);

                remove_action( 'save_post', array( $this, 'save_key_date' ) );
				wp_update_post( $post_update );
                add_action( 'save_post', array( $this, 'save_key_date' ) );
			}

			if ( isset( $_POST['book_next_key_date'] ) && 'on' === $_POST['book_next_key_date'] && $parsed_date && $parsed_date->format( 'Y-m-d' ) === $next_date )
			{
				// Insert next key date record
				$next_key_date_post = array(
					'post_title' => wp_slash( $description ),
					'post_content' => '',
					'post_type' => 'key_date',
					'post_status' => 'publish',
					'comment_status' => 'closed',
					'ping_status' => 'closed',
				);

				// Insert the post into the database
				// Remove save_post hook temporarily to prevent it running again on wp_insert_post
				remove_action( 'save_post', array( $this, 'save_key_date' ) );
				$next_key_date_post_id = wp_insert_post( $next_key_date_post );
				add_action( 'save_post', array( $this, 'save_key_date' ) );

				if ( !is_wp_error($next_key_date_post_id) && $next_key_date_post_id != 0 )
				{
					add_post_meta( $next_key_date_post_id, '_date_due', $next_date );
					add_post_meta( $next_key_date_post_id, '_key_date_status', 'pending' );
					add_post_meta( $next_key_date_post_id, '_key_date_type_id', get_post_meta($post_id, '_key_date_type_id', true) );

					if( metadata_exists('post', $post_id, '_property_id') ) {
						add_post_meta( $next_key_date_post_id, '_property_id', get_post_meta($post_id, '_property_id', true) );
					}

					if( metadata_exists('post', $post_id, '_tenancy_id') ) {
						add_post_meta( $next_key_date_post_id, '_tenancy_id', get_post_meta($post_id, '_tenancy_id', true) );
					}
				}
			}
		}
	}
}

return PropertyHive::register_instance( new PH_Admin_CPT_Key_Date() );
