<?php
/**
 * Create post types and custom field editing.
 *
 * @category Views
 * @package  My Content Management
 * @author   Joe Dolson
 * @license  GPLv2 or later
 * @link     https://www.joedolson.com/my-content-management/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Create post types.
 */
function mcm_posttypes() {
	global $mcm_enabled;
	$options = get_option( 'mcm_options' );
	$types   = $options['types'];
	$enabled = $mcm_enabled;
	if ( is_array( $enabled ) ) {
		foreach ( $enabled as $key ) {
			$value =& $types[ $key ];
			if ( is_array( $value ) && ! empty( $value ) ) {
				$labels = array(
					'name'               => $value[3],
					'singular_name'      => $value[2],
					'add_new'            => esc_html__( 'Add New', 'my-content-management' ),
					// Translators: post type name.
					'add_new_item'       => sprintf( esc_html__( 'Add New %s', 'my-content-management' ), $value[2] ),
					// Translators: post type name.
					'edit_item'          => sprintf( esc_html__( 'Edit %s', 'my-content-management' ), $value[2] ),
					// Translators: post type name.
					'new_item'           => sprintf( esc_html__( 'New %s', 'my-content-management' ), $value[2] ),
					// Translators: post type name.
					'view_item'          => sprintf( esc_html__( 'View %s', 'my-content-management' ), $value[2] ),
					// Translators: post type plural name.
					'search_items'       => sprintf( esc_html__( 'Search %s', 'my-content-management' ), $value[3] ),
					// Translators: post type name.
					'not_found'          => sprintf( esc_html__( 'No %s found', 'my-content-management' ), $value[1] ),
					// Translators: post type name.
					'not_found_in_trash' => sprintf( esc_html__( 'No %s found in Trash', 'my-content-management' ), $value[1] ),
					'parent_item_colon'  => '',
				);
				$labels = apply_filters( 'mcm_post_type_labels', $labels, $value );
				$raw    = $value[4];
				// Ensure menu icon has a value.
				$raw['menu_icon'] = ( $raw['menu_icon'] ) ?? 'dashicons-post';

				$slug = ( ! isset( $raw['slug'] ) || '' === $raw['slug'] ) ? $key : $raw['slug'];
				$icon = ( is_ssl() ) ? str_replace( 'http://', 'https://', $raw['menu_icon'] ) : $raw['menu_icon'];
				$icon = ( null === $raw['menu_icon'] ) ? plugins_url( 'images', __FILE__ ) . "/$key.png" : $icon;
				$args = array(
					'labels'              => $labels,
					'public'              => $raw['public'],
					'publicly_queryable'  => $raw['publicly_queryable'],
					'exclude_from_search' => $raw['exclude_from_search'],
					'show_ui'             => $raw['show_ui'],
					'show_in_menu'        => $raw['show_in_menu'],
					'menu_icon'           => ( '' === $icon ) ? plugins_url( 'images', __FILE__ ) . '/mcm_resources.png' : $icon,
					'query_var'           => true,
					'rewrite'             => array(
						'slug'       => $slug,
						'with_front' => false,
					),
					'hierarchical'        => $raw['hierarchical'],
					'has_archive'         => true,
					'show_in_rest'        => ( isset( $raw['show_in_rest'] ) ? $raw['show_in_rest'] : false ),
					'supports'            => $raw['supports'],
					'map_meta_cap'        => true,
					'capability_type'     => 'post', // capability type is post type.
					'taxonomies'          => array( 'post_tag' ),
				);

				register_post_type( $key, $args );
			}
		}
	}
}

/**
 * Set up post type message strings.
 *
 * @param array $messages Array of messages.
 *
 * @return array
 */
function mcm_posttypes_messages( $messages ) {
	global $post, $post_ID, $mcm_enabled;
	$options = get_option( 'mcm_options' );
	$types   = $options['types'];
	$enabled = $mcm_enabled;
	if ( is_array( $enabled ) ) {
		foreach ( $enabled as $key ) {
			$value            = $types[ $key ];
			$messages[ $key ] = array(
				0  => '', // Unused. Messages start at index 1.
				// Translators: 1 Post type singular name, 2 link to listing.
				1  => sprintf( wp_kses_post( '%1$s Listing updated. <a href="%2$s">View %1$s listing</a>', 'my-content-management' ), $value[2], esc_url( get_permalink( $post_ID ) ) ),
				2  => esc_html__( 'Custom field updated.', 'my-content-management' ),
				3  => esc_html__( 'Custom field deleted.', 'my-content-management' ),
				// Translators: post type name.
				4  => sprintf( esc_html__( '%s listing updated.', 'my-content-management' ), $value[2] ),
				// translators: Post type name, revision title.
				5  => isset( $_GET['revision'] ) ? sprintf( esc_html__( '%1$s restored to revision from %2$ss', 'my-content-management' ), $value[2], wp_post_revision_title( (int) $_GET['revision'], false ) ) : false, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				// Translators: Post type name, link, post type lowercase name.
				6  => sprintf( wp_kses_post( '%1$s published. <a href="%2$s">View %3$s listing</a>', 'my-content-management' ), $value[2], esc_url( get_permalink( $post_ID ) ), $value[0] ),
				// Translators: Post type name.
				7  => sprintf( esc_html__( '%s listing saved.', 'my-content-management' ), $value[2] ),
				// Translators: Post type name, link to preview, post type lower case name.
				8  => sprintf( wp_kses_post( '%1$s listing submitted. <a target="_blank" href="%2$s">Preview %3$s listing</a>', 'my-content-management' ), $value[2], esc_url( add_query_arg( 'preview', 'true', get_permalink( $post_ID ) ) ), $value[0] ),
				// Translators: Post type name, date scheduled, preview link, post type lowercase name.
				9  => sprintf( wp_kses_post( '%1$s listing scheduled for: <strong>%2$s</strong>. <a target="_blank" href="%3$s">Preview %4$s</a>', 'my-content-management' ), $value[2], date_i18n( esc_html__( 'M j, Y @ G:i', 'my-content-management' ), strtotime( $post->post_date ) ), esc_url( get_permalink( $post_ID ) ), $value[0] ),
				// Translators: Post type name, preview link, post type lowercase.
				10 => sprintf( wp_kses_post( '%1$s draft updated. <a target="_blank" href="%2$s">Preview %3$s listing</a>', 'my-content-management' ), $value[2], esc_url( add_query_arg( 'preview', 'true', get_permalink( $post_ID ) ) ), $value[0] ),
			);
		}
	}

	return $messages;
}

/**
 * Define custom taxonomies.
 */
function mcm_taxonomies() {
	global $mcm_enabled;
	$options = get_option( 'mcm_options' );
	$types   = $options['types'];
	$enabled = $mcm_enabled;
	if ( is_array( $enabled ) ) {
		foreach ( $enabled as $key ) {
			$value =& $types[ $key ];
			if ( is_array( $value ) && ! empty( $value ) ) {
				$cat_key = str_replace( 'mcm_', '', sanitize_key( $key ) );
				// translators: Name of post type.
				$label = sprintf( apply_filters( 'mcm_tax_category_name', esc_html__( '%s Categories', 'my-content-management' ), $value[2], $cat_key ), $value[2] );
				$slug  = apply_filters( 'mcm_tax_category_slug', "$cat_key-category", $cat_key );
				register_taxonomy(
					"mcm_category_$cat_key", // internal name = machine-readable taxonomy name.
					array( $key ), // object type = post, page, link, or custom post-type.
					array(
						'hierarchical'      => true,
						'label'             => $label,
						'show_in_rest'      => true,
						'show_admin_column' => true,
						'query_var'         => true, // enable taxonomy-specific querying.
						'rewrite'           => array(
							'slug' => $slug,
						), // pretty permalinks for your taxonomy.
					)
				);
				// translators: Name of post type.
				$type_label = sprintf( apply_filters( 'mcm_tax_type_name', esc_html__( '%s Types', 'my-content-management' ), $value[2], $cat_key ), $value[2] );
				$slug       = apply_filters( 'mcm_tax_type_slug', "$cat_key-type", $cat_key );

				register_taxonomy(
					"mcm_type_$cat_key", // internal name = machine-readable taxonomy name.
					array( $key ), // object type = post, page, link, or custom post-type.
					array(
						'hierarchical'      => false,
						'label'             => $type_label,
						'show_in_rest'      => true,
						'show_admin_column' => true,
						'query_var'         => true, // enable taxonomy-specific querying.
						'rewrite'           => array(
							'slug' => $slug,
						), // pretty permalinks for your taxonomy.
					)
				);
				// translators: Name of post type.
				$tag_label = sprintf( apply_filters( 'mcm_tax_tag_name', esc_html__( '%s Tags', 'my-content-management' ), $value[2], $cat_key ), $value[2] );
				$slug      = apply_filters( 'mcm_tax_tag_slug', "$cat_key-tag", $cat_key );

				register_taxonomy(
					"mcm_tag_$cat_key", // internal name = machine-readable taxonomy name.
					array( $key ), // object type = post, page, link, or custom post-type.
					array(
						'hierarchical'      => false,
						'label'             => $tag_label,
						'show_in_rest'      => true,
						'show_admin_column' => true,
						'query_var'         => true, // enable taxonomy-specific querying.
						'rewrite'           => array(
							'slug' => $slug,
						), // pretty permalinks for your taxonomy.
					)
				);
			}
		}
	}
}

/**
 * Set up post meta boxes.
 */
function mcm_add_custom_boxes() {
	$option = get_option( 'mcm_options' );
	$fields = mcm_globals( 'mcm_fields' );
	$fields = ( is_array( $option['fields'] ) ) ? array_merge( $fields, $option['fields'] ) : $fields;
	$extras = mcm_globals( 'mcm_extras' );
	$extras = ( is_array( $option['extras'] ) ) ? array_merge( $extras, $option['extras'] ) : $extras;
	if ( is_array( $fields ) ) {
		foreach ( $fields as $key => $value ) {
			if ( isset( $extras[ $key ] ) && is_array( $extras[ $key ][0] ) ) {
				foreach ( $extras[ $key ][0] as $k ) {
					$fields    = array(
						$key => $value,
					);
					$post_type = $k;
					$location  = $extras[ $key ][1];
					$show      = isset( $extras[ $key ][2] ) ? $extras[ $key ][2] : true;
					$show      = mcm_test_context( $show );
					mcm_add_custom_box( $fields, $post_type, $location, $show );
				}
			} elseif ( isset( $extras[ $key ] ) ) {
				if ( ! empty( $extras[ $key ][0] ) ) {
					$fields    = array(
						$key => $value,
					);
					$post_type = $extras[ $key ][0];
					$location  = $extras[ $key ][1];
					$show      = isset( $extras[ $key ][2] ) ? $extras[ $key ][2] : true;
					$show      = mcm_test_context( $show );
					mcm_add_custom_box( $fields, $post_type, $location, $show );
				}
			}
		}
	}
}

/**
 * Add custom meta boxes.
 *
 * @param array  $fields Fields to set up.
 * @param string $post_type Post type to set up for.
 * @param string $location Location in classic editor.
 * @param bool   $show True to show.
 */
function mcm_add_custom_box( $fields, $post_type = 'post', $location = 'side', $show = true ) {
	if ( function_exists( 'add_meta_box' ) ) {
		$location = apply_filters( 'mcm_set_location', $location, $fields, $post_type );
		$priority = apply_filters( 'mcm_set_priority', 'default', $fields, $post_type );
		foreach ( array_keys( $fields ) as $field ) {
			$id              = sanitize_title( $field );
			$field           = wp_unslash( $field );
			$fields['group'] = $field;
			$field           = apply_filters( 'mcm_display_name', $field );
			if ( apply_filters( 'mcm_filter_meta_box', $show, $post_type, $id ) ) {
				add_meta_box( $id, $field, 'mcm_build_custom_box', $post_type, $location, $priority, $fields );
			}
		}
	}
}

/**
 * Should this fieldset be shown on this post.
 *
 * @param bool|string|integer $show True to show, false to hide, or a comma-separated list of post IDs.
 *
 * @return bool
 */
function mcm_test_context( $show ) {
	if ( true === $show || '' === $show ) {
		return true;
	} elseif ( false === $show ) {
		return false;
	} else {
		$contexts = explode( ',', $show );
		$contexts = array_map( 'trim', $contexts );
		foreach ( $contexts as $show_id ) {
			if ( is_numeric( $show_id ) ) {
				global $post_ID;
				if ( isset( $post_ID ) && $post_ID === (int) $show_id ) {
					return true;
				}
			}
		}
	}

	return false;
}

/**
 * Create custom field box.
 *
 * @param array $post Post.
 * @param array $fields Fields.
 */
function mcm_build_custom_box( $post, $fields ) {
	static $nonce_flag = false;
	// Run once.
	$id = addslashes( $fields['args']['group'] );
	if ( ! $nonce_flag ) {
		wp_nonce_field( plugin_basename( __FILE__ ), 'mcm_nonce_name' );
		$nonce_flag = true;
	}
	mcm_echo_hidden( $fields['args'][ $id ], $id );
	echo "<div class='mcm_post_fields'>";
	/**
	 * Filter for custom box content above fields.
	 *
	 * @hook mcm_build_custom_box
	 *
	 * @param string $content Custom content.
	 * @param array  $post Post data.
	 * @param array  $fields Field settings.
	 */
	$custom_box_content = apply_filters( 'mcm_build_custom_box', '', $post, $fields );
	echo ( '' !== $custom_box_content ) ? wp_kses_post( $custom_box_content ) : '';
	$i = 0;
	foreach ( $fields['args'][ $id ] as $key => $field ) {
		if ( 'repeatable' !== $key ) {
			mcm_field_html( $field );
			++$i;
		}
	}
	echo "<br class='clear' /></div>";
}

/**
 * Generate field HTML for a given field type.
 *
 * @param array $args Field settings.
 */
function mcm_field_html( $args ) {
	switch ( $args[3] ) {
		case 'textarea':
			mcm_text_area( $args );
			break;
		case 'select':
			mcm_select( $args );
			break;
		case 'checkbox':
			mcm_checkbox( $args );
			break;
		case 'checkboxes':
			mcm_checkboxes( $args );
			break;
		case 'upload':
			mcm_upload_field( $args );
			break;
		case 'chooser':
			mcm_chooser_field( $args );
			break;
		case 'richtext':
			mcm_rich_text_area( $args );
			break;
		case 'post-relation':
			mcm_post_relation( $args );
			break;
		case 'user-relation':
			mcm_user_relation( $args );
			break;
		default:
			mcm_text_field( $args, $args[3] );
			break;
	}
}

/**
 * Output an uploader field.
 *
 * @param array $args Field arguments.
 */
function mcm_upload_field( $args ) {
	global $post;
	$name         = $args[0];
	$label        = wp_unslash( $args[1] );
	$description  = wp_unslash( $args[2] );
	$single       = ! isset( $args[4] ) || 'true' !== $args[4];
	$meta         = get_post_meta( $post->ID, $name, $single );
	$max_upload   = (int) ( ini_get( 'upload_max_filesize' ) );
	$max_post     = (int) ( ini_get( 'post_max_size' ) );
	$memory_limit = (int) ( ini_get( 'memory_limit' ) );
	$upload_mb    = min( $max_upload, $max_post, $memory_limit );
	?>
	<div class="mcm_text_field mcm_field">
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $single ? $meta : '' ); ?>" />
		<label for="<?php echo esc_attr( $name ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br />
		<input type="file" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" /><br />
		<?php
		// Translators: Upload limit in MB.
		printf( esc_html__( 'Upload limit: %s MB', 'my-content-management' ), esc_html( $upload_mb ) );
		if ( '' !== $description ) {
			?>
			<br /><em><?php echo wp_kses_post( $description ); ?></em>
			<?php
		}
		if ( ! empty( $meta ) && ( ! $single || '0' !== (string) $meta ) ) {
			if ( $single ) {
				?>
				<div><a href="<?php echo esc_url( $meta ); ?>"><?php echo esc_html( 'View ' . $label ); ?></a></div>
				<?php
			} else {
				?>
				<ul>
					<?php
					$i = 0;
					foreach ( $meta as $file ) {
						if ( '' !== $file ) {
							$short = str_replace( site_url(), '', $file );
							?>
							<li><input type="checkbox" id="del-<?php echo esc_attr( $name . $i ); ?>" name="mcm_delete[<?php echo esc_attr( $name ); ?>][]" value="<?php echo esc_attr( $file ); ?>" /> <label for="del-<?php echo esc_attr( $name . $i ); ?>"><?php esc_html_e( 'Delete', 'my-content-management' ); ?></label> <a href="<?php echo esc_url( $file ); ?>"><?php echo esc_html( $short ); ?></a></li>
							<?php
							++$i;
						}
					}
					?>
				</ul>
				<?php
			}
		}
		?>
	</div>
	<?php
}

/**
 * Output a chooser field.
 *
 * @param array $args Field arguments.
 */
function mcm_chooser_field( $args ) {
	global $post;
	$name        = $args[0];
	$label       = wp_unslash( $args[1] );
	$description = wp_unslash( $args[2] );
	$single      = ! isset( $args[4] ) || 'true' !== $args[4];
	$meta        = get_post_meta( $post->ID, $name, $single );
	$attr        = array(
		'height' => 80,
		'width'  => 80,
	);
	$has_media   = ! empty( $meta ) && ( ! $single || '0' !== (string) $meta );
	if ( $has_media ) {
		$copy = $single ? __( 'Change Media', 'my-content-management' ) : __( 'Add Media', 'my-content-management' );
	} else {
		$copy = __( 'Choose Media', 'my-content-management' );
	}
	?>
	<div class="mcm_chooser_field mcm_field field-holder">
		<label for="<?php echo esc_attr( $name ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label>
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $single && $has_media ? $meta : '' ); ?>" class="textfield" id="<?php echo esc_attr( $name ); ?>" />
		<a href="#" class="button textfield-field"><?php echo esc_html( $copy ); ?></a><br />
		<br /><div class="selected"><?php echo wp_kses_post( $description ); ?></div>
		<?php
		if ( $has_media ) {
			$attachments = $single ? array( $meta ) : $meta;
			foreach ( $attachments as $i => $attachment ) {
				if ( $single || ( $attachment && is_numeric( $attachment ) ) ) {
					$url       = wp_get_attachment_url( $attachment );
					$img       = wp_get_attachment_image( $attachment, array( 80, 80 ), true, $attr );
					$delete_id = 'del-' . $name . ( $single ? '' : $i );
					?>
					<div class="mcm-chooser-image"><a href="<?php echo esc_url( $url ); ?>"><?php echo wp_kses_post( $img ); ?></a><span class="mcm-delete"><input type="checkbox" id="<?php echo esc_attr( $delete_id ); ?>" name="mcm_delete[<?php echo esc_attr( $name ); ?>][]" value="<?php echo esc_attr( absint( $attachment ) ); ?>" /> <label for="<?php echo esc_attr( $delete_id ); ?>"><?php esc_html_e( 'Delete', 'my-content-management' ); ?></label></span></div>
					<?php
				}
			}
		}
		?>
	</div>
	<?php
}

/**
 * Output a simple text or text-like field.
 *
 * @param array  $args Field arguments.
 * @param string $type Input type.
 */
function mcm_text_field( $args, $type = 'text' ) {
	$args[1]     = wp_unslash( $args[1] );
	$description = wp_unslash( $args[2] );
	$types       = array( 'color', 'date', 'number', 'tel', 'time', 'url' );
	if ( 'mcm_text_field' === $type ) {
		$type = 'text';
	} else {
		$type = ( in_array( $type, $types, true ) ) ? $type : 'text';
	}
	global $post;
	$name  = $args[0];
	$label = $args[1];
	// adjust data.
	$single = true;
	if ( isset( $args[4] ) && 'true' === $args[4] ) {
		$single = false;
	}
	$meta  = get_post_meta( $post->ID, $name, $single );
	$value = ( $single ) ? $meta : '';
	if ( 'date' === $type && $single ) {
		$value = ( is_numeric( $value ) ) ? gmdate( 'Y-m-d', $value ) : gmdate( 'Y-m-d', strtotime( $value ) );
	}
	$value = is_array( $value ) ? implode( ', ', $value ) : $value;
	?>
	<div class="mcm_text_field mcm_field">
		<p><label for="<?php echo esc_attr( $name ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br /><input class="widefat" type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" id="<?php echo esc_attr( $name ); ?>" /></p>
		<?php
		if ( is_array( $meta ) ) {
			$i = 1;
			?>
			<ul>
				<?php
				foreach ( $meta as $field ) {
					if ( '' !== $field ) {
						if ( 'date' === $type ) {
							$field = ( is_numeric( $field ) ) ? gmdate( 'Y-m-d', $field ) : gmdate( 'Y-m-d', strtotime( $field ) );
						}
						?>
						<li><span class="mcm-delete"><input type="checkbox" id="del-<?php echo esc_attr( $name . $i ); ?>" name="mcm_delete[<?php echo esc_attr( $name ); ?>][]" value="<?php echo esc_attr( $field ); ?>" /> <label for="del-<?php echo esc_attr( $name . $i ); ?>"><span><?php esc_html_e( 'Delete', 'my-content-management' ); ?></span> - <?php echo esc_html( $field ); ?></label></span></li>
						<?php
						++$i;
					}
				}
				?>
			</ul>
			<?php
		}
		if ( '' !== $description ) {
			?>
			<em><?php echo esc_html( $description ); ?></em>
			<?php
		}
		?>
	</div>
	<?php
}

/**
 * Output a select field.
 *
 * @param array $args Field arguments.
 */
function mcm_select( $args ) {
	global $post;
	$args[1] = wp_unslash( $args[1] );
	$choices = $args[2];
	$single  = true;
	if ( isset( $args[4] ) && 'true' === $args[4] ) {
		$single = false;
	}
	$value = get_post_meta( $post->ID, $args[0], $single );
	?>
	<p class="mcm_select mcm_field"><label for="<?php echo esc_attr( $args[0] ); ?>"><strong><?php echo esc_html( $args[1] ); ?></strong></label><br /><select name="<?php echo esc_attr( $args[0] ); ?>" id="<?php echo esc_attr( $args[0] ); ?>"><?php mcm_create_options( $choices, $value ); ?></select></p>
	<?php
}

/**
 * Single checkbox. Value is always 'true' when checked.
 *
 * @param array $args Values associated with this control.
 */
function mcm_checkbox( $args ) {
	global $post;
	$args[1] = wp_unslash( $args[1] );
	$single  = true;
	if ( isset( $args[4] ) && 'true' === $args[4] ) {
		$single = false;
	}
	$value = get_post_meta( $post->ID, $args[0], $single );
	?>
	<p class="mcm_checkbox mcm_field"><input type="checkbox" name="<?php echo esc_attr( $args[0] ); ?>" id="<?php echo esc_attr( $args[0] ); ?>" value="true" <?php checked( 'true' === $value ); ?> /> <label for="<?php echo esc_attr( $args[0] ); ?>"><strong><?php echo esc_html( $args[1] ); ?></strong></label></p>
	<?php
}

/**
 * Set of checkboxes.
 *
 * @param array $args Values associated with this control.
 */
function mcm_checkboxes( $args ) {
	global $post;
	$args[1] = wp_unslash( $args[1] );
	$choices = $args[2];
	$single  = true;
	if ( isset( $args[4] ) && 'true' === $args[4] ) {
		$single = false;
	}
	$value = get_post_meta( $post->ID, $args[0], $single );
	?>
	<fieldset><legend><strong><?php echo esc_html( $args[1] ); ?></strong></legend><ul><?php mcm_create_options( $choices, $value, $args[0] ); ?></ul></fieldset>
	<?php
}

/**
 * Output a post relationships field.
 *
 * @param array $args Field arguments.
 */
function mcm_post_relation( $args ) {
	global $post;
	$title     = '';
	$args[1]   = wp_unslash( $args[1] );
	$post_type = $args[2];
	$single    = true;
	if ( isset( $args[4] ) && 'true' === $args[4] ) {
		$single = false;
	}
	$args[2] = get_post_meta( $post->ID, $args[0], $single );
	if ( is_numeric( $args[2] ) ) {
		$title = '(' . get_the_title( $args[2] ) . ')';
	}
	?>
	<p class="mcm_post-relation mcm_field"><label for="<?php echo esc_attr( $args[0] ); ?>"><strong><?php echo esc_html( $args[1] ); ?></strong> <span id="mcm_selected_post_relation" aria-live="assertive"><?php echo esc_html( $title ); ?></span></label><br /><input type="text" class="mcm-autocomplete-posts" value="<?php echo esc_attr( $single ? $args[2] : '' ); ?>" name="<?php echo esc_attr( $args[0] ); ?>" id="<?php echo esc_attr( $args[0] ); ?>" data-value="<?php echo esc_attr( $post_type ); ?>" aria-describedby="mcm_selected_post_relation" /></p>
	<?php
}

/**
 * Output user relationship field.
 *
 * @param array $args Field arguments.
 */
function mcm_user_relation( $args ) {
	global $post;
	$user_login = '';
	$args[1]    = wp_unslash( $args[1] );
	$user_role  = $args[2];
	$single     = true;
	if ( isset( $args[4] ) && 'true' === $args[4] ) {
		$single = false;
	}
	$args[2] = get_post_meta( $post->ID, $args[0], $single );
	if ( is_numeric( $args[2] ) ) {
		$user       = get_userdata( $args[2] );
		$user_login = '(' . $user->user_login . ')';
	}
	?>
	<p class="mcm_user-relation mcm_field"><label for="<?php echo esc_attr( $args[0] ); ?>"><strong><?php echo esc_html( $args[1] ); ?></strong> <span id="mcm_selected_user_login" aria-live="assertive"><?php echo esc_html( $user_login ); ?></span></label><br /><input type="text" class="mcm-autocomplete-users" value="<?php echo esc_attr( $single ? $args[2] : '' ); ?>" name="<?php echo esc_attr( $args[0] ); ?>" id="<?php echo esc_attr( $args[0] ); ?>" data-value="<?php echo esc_attr( $user_role ); ?>" aria-describedby="mcm_selected_user_login" /></p>
	<?php
}

/**
 * Post selection options.
 *
 * @param string        $type Post type to select.
 * @param mixed bool|id $chosen Selected data.
 *
 * @return string
 */
function mcm_choose_posts( $type, $chosen = false ) {
	$args   = apply_filters(
		'mcm_post_relations',
		array(
			'post_type'      => $type,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		),
		$type
	);
	$posts  = get_posts( $args );
	$select = '';
	foreach ( $posts as $post ) {
		$selected = ( $chosen && ( $post->ID === $chosen ) ) ? ' selected="selected"' : '';
		$select  .= "<option value='$post->ID'$selected>" . esc_html( wp_unslash( $post->post_title ) ) . "</option>\n";
	}

	return $select;
}

/**
 * User selection input.
 *
 * @param string        $type User role.
 * @param mixed bool|id $chosen Selected user.
 *
 * @return string
 */
function mcm_choose_users( $type, $chosen = false ) {
	$args   = apply_filters(
		'mcm_user_relations',
		array(
			'role'   => $type,
			'fields' => array(
				'ID',
				'user_login',
			),
		),
		$type
	);
	$users  = get_users( $args );
	$select = '';
	foreach ( $users as $user ) {
		$selected = ( $chosen && ( $user->ID === $chosen ) ) ? ' selected="selected"' : '';
		$select  .= "<option value='$user->ID'$selected>" . esc_html( $user->user_login ) . "</option>\n";
	}

	return $select;
}

/**
 * Output a set of options.
 *
 * @param array  $choices Available options.
 * @param mixed  $selected Selected option or options.
 * @param string $type Type of group.
 */
function mcm_create_options( $choices, $selected, $type = 'select' ) {
	if ( is_array( $choices ) ) {
		foreach ( $choices as $value ) {
			$v       = sanitize_title( $value );
			$display = wp_unslash( $value );
			if ( 'select' === $type ) {
				?>
				<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $v === $selected ); ?>><?php echo esc_html( wp_unslash( $display ) ); ?></option>
				<?php
			} else {
				if ( is_array( $selected ) ) {
					$chosen = in_array( $v, $selected, true );
				} else {
					$chosen = $v === $selected;
				}
				$id = sanitize_title( $v . '_' . $type );
				?>
				<li><input type="checkbox" name="<?php echo esc_attr( $type ); ?>[]" value="<?php echo esc_attr( $v ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php checked( $chosen ); ?> /> <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( wp_unslash( $display ) ); ?></label></li>
				<?php
			}
		}
	}
}

/**
 * Output a text area.
 *
 * @param array $args Field arguments.
 */
function mcm_text_area( $args ) {
	global $post;
	$name        = $args[0];
	$args[1]     = wp_unslash( $args[1] );
	$description = wp_unslash( $args[2] );
	$label       = $args[1];
	// adjust data.
	$single = true;
	if ( isset( $args[4] ) && 'true' === $args[4] ) {
		$single = false;
	}
	$meta  = get_post_meta( $post->ID, $name, $single );
	$value = ( $single ) ? $meta : '';
	?>
	<div class="mcm_textarea mcm_field">
		<p><label for="<?php echo esc_attr( $name ); ?>"><strong><?php echo esc_html( wp_unslash( $label ) ); ?></strong></label><br /><textarea name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" class="widefat"><?php echo esc_textarea( wp_unslash( $value ) ); ?></textarea></p>
		<?php
		if ( is_array( $meta ) ) {
			$i = 1;
			?>
			<ul>
				<?php
				foreach ( $meta as $field ) {
					if ( '' !== $field ) {
						?>
						<li><span class="mcm-delete"><input type="checkbox" id="del-<?php echo esc_attr( $name . $i ); ?>" name="mcm_delete[<?php echo esc_attr( $name ); ?>][]" value="<?php echo esc_attr( $field ); ?>" /> <label for="del-<?php echo esc_attr( $name . $i ); ?>"><?php esc_html_e( 'Delete', 'my-content-management' ); ?><?php echo esc_html( $field ); ?></label></span></li>
						<?php
						++$i;
					}
				}
				?>
			</ul>
			<?php
		}
		if ( '' !== $description ) {
			?>
			<em><?php echo esc_html( $description ); ?></em>
			<?php
		}
		?>
	</div>
	<?php
}

/**
 * Generate a rich text editor area.
 *
 * @param array $args Field arguments.
 */
function mcm_rich_text_area( $args ) {
	global $post;
	// adjust data.
	$single      = true;
	$args[1]     = wp_unslash( $args[1] );
	$description = wp_unslash( $args[2] );
	if ( isset( $args[4] ) && 'true' === $args[4] ) {
		$single = false;
	}
	$args[2]     = get_post_meta( $post->ID, $args[0], $single );
	$meta        = $args[2];
	$id          = str_replace( array( '_', '-' ), '', $args[0] );
	$editor_args = apply_filters(
		'mcm_filter_editor_args',
		array(
			'textarea_name' => $args[0],
			'editor_css'    => '<style>.wp_themeSkin iframe { background: #fff; color: #222; }</style>',
			'editor_class'  => 'mcm_rich_text_editor',
		),
		$args
	);
	?>
	<div class="mcm_rich_text_area mcm_field"><label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $args[1] ); ?></strong></label><br /><em><?php echo esc_html( wp_unslash( $description ) ); ?></em>
		<?php wp_editor( $meta, $id, $editor_args ); ?>
	</div>
	<?php
}

/**
 * When the post is saved, saves our custom data.
 *
 * @param int    $post_id Post ID.
 * @param object $post Post object.
 *
 * @return void
 */
function mcm_save_postdata( $post_id, $post ) {
	$parent_id = wp_is_post_revision( $post_id );

	if ( empty( $_POST ) || isset( $_POST['_inline_edit'] ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	$options = get_option( 'mcm_options' );
	$fields  = $options['fields'];
	// verify this came from our screen and with proper authorization.
	// because save_post can be triggered at other times.
	if ( isset( $_POST['mcm_nonce_name'] ) && wp_verify_nonce( $_POST['mcm_nonce_name'], plugin_basename( __FILE__ ) ) ) {
		$post_data = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
		// Is the user allowed to edit the post or page?
		if ( 'page' === $post_data['post_type'] ) {
			if ( ! current_user_can( 'edit_pages', $post->ID ) ) {
				return $post->ID;
			}
		} elseif ( ! current_user_can( 'edit_posts', $post->ID ) ) {
				return $post->ID;
		}
		$these_fields = array();
		if ( isset( $post_data['mcm_fields'] ) ) {
			$these_fields = map_deep( $post_data['mcm_fields'], 'sanitize_text_field' );
			do_action( 'mcm_processing_fields_action', $post_data, $fields, $post->ID );
		} else {
			return;
		}
		foreach ( $fields as $set => $field ) {
			foreach ( $field as $key => $value ) {
				$custom_field_name       = $value[0];
				$custom_field_label      = $value[1];
				$custom_field_notes      = $value[2];
				$custom_field_type       = $value[3];
				$custom_field_repeatable = ( isset( $value[4] ) ) ? $value[4] : 'false';
				$repeatable              = ( isset( $custom_field_repeatable ) && 'true' === $custom_field_repeatable ) ? true : false;

				if ( in_array( $custom_field_name, $these_fields, true ) && in_array( $set, $post_data['mcm_fieldsets'], true ) ) {
					if ( isset( $post_data[ $custom_field_name ] ) && ! $repeatable ) {
						$this_value = mcm_sanitize( $custom_field_name, $custom_field_type, $_POST );
						if ( $parent_id ) {
							$parent    = get_post( $parent_id );
							$test_meta = get_post_meta( $parent->ID, $custom_field_name, true );
							if ( false !== $test_meta ) {
								add_metadata( 'post', $post_id, $custom_field_name, $this_value );
							}
						} else {
							update_post_meta( $post->ID, $custom_field_name, $this_value );
						}
					}
					if ( isset( $post_data[ $custom_field_name ] ) && $repeatable ) {
						if ( $parent_id ) {
							add_metadata( 'post', $post_id, $custom_field_name, $this_value );
						} elseif ( '' !== $post_data[ $custom_field_name ] ) {
								$this_value = apply_filters( 'mcm_filter_saved_data', sanitize_textarea_field( $post_data[ $custom_field_name ] ), $custom_field_name, $custom_field_type );
								add_post_meta( $post->ID, $custom_field_name, $this_value );
						}
					}
					if ( ! empty( $_FILES[ $custom_field_name ]['name'] ) ) {
						$file   = $_FILES[ $custom_field_name ];
						$upload = wp_handle_upload(
							$file,
							array(
								'test_form' => false,
							)
						);
						if ( ! isset( $upload['error'] ) && isset( $upload['file'] ) ) {
							$filetype   = wp_check_filetype( basename( $upload['file'] ), null );
							$title      = $file['name'];
							$ext        = strrchr( $title, '.' );
							$title      = ( false !== $ext ) ? substr( $title, 0, -strlen( $ext ) ) : $title;
							$attachment = array(
								'post_mime_type' => $filetype['type'],
								'post_title'     => sanitize_text_field( $title ),
								'post_content'   => '',
								'post_status'    => 'inherit',
								'post_parent'    => $post->ID,
							);
							$attach_id  = wp_insert_attachment( $attachment, $upload['file'] );
							$url        = wp_get_attachment_url( $attach_id );
							if ( ! $repeatable ) {
								if ( $parent_id ) {
									$parent    = get_post( $parent_id );
									$test_meta = get_post_meta( $parent->ID, $custom_field_name, true );
									if ( false !== $test_meta ) {
										add_metadata( 'post', $post_id, $custom_field_name, $url );
									}
								} else {
									update_post_meta( $post->ID, $custom_field_name, $url );
								}
							} elseif ( $parent_id ) {
									$parent    = get_post( $parent_id );
									$test_meta = get_post_meta( $parent->ID, $custom_field_name, true );
								if ( false !== $test_meta ) {
									add_metadata( 'post', $post_id, $custom_field_name, $url );
								}
							} else {
								add_post_meta( $post->ID, $custom_field_name, $url );
							}
						}
					}
					if ( empty( $_FILES[ $custom_field_name ]['name'] ) && ! isset( $_POST[ $custom_field_name ] ) ) {
						// only update the meta if it's not a repeatable field with existing values.
						if ( ! ( mcm_is_repeatable( $value ) && mcm_has_value( $post->ID, $custom_field_name ) ) ) {
							update_post_meta( $post->ID, $custom_field_name, '' );
						}
					}
				}
			}
		}
		if ( isset( $_POST['mcm_delete'] ) ) {
			$deletions = map_deep( $_POST['mcm_delete'], 'sanitize_textarea_field' );
			foreach ( $deletions as $data => $deletion ) {
				foreach ( $deletion as $delete ) {
					if ( '' !== $delete ) {
						delete_post_meta( $post->ID, $data, $delete );
					}
				}
			}
		}
	}
}
add_action( 'save_post', 'mcm_save_postdata', 1, 2 );

/**
 * Based on field type, sanitize saved data.
 *
 * @param string $name Custom field name in POST data.
 * @param string $type Custom field type.
 * @param array  $post Original POST data, unsanitized.
 *
 * @return string
 */
function mcm_sanitize( $name, $type, $post = array() ) {
	$value = $post[ $name ]; // values are sanitized below based on data types.
	switch ( $type ) {
		case 'text':
		case 'select':
		case 'checkboxes':
		case 'checkbox':
		case 'upload':
		case 'chooser':
		case 'color':
		case 'date':
		case 'tel':
		case 'time':
			$value = sanitize_text_field( $value );
			break;
		case 'textarea': // Many uses of this seem to be for HTML, rather than text.
			$value = wp_kses_post( $value );
			break;
		case 'url':
			$value = sanitize_url( $value );
			break;
		case 'email':
			$value = sanitize_email( $value );
			break;
		case 'post-relation':
			$value = absint( $value );
			break;
		case 'user-relation':
			$value = absint( $value );
			break;
		case 'richtext':
			$value = wp_kses_post( $value );
			break;
		default:
			$value = sanitize_text_field( $value );
	}
	/**
	 * Filter the sanitized value before saving.
	 *
	 * @hook mcm_filter_saved_data
	 *
	 * @param string $value Sanitized value.
	 * @param string $name Custom field name.
	 * @param string $type Custom field type.
	 * @param array  $post Original POST data.
	 */
	$return = apply_filters( 'mcm_filter_saved_data', $value, $name, $type, $post );

	return $return;
}

/**
 * Restore fields from post revision.
 *
 * @param int $post_id Post ID.
 * @param int $revision_id Revision ID.
 */
function mcm_restore_revision( $post_id, $revision_id ) {
	$post        = get_post( $post_id );
	$revision    = get_post( $revision_id );
	$meta_fields = get_metadata( 'post', $revision->ID );

	if ( is_array( $meta_fields ) ) {
		foreach ( $meta_fields as $this_field => $this_value ) {
			if ( ! empty( $this_value ) ) {
				delete_post_meta( $post_id, $this_field );
				foreach ( $this_value as $value ) {
					add_post_meta( $post_id, $this_field, $value );
				}
			} else {
				delete_post_meta( $post_id, $this_field );
			}
		}
	}
}
add_action( 'wp_restore_post_revision', 'mcm_restore_revision', 10, 2 );

/**
 * Add MCM Fields into revision set.
 *
 * @param array $fields Fields stored in revisions.
 *
 * @return array
 */
function mcm_revision_fields( $fields ) {
	$mcm_fields = mcm_globals( 'mcm_fields' );
	foreach ( $mcm_fields as $set => $field ) {
		foreach ( $field as $key => $value ) {
			// Cannot save array values into revisions.
			if ( 'checkboxes' === $value[3] ) {
				continue;
			}
			$custom_field_name            = $value[0];
			$custom_field_label           = $value[1];
			$fields[ $custom_field_name ] = $custom_field_label;
		}
	}

	return $fields;
}
add_filter( '_wp_post_revision_fields', 'mcm_revision_fields' );

/**
 * Test whether this field is a repeatable field.
 *
 * @param array $value Field arguments.
 *
 * @return boolean
 */
function mcm_is_repeatable( $value ) {
	if ( is_array( $value ) ) {
		if ( isset( $value[4] ) && 'true' === $value[4] ) {
			return true;
		}
	} else {
		$options    = get_option( 'mcm_options' );
		$mcm_fields = isset( $options['simplified'] ) ? $options['simplified'] : array();
		if ( is_array( $mcm_fields ) ) {
			foreach ( $mcm_fields as $set ) {
				if ( isset( $set['repetition'] ) && 'true' === $set['repetition'] ) {
					return true;
				}
			}
		}
	}

	return false;
}

/**
 * Get revision data for a My Content Management custom field.
 *
 * @param string $value Value of meta field. Unused.
 * @param string $field Custom field name.
 *
 * @return string
 */
function mcm_revision_field( $value, $field ) {
	global $revision;
	if ( is_array( $field ) ) {
		return;
	}

	return get_metadata( 'post', $revision->ID, $field, true );
}
add_filter( '_wp_post_revision_field_my_meta', 'mcm_revision_field', 10, 2 );

/**
 * Check whether a text field is rich text.
 *
 * @param array $value Field values.
 *
 * @return bool
 */
function mcm_is_richtext( $value ) {
	if ( is_string( $value ) ) { // if this isn't a custom field, ignore it.
		if ( 0 !== strpos( $value, '_' ) ) {
			return false;
		}
	}
	if ( is_array( $value ) ) {
		if ( isset( $value[3] ) && 'richtext' === $value[3] ) {
			return true;
		}
	} else {
		$options    = get_option( 'mcm_options' );
		$mcm_fields = isset( $options['simplified'] ) ? $options['simplified'] : array();
		if ( is_array( $mcm_fields ) ) {
			foreach ( $mcm_fields as $set ) {
				if ( isset( $set['type'] ) && 'richtext' === $set['type'] && isset( $set['key'] ) && $set['key'] === $value ) {
					return true;
				}
			}
		}
	}

	return false;
}

/**
 * Check for a saved value on a field.
 *
 * @param int    $post_ID Post ID.
 * @param string $key Meta key.
 *
 * @return bool
 */
function mcm_has_value( $post_ID, $key ) {
	$meta = get_post_meta( $post_ID, $key, true );
	if ( $meta ) {
		return true;
	}

	return false;
}

/**
 * Echo hidden fields.
 *
 * @param array $fields Fields.
 * @param int   $id Current post ID? Fieldset ID?.
 */
function mcm_echo_hidden( $fields, $id ) {
	// finish when I add hidden fields.
	echo '<input type="hidden" name="mcm_fieldsets[]" value="' . esc_attr( $id ) . '" />';
	if ( is_array( $fields ) ) {
		foreach ( $fields as $field ) {
			$new_fields[] = $field[0];
		}
		$value = apply_filters( 'mcm_hidden_fields', $new_fields, $fields );
		foreach ( $new_fields as $hidden ) {
			echo '<input type="hidden" name="mcm_fields[]" value="' . esc_attr( $hidden ) . '" />';
		}
	}
}

/**
 * Define global variables.
 *
 * @param string $global_key A single variable in the key to fetch.
 *
 * @return Array
 */
function mcm_globals( $global_key ) {
	$vars = array();
	// Default settings for post types.
	$mcm_args = array(
		'public'              => true,
		'publicly_queryable'  => true,
		'exclude_from_search' => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'menu_icon'           => null,
		'hierarchical'        => true,
		'show_in_rest'        => false,
		'supports'            => array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'custom-fields', 'revisions' ),
		'slug'                => '',
	);

	$vars['mcm_args'] = $mcm_args;

	// Default post types.
	$vars['mcm_types'] = array(
		'mcm_faq'          => array(
			esc_html__( 'faq', 'my-content-management' ),
			esc_html__( 'faqs', 'my-content-management' ),
			esc_html__( 'FAQ', 'my-content-management' ),
			esc_html__( 'FAQs', 'my-content-management' ),
			$mcm_args,
		),
		'mcm_people'       => array(
			esc_html__( 'person', 'my-content-management' ),
			esc_html__( 'people', 'my-content-management' ),
			esc_html__( 'Person', 'my-content-management' ),
			esc_html__( 'People', 'my-content-management' ),
			$mcm_args,
		),
		'mcm_testimonials' => array(
			esc_html__( 'testimonial', 'my-content-management' ),
			esc_html__( 'testimonials', 'my-content-management' ),
			esc_html__( 'Testimonial', 'my-content-management' ),
			esc_html__( 'Testimonials', 'my-content-management' ),
			$mcm_args,
		),
		'mcm_locations'    => array(
			esc_html__( 'location', 'my-content-management' ),
			esc_html__( 'locations', 'my-content-management' ),
			esc_html__( 'Location', 'my-content-management' ),
			esc_html__( 'Locations', 'my-content-management' ),
			$mcm_args,
		),
		'mcm_quotes'       => array(
			esc_html__( 'quote', 'my-content-management' ),
			esc_html__( 'quotes', 'my-content-management' ),
			esc_html__( 'Quote', 'my-content-management' ),
			esc_html__( 'Quotes', 'my-content-management' ),
			$mcm_args,
		),
		'mcm_glossary'     => array(
			esc_html__( 'glossary term', 'my-content-management' ),
			esc_html__( 'glossary terms', 'my-content-management' ),
			esc_html__( 'Glossary Term', 'my-content-management' ),
			esc_html__( 'Glossary Terms', 'my-content-management' ),
			$mcm_args,
		),
		'mcm_portfolio'    => array(
			esc_html__( 'portfolio item', 'my-content-management' ),
			esc_html__( 'portfolio items', 'my-content-management' ),
			esc_html__( 'Portfolio Item', 'my-content-management' ),
			esc_html__( 'Portfolio Items', 'my-content-management' ),
			$mcm_args,
		),
		'mcm_resources'    => array(
			esc_html__( 'resource', 'my-content-management' ),
			esc_html__( 'resources', 'my-content-management' ),
			esc_html__( 'Resource', 'my-content-management' ),
			esc_html__( 'Resources', 'my-content-management' ),
			$mcm_args,
		),
	);

	// @fields multidimensional array: array( 'Box set'=> array( array( '_name','label','type') ) ).
	// @post_type string post_type.
	// @location string side/normal/advanced.
	// add custom fields to the custom post types.
	$vars['mcm_fields'] = array(
		esc_html__( 'Personal Information', 'my-content-management' ) => array(
			array( '_title', esc_html__( 'Title', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_subtitle', esc_html__( 'Subtitle', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_business', esc_html__( 'Business', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_phone', esc_html__( 'Phone Number', 'my-content-management' ), '', 'tel', 'true' ),
			array( '_email', esc_html__( 'E-mail', 'my-content-management' ), '', 'email' ),
		),
		esc_html__( 'Location Info', 'my-content-management' )        => array(
			array( '_street', esc_html__( 'Street Address', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_city', esc_html__( 'City', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_neighborhood', esc_html__( 'Neighborhood', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_state', esc_html__( 'State', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_country', esc_html__( 'Country', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_postalcode', esc_html__( 'Postal Code', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_phone', esc_html__( 'Phone', 'my-content-management' ), '', 'tel' ),
			array( '_fax', esc_html__( 'Fax', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_business', esc_html__( 'Business Name', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_email', esc_html__( 'Contact Email', 'my-content-management' ), '', 'email' ),
		),
		esc_html__( 'Quotation Info', 'my-content-management' )       => array(
			array( '_url', esc_html__( 'URL', 'my-content-management' ), '', 'url' ),
			array( '_title', esc_html__( 'Title', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_location', esc_html__( 'Location', 'my-content-management' ), '', 'mcm_text_field' ),
		),
		esc_html__( 'Testimonial Info', 'my-content-management' )     => array(
			array( '_url', esc_html__( 'URL', 'my-content-management' ), '', 'url' ),
			array( '_title', esc_html__( 'Title', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_location', esc_html__( 'Location', 'my-content-management' ), '', 'mcm_text_field' ),
		),
		esc_html__( 'Portfolio Info', 'my-content-management' )       => array(
			array( '_medium', esc_html__( 'Medium', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_width', esc_html__( 'Width', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_height', esc_html__( 'Height', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_depth', esc_html__( 'Depth', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_price', esc_html__( 'Price', 'my-content-management' ), '', 'mcm_text_field' ),
			array( '_year', esc_html__( 'Year', 'my-content-management' ), '', 'mcm_text_field' ),
		),
		esc_html__( 'Resource Info', 'my-content-management' )        => array(
			array( '_authors', esc_html__( 'Additional Authors', 'my-content-management' ), '', 'mcm_text_field', 'true' ),
			array( '_licensing', esc_html__( 'License Terms', 'my-content-management' ), '', 'mcm_text_area' ),
			array( '_show', esc_html__( 'Show on', 'my-content-management' ), 'This is a label for advanced use in themes', 'mcm_text_field' ),
		),
	);

	// Default extra field sets.
	$vars['mcm_extras'] = array(
		esc_html__( 'Personal Information', 'my-content-management' ) => array( 'mcm_people', 'side' ),
		esc_html__( 'Location Info', 'my-content-management' )        => array( 'mcm_locations', 'side' ),
		esc_html__( 'Testimonial Info', 'my-content-management' )     => array( 'mcm_testimonials', 'side' ),
		esc_html__( 'Quotation Info', 'my-content-management' )       => array( 'mcm_quotes', 'side' ),
		esc_html__( 'Portfolio Info', 'my-content-management' )       => array( 'mcm_portfolio', 'side' ),
		esc_html__( 'Resource Info', 'my-content-management' )        => array( 'mcm_resources', 'side' ),
	);

	if ( $global_key && isset( $vars[ $global_key ] ) ) {
		return $vars[ $global_key ];
	}

	return $vars;
}
