<?php
/**
 * Tests for custom field rendering.
 *
 * @package My_Content_Management
 */

/**
 * Verify that field renderers print their HTML.
 */
class MCM_Field_Rendering_Test extends WP_UnitTestCase {
	/**
	 * Verify that custom field settings cannot be changed by users without the required capability.
	 */
	public function test_custom_field_settings_require_manage_options() {
		$user = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $user );

		$before = get_option( 'mcm_options' );
		$result = mcm_update_custom_fieldset(
			array(
				'mcm_new_fieldset'  => 'Test fieldset',
				'mcm_field_key'     => array( 'test_field' ),
				'mcm_field_label'   => array( 'Test field' ),
				'mcm_field_type'    => array( 'text' ),
				'mcm_field_options' => array( '' ),
			)
		);

		$this->assertSame( 'You do not have permission to update custom fields.', $result );
		$this->assertSame( $before, get_option( 'mcm_options' ) );
	}

	/**
	 * Test individual field types.
	 *
	 * @dataProvider field_types
	 *
	 * @param string $type Field type.
	 * @param mixed  $settings Field description or choices.
	 * @param mixed  $value Saved value.
	 * @param string $expected Expected output.
	 */
	public function test_field_types_print_escaped_html( $type, $settings, $value, $expected ) {
		global $post;
		$post = self::factory()->post->create_and_get();
		update_post_meta( $post->ID, 'field', $value );

		ob_start();
		$result = mcm_field_html( array( 'field', 'Label <unsafe>', $settings, $type ) );
		$html   = ob_get_clean();

		$this->assertNull( $result );
		$this->assertStringContainsString( 'Label &lt;unsafe&gt;', $html );
		$normalized_html = str_replace(
			array( "selected='selected'", "checked='checked'" ),
			array( 'selected="selected"', 'checked="checked"' ),
			$html
		);
		$this->assertStringContainsString( $expected, $normalized_html );
		$this->assertStringNotContainsString( '<unsafe>', $html );
	}

	/**
	 * Provide field types and expected output.
	 *
	 * @return array
	 */
	public function field_types() {
		return array(
			array( 'text', 'Description', 'A & B', 'value="A &amp; B"' ),
			array( 'textarea', 'Description', 'A < B', 'A &lt; B</textarea>' ),
			array( 'select', array( 'First', 'Second' ), 'second', 'selected="selected"' ),
			array( 'checkbox', '', 'true', 'checked="checked"' ),
			array( 'checkboxes', array( 'First', 'Second' ), array( 'second' ), 'checked="checked"' ),
			array( 'upload', 'Description', 'https://example.org/a.pdf', 'href="https://example.org/a.pdf"' ),
			array( 'chooser', '<b>Description</b>', '', 'Choose Media' ),
		);
	}

	/**
	 * Repeatable values remain usable as deletion values.
	 */
	public function test_repeatable_fields_print_deletion_values_without_double_escaping() {
		global $post;
		$post = self::factory()->post->create_and_get();
		add_post_meta( $post->ID, 'field', 'A & B' );

		foreach ( array( 'text', 'textarea' ) as $type ) {
			ob_start();
			mcm_field_html( array( 'field', 'Label', 'Description', $type, 'true' ) );
			$html = ob_get_clean();

			$this->assertStringContainsString( 'name="mcm_delete[field][]" value="A &amp; B"', $html );
			$this->assertStringNotContainsString( '&amp;amp;', $html );
		}
	}

	/**
	 * Repeatable media fields show existing items.
	 */
	public function test_repeatable_upload_and_chooser_print_existing_items() {
		global $post;
		$post = self::factory()->post->create_and_get();
		add_post_meta( $post->ID, 'upload', 'https://example.org/file.pdf' );
		$attachment = self::factory()->attachment->create_object(
			'image.jpg',
			$post->ID,
			array( 'post_mime_type' => 'image/jpeg' )
		);
		add_post_meta( $post->ID, 'media', $attachment );

		ob_start();
		mcm_field_html( array( 'upload', 'Files', '', 'upload', 'true' ) );
		$upload = ob_get_clean();
		ob_start();
		mcm_field_html( array( 'media', 'Media', '', 'chooser', 'true' ) );
		$chooser = ob_get_clean();

		$this->assertStringContainsString( 'name="mcm_delete[upload][]" value="https://example.org/file.pdf"', $upload );
		$this->assertStringContainsString( 'name="mcm_delete[media][]" value="' . $attachment . '"', $chooser );
		$this->assertStringContainsString( 'Add Media', $chooser );
	}

	/**
	 * Single media fields retain the selected attachment ID.
	 */
	public function test_single_chooser_prints_selected_attachment() {
		global $post;
		$post       = self::factory()->post->create_and_get();
		$attachment = self::factory()->attachment->create_object(
			'image.jpg',
			$post->ID,
			array( 'post_mime_type' => 'image/jpeg' )
		);
		update_post_meta( $post->ID, 'media', $attachment );

		ob_start();
		mcm_field_html( array( 'media', 'Media', '', 'chooser' ) );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'name="media" value="' . $attachment . '"', $html );
		$this->assertStringContainsString( 'id="del-media" name="mcm_delete[media][]"', $html );
		$this->assertStringContainsString( 'Change Media', $html );
	}

	/**
	 * Relationship fields show related post and user names.
	 */
	public function test_relation_fields_print_escaped_related_labels() {
		global $post;
		$post    = self::factory()->post->create_and_get();
		$related = self::factory()->post->create( array( 'post_title' => 'Related & title' ) );
		$user    = self::factory()->user->create( array( 'user_login' => 'related-user' ) );
		update_post_meta( $post->ID, 'related_post', $related );
		update_post_meta( $post->ID, 'related_user', $user );

		ob_start();
		mcm_field_html( array( 'related_post', 'Post', 'post', 'post-relation' ) );
		$post_html = ob_get_clean();
		ob_start();
		mcm_field_html( array( 'related_user', 'User', 'subscriber', 'user-relation' ) );
		$user_html = ob_get_clean();

		$this->assertStringContainsString( '(Related &amp; title)', $post_html );
		$this->assertStringContainsString( 'data-value="post"', $post_html );
		$this->assertStringContainsString( '(related-user)', $user_html );
		$this->assertStringContainsString( 'data-value="subscriber"', $user_html );
	}
}
