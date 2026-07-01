<?php
/**
 * Plugin Name:       Etymolt Brand Check
 * Plugin URI:        https://www.etymolt.com/
 * Description:       Brand name verification with cryptographically signed verdicts. Adds a shortcode, a Gutenberg block, and an admin tool that call the Etymolt API and render color-coded verdict cards (PROCEED / PROCEED_STRATEGIC / ABANDON).
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Etymolt
 * Author URI:        https://www.etymolt.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       etymolt-brand-check
 * Domain Path:       /languages
 *
 * @package Etymolt_Brand_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ETYMOLT_BC_VERSION', '0.1.0' );
define( 'ETYMOLT_BC_PLUGIN_FILE', __FILE__ );
define( 'ETYMOLT_BC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ETYMOLT_BC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ETYMOLT_BC_API_BASE', 'https://api.etymolt.com' );
define( 'ETYMOLT_BC_VERIFY_URL', 'https://www.etymolt.com/verify' );
define( 'ETYMOLT_BC_OPTION_KEY', 'etymolt_api_key' );

require_once ETYMOLT_BC_PLUGIN_DIR . 'includes/class-etymolt-api-client.php';
require_once ETYMOLT_BC_PLUGIN_DIR . 'includes/class-etymolt-renderer.php';

/**
 * Enqueue frontend + editor styles for the verdict card.
 */
function etymolt_bc_enqueue_frontend_styles() {
	wp_register_style(
		'etymolt-brand-check',
		ETYMOLT_BC_PLUGIN_URL . 'blocks/brand-check/style.css',
		array(),
		ETYMOLT_BC_VERSION
	);
	wp_enqueue_style( 'etymolt-brand-check' );
}
add_action( 'wp_enqueue_scripts', 'etymolt_bc_enqueue_frontend_styles' );

/**
 * Enqueue admin styles for Settings + Tools pages.
 *
 * @param string $hook Current admin page hook.
 */
function etymolt_bc_enqueue_admin_styles( $hook ) {
	if ( ! in_array( $hook, array( 'settings_page_etymolt-brand-check', 'tools_page_etymolt-brand-check-tool' ), true ) ) {
		return;
	}
	wp_enqueue_style(
		'etymolt-brand-check-admin',
		ETYMOLT_BC_PLUGIN_URL . 'assets/css/admin.css',
		array(),
		ETYMOLT_BC_VERSION
	);
	wp_enqueue_style(
		'etymolt-brand-check',
		ETYMOLT_BC_PLUGIN_URL . 'blocks/brand-check/style.css',
		array(),
		ETYMOLT_BC_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'etymolt_bc_enqueue_admin_styles' );

/* -------------------------------------------------------------------------
 * Settings page (Settings -> Etymolt Brand Check)
 * ------------------------------------------------------------------------- */

/**
 * Register the Settings menu entry.
 */
function etymolt_bc_register_settings_page() {
	add_options_page(
		__( 'Etymolt Brand Check', 'etymolt-brand-check' ),
		__( 'Etymolt Brand Check', 'etymolt-brand-check' ),
		'manage_options',
		'etymolt-brand-check',
		'etymolt_bc_render_settings_page'
	);
}
add_action( 'admin_menu', 'etymolt_bc_register_settings_page' );

/**
 * Register the API key setting with a sanitize callback.
 */
function etymolt_bc_register_settings() {
	register_setting(
		'etymolt_bc_settings',
		ETYMOLT_BC_OPTION_KEY,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'etymolt_bc_sanitize_api_key',
			'default'           => '',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'etymolt_bc_register_settings' );

/**
 * Sanitize the API key value.
 *
 * @param string $value Raw value from the form.
 * @return string Sanitized key.
 */
function etymolt_bc_sanitize_api_key( $value ) {
	$value = is_string( $value ) ? trim( $value ) : '';
	// API keys are alphanumeric with underscores/dashes; strip anything else.
	$value = preg_replace( '/[^A-Za-z0-9_\-\.]/', '', $value );
	return (string) $value;
}

/**
 * Render the Settings page.
 */
function etymolt_bc_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$api_key = (string) get_option( ETYMOLT_BC_OPTION_KEY, '' );
	$masked  = '';
	if ( '' !== $api_key ) {
		$len    = strlen( $api_key );
		$masked = $len > 8 ? substr( $api_key, 0, 4 ) . str_repeat( '*', max( 0, $len - 8 ) ) . substr( $api_key, -4 ) : str_repeat( '*', $len );
	}
	?>
	<div class="wrap etymolt-bc-wrap">
		<h1><?php echo esc_html__( 'Etymolt Brand Check', 'etymolt-brand-check' ); ?></h1>
		<p class="description">
			<?php echo esc_html__( 'Store your Etymolt API key. It is used server-side only and never sent to the browser.', 'etymolt-brand-check' ); ?>
		</p>

		<form method="post" action="options.php" class="etymolt-bc-form">
			<?php settings_fields( 'etymolt_bc_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="etymolt_api_key"><?php echo esc_html__( 'Etymolt API key', 'etymolt-brand-check' ); ?></label>
					</th>
					<td>
						<input
							type="password"
							id="etymolt_api_key"
							name="<?php echo esc_attr( ETYMOLT_BC_OPTION_KEY ); ?>"
							value="<?php echo esc_attr( $api_key ); ?>"
							class="regular-text"
							autocomplete="off"
							spellcheck="false"
						/>
						<?php if ( '' !== $masked ) : ?>
							<p class="description">
								<?php
								/* translators: %s: masked API key */
								echo esc_html( sprintf( __( 'Current key: %s', 'etymolt-brand-check' ), $masked ) );
								?>
							</p>
						<?php endif; ?>
						<p class="description">
							<?php
							printf(
								/* translators: %s: URL to the Etymolt dashboard */
								esc_html__( 'Get an API key from %s.', 'etymolt-brand-check' ),
								'<a href="' . esc_url( 'https://www.etymolt.com/dashboard' ) . '" target="_blank" rel="noopener noreferrer">www.etymolt.com/dashboard</a>'
							);
							?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Save API key', 'etymolt-brand-check' ) ); ?>
		</form>

		<h2><?php echo esc_html__( 'Usage', 'etymolt-brand-check' ); ?></h2>
		<p><?php echo esc_html__( 'Add a verdict card anywhere with the shortcode:', 'etymolt-brand-check' ); ?></p>
		<pre class="etymolt-bc-code">[etymolt_check name="Acme" goods="tea and coffee" classes="30,35"]</pre>
		<p>
			<?php echo esc_html__( 'Or insert the "Etymolt Brand Check" block in the editor. Test names privately at Tools -> Etymolt Brand Check.', 'etymolt-brand-check' ); ?>
		</p>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Admin tool page (Tools -> Etymolt Brand Check)
 * ------------------------------------------------------------------------- */

/**
 * Register the Tools menu entry.
 */
function etymolt_bc_register_tool_page() {
	add_management_page(
		__( 'Etymolt Brand Check', 'etymolt-brand-check' ),
		__( 'Etymolt Brand Check', 'etymolt-brand-check' ),
		'manage_options',
		'etymolt-brand-check-tool',
		'etymolt_bc_render_tool_page'
	);
}
add_action( 'admin_menu', 'etymolt_bc_register_tool_page' );

/**
 * Render the Tools -> Etymolt Brand Check page.
 */
function etymolt_bc_render_tool_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$submitted = false;
	$name      = '';
	$goods     = '';
	$classes   = '';
	$rendered  = '';

	if ( isset( $_POST['etymolt_bc_tool_nonce'] ) ) {
		$nonce = isset( $_POST['etymolt_bc_tool_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['etymolt_bc_tool_nonce'] ) ) : '';
		if ( wp_verify_nonce( $nonce, 'etymolt_bc_tool_submit' ) ) {
			$name      = isset( $_POST['etymolt_bc_name'] ) ? sanitize_text_field( wp_unslash( $_POST['etymolt_bc_name'] ) ) : '';
			$goods     = isset( $_POST['etymolt_bc_goods'] ) ? sanitize_text_field( wp_unslash( $_POST['etymolt_bc_goods'] ) ) : '';
			$classes   = isset( $_POST['etymolt_bc_classes'] ) ? sanitize_text_field( wp_unslash( $_POST['etymolt_bc_classes'] ) ) : '';
			$submitted = true;

			if ( '' !== $name ) {
				$rendered = etymolt_bc_render_check(
					array(
						'name'    => $name,
						'goods'   => $goods,
						'classes' => $classes,
					)
				);
			}
		}
	}
	?>
	<div class="wrap etymolt-bc-wrap">
		<h1><?php echo esc_html__( 'Etymolt Brand Check', 'etymolt-brand-check' ); ?></h1>
		<p class="description">
			<?php echo esc_html__( 'Test names privately without publishing. Uses the same server-side pipeline as the shortcode and block.', 'etymolt-brand-check' ); ?>
		</p>

		<form method="post" class="etymolt-bc-form">
			<?php wp_nonce_field( 'etymolt_bc_tool_submit', 'etymolt_bc_tool_nonce' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="etymolt_bc_name"><?php echo esc_html__( 'Name', 'etymolt-brand-check' ); ?></label></th>
					<td>
						<input type="text" id="etymolt_bc_name" name="etymolt_bc_name" value="<?php echo esc_attr( $name ); ?>" class="regular-text" required />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="etymolt_bc_goods"><?php echo esc_html__( 'Goods / services (optional)', 'etymolt-brand-check' ); ?></label></th>
					<td>
						<input type="text" id="etymolt_bc_goods" name="etymolt_bc_goods" value="<?php echo esc_attr( $goods ); ?>" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="etymolt_bc_classes"><?php echo esc_html__( 'Nice classes (optional, comma-separated)', 'etymolt-brand-check' ); ?></label></th>
					<td>
						<input type="text" id="etymolt_bc_classes" name="etymolt_bc_classes" value="<?php echo esc_attr( $classes ); ?>" class="regular-text" placeholder="9, 42" />
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Check', 'etymolt-brand-check' ) ); ?>
		</form>

		<?php if ( $submitted && '' !== $rendered ) : ?>
			<h2><?php echo esc_html__( 'Result', 'etymolt-brand-check' ); ?></h2>
			<div class="etymolt-bc-tool-result">
				<?php echo $rendered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer emits only pre-escaped HTML. ?>
			</div>
		<?php elseif ( $submitted && '' === $name ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html__( 'Please enter a name.', 'etymolt-brand-check' ); ?></p></div>
		<?php endif; ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Shortcode
 * ------------------------------------------------------------------------- */

/**
 * [etymolt_check name="..." goods="..." classes="9,42"] shortcode.
 *
 * @param array $atts Shortcode attributes.
 * @return string Rendered HTML.
 */
function etymolt_bc_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'name'    => '',
			'goods'   => '',
			'classes' => '',
		),
		$atts,
		'etymolt_check'
	);
	return etymolt_bc_render_check( $atts );
}
add_shortcode( 'etymolt_check', 'etymolt_bc_shortcode' );

/**
 * Central rendering path used by the shortcode, the Gutenberg block (server render),
 * and the admin tool.
 *
 * @param array $atts { name, goods, classes }
 * @return string Rendered HTML (pre-escaped).
 */
function etymolt_bc_render_check( $atts ) {
	$name    = isset( $atts['name'] ) ? (string) $atts['name'] : '';
	$goods   = isset( $atts['goods'] ) ? (string) $atts['goods'] : '';
	$classes = isset( $atts['classes'] ) ? (string) $atts['classes'] : '';

	$name    = trim( $name );
	$goods   = trim( $goods );
	$classes = trim( $classes );

	if ( '' === $name ) {
		return Etymolt_Renderer::render_error(
			__( 'Missing required attribute: name.', 'etymolt-brand-check' )
		);
	}

	$api_key = (string) get_option( ETYMOLT_BC_OPTION_KEY, '' );
	if ( '' === $api_key ) {
		return Etymolt_Renderer::render_error(
			__( 'Etymolt API key is not configured. Add it under Settings -> Etymolt Brand Check.', 'etymolt-brand-check' )
		);
	}

	$nice_classes = etymolt_bc_parse_classes( $classes );

	$payload = array( 'name' => $name );
	if ( '' !== $goods ) {
		$payload['goods'] = $goods;
	}
	if ( ! empty( $nice_classes ) ) {
		$payload['nice_classes'] = $nice_classes;
	}

	$client   = new Etymolt_API_Client( $api_key );
	$response = $client->verify( $payload );

	if ( is_wp_error( $response ) ) {
		return Etymolt_Renderer::render_error(
			$response->get_error_message()
		);
	}

	return Etymolt_Renderer::render_verdict( $response );
}

/**
 * Parse a Nice-class attribute like "9, 42" or "9,42,35" into an int array.
 *
 * @param string $raw Raw attribute value.
 * @return int[]     Normalized list of Nice classes (1-45).
 */
function etymolt_bc_parse_classes( $raw ) {
	if ( '' === $raw ) {
		return array();
	}
	$parts = preg_split( '/[,\s]+/', $raw, -1, PREG_SPLIT_NO_EMPTY );
	$out   = array();
	if ( ! is_array( $parts ) ) {
		return array();
	}
	foreach ( $parts as $p ) {
		$n = intval( $p, 10 );
		if ( $n >= 1 && $n <= 45 ) {
			$out[] = $n;
		}
	}
	return array_values( array_unique( $out ) );
}

/* -------------------------------------------------------------------------
 * Gutenberg block registration
 * ------------------------------------------------------------------------- */

/**
 * Register the Gutenberg block via block.json.
 */
function etymolt_bc_register_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	register_block_type(
		ETYMOLT_BC_PLUGIN_DIR . 'blocks/brand-check',
		array(
			'render_callback' => 'etymolt_bc_render_block',
		)
	);
}
add_action( 'init', 'etymolt_bc_register_block' );

/**
 * Server-side render callback for the block. Reuses the shortcode pipeline.
 *
 * @param array $attributes Block attributes ({name, goods, classes}).
 * @return string Rendered HTML.
 */
function etymolt_bc_render_block( $attributes ) {
	$atts = array(
		'name'    => isset( $attributes['name'] ) ? (string) $attributes['name'] : '',
		'goods'   => isset( $attributes['goods'] ) ? (string) $attributes['goods'] : '',
		'classes' => isset( $attributes['classes'] ) ? (string) $attributes['classes'] : '',
	);
	return etymolt_bc_render_check( $atts );
}

/**
 * Plugin uninstall hook is defined in uninstall.php.
 */
