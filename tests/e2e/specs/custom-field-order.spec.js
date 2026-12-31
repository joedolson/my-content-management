const { execFileSync } = require( 'child_process' );
const { randomUUID } = require( 'crypto' );
const path = require( 'path' );
const { test, expect } = require( '@playwright/test' );

const root = path.resolve( __dirname, '..', '..', '..' );
const wpEnv = path.join( root, 'node_modules', '@wordpress', 'env', 'bin', 'wp-env' );
const fieldsetUrl = '/wp-admin/options-general.php?page=mcm_custom_fields&mcm_fields_edit=Personal+Information';

function wpEval( php ) {
	return execFileSync( process.execPath, [ wpEnv, 'run', 'cli', 'wp', 'eval', php ], {
		cwd: root,
		encoding: 'utf8',
	} ).trim();
}

test( 'moving Title down persists the new field order', async ( { page } ) => {
	test.setTimeout( 120000 );
	const backupKey = `mcm_e2e_backup_${ randomUUID().replace( /-/g, '' ) }`;
	wpEval( `
		$options = get_option( 'mcm_options' );
		if ( ! is_array( $options ) || ! add_option( '${ backupKey }', $options, '', false ) ) {
			WP_CLI::error( 'Could not back up My Content Management settings.' );
		}
	` );

	try {
		wpEval( `
			$options = get_option( 'mcm_options' );
			$fields = mcm_globals( 'mcm_fields' );
			$extras = mcm_globals( 'mcm_extras' );
			$options['fields']['Personal Information'] = $fields['Personal Information'];
			$options['extras']['Personal Information'] = $extras['Personal Information'];
			update_option( 'mcm_options', $options );
		` );

		await page.goto( '/wp-login.php' );
		await page.locator( '#user_login' ).fill( process.env.WP_USERNAME || 'admin' );
		await page.locator( '#user_pass' ).fill( process.env.WP_PASSWORD || 'password' );
		await page.locator( '#wp-submit' ).click();
		await page.goto( fieldsetUrl );

		const labels = page.locator( '#mcm-settings tr:not(.clonedInput) input[name="mcm_field_label[]"]' );
		const initialOrder = [ 'Title', 'Subtitle', 'Business', 'Phone Number', 'E-mail' ];
		const expectedOrder = [ 'Subtitle', 'Title', 'Business', 'Phone Number', 'E-mail' ];
		await expect.poll( () => labels.evaluateAll( ( inputs ) => inputs.map( ( input ) => input.value ) ) ).toEqual( initialOrder );
		await page.locator( '#mcm-settings tr' )
			.filter( { has: page.locator( 'input[name="mcm_field_key[]"][value="_title"]' ) } )
			.locator( 'a.down' )
			.click();
		await expect.poll( () => labels.evaluateAll( ( inputs ) => inputs.map( ( input ) => input.value ) ) ).toEqual( expectedOrder );

		await page.getByRole( 'button', { name: 'Update Custom Fieldsets' } ).click();
		await expect( page.locator( '.notice' ) ).toContainText( 'You have updated the Personal Information group of custom fields.' );
		await page.goto( fieldsetUrl );
		await expect.poll( () => labels.evaluateAll( ( inputs ) => inputs.map( ( input ) => input.value ) ) ).toEqual( expectedOrder );
	} finally {
		wpEval( `
			$options = get_option( '${ backupKey }' );
			if ( ! is_array( $options ) ) {
				WP_CLI::error( 'Could not read the settings backup.' );
			}
			update_option( 'mcm_options', $options );
			if ( get_option( 'mcm_options' ) !== $options || ! delete_option( '${ backupKey }' ) ) {
				WP_CLI::error( 'Could not restore My Content Management settings.' );
			}
		` );
	}
} );
