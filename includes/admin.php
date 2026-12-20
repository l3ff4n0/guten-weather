<?php
/**
 * Admin settings and API help page.
 *
 * @package cloud-weather
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register admin menu pages.
 */
function cloud_weather_menu() {
	add_menu_page(
		__( 'Cloud Weather Options', 'cloud-weather' ),
		__( 'Cloud Weather', 'cloud-weather' ),
		'manage_options',
		'cloud_weather_options',
		'cloud_weather_options_page',
		'dashicons-cloud'
	);

	add_submenu_page(
		'cloud_weather_options',
		__( 'Cloud Weather API', 'cloud-weather' ),
		__( 'Cloud Weather API', 'cloud-weather' ),
		'manage_options',
		'cloud_weather_api_documentation',
		'cloud_weather_api_documentation'
	);
}
add_action( 'admin_menu', 'cloud_weather_menu' );

/**
 * Register plugin settings.
 */
function cloud_weather_options_settings() {
	register_setting(
		'cloud-weather-settings-group',
		'weather_api_key',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'cloud_weather_sanitize_api_key',
			'default'           => '',
		)
	);
}
add_action( 'admin_init', 'cloud_weather_options_settings' );

/**
 * API key settings page.
 */
function cloud_weather_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'Cloud Weather', 'cloud-weather' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'cloud-weather-settings-group' ); ?>
			<?php do_settings_sections( 'cloud-weather-settings-group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="weather_api_key"><?php echo esc_html__( 'Weather API Key', 'cloud-weather' ); ?></label>
					</th>
					<td>
						<input
							type="text"
							id="weather_api_key"
							name="weather_api_key"
							value="<?php echo esc_attr( get_option( 'weather_api_key', '' ) ); ?>"
							size="50"
							autocomplete="off"
						/>
						<p class="description">
							<?php echo esc_html__( 'Your key is stored on the server and is never exposed to site visitors.', 'cloud-weather' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Short setup / API help page (replaces embedded marketing HTML).
 */
function cloud_weather_api_documentation() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap cloud-weather-api-help">
		<h1><?php echo esc_html__( 'Cloud Weather API setup', 'cloud-weather' ); ?></h1>
		<p>
			<?php echo esc_html__( 'This plugin uses WeatherAPI.com to load current conditions and forecasts for the Cloud Weather block.', 'cloud-weather' ); ?>
		</p>
		<ol>
			<li>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: WeatherAPI signup URL */
						__( 'Create a free account at %s and copy your API key.', 'cloud-weather' ),
						'<a href="https://www.weatherapi.com/signup.aspx" target="_blank" rel="noopener noreferrer">weatherapi.com</a>'
					),
					array(
						'a' => array(
							'href'   => true,
							'target' => true,
							'rel'    => true,
						),
					)
				);
				?>
			</li>
			<li><?php echo esc_html__( 'Paste the key on the Cloud Weather settings page.', 'cloud-weather' ); ?></li>
			<li><?php echo esc_html__( 'Insert the Cloud Weather block, select a country and city, and choose current or forecast mode.', 'cloud-weather' ); ?></li>
		</ol>
		<p>
			<a class="button button-primary" href="https://www.weatherapi.com/docs/" target="_blank" rel="noopener noreferrer">
				<?php echo esc_html__( 'Open WeatherAPI documentation', 'cloud-weather' ); ?>
			</a>
		</p>
		<p class="description">
			<?php echo esc_html__( 'Free plans typically allow current weather and a short forecast window. Higher plans unlock more forecast days.', 'cloud-weather' ); ?>
		</p>
	</div>
	<?php
}

/**
 * Enqueue admin CSS only on plugin screens.
 *
 * @param string $hook_suffix Current admin page hook.
 */
function cloud_weather_plugin_admin_assets( $hook_suffix ) {
	$allowed = array(
		'toplevel_page_cloud_weather_options',
		'cloud-weather_page_cloud_weather_api_documentation',
	);

	if ( ! in_array( $hook_suffix, $allowed, true ) ) {
		return;
	}

	wp_enqueue_style(
		'cloud-weather-admin',
		CLOUD_WEATHER_PLUGIN_URL . 'admin/admin.css',
		array(),
		CLOUD_WEATHER_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'cloud_weather_plugin_admin_assets' );
