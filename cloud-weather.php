<?php
/**
 * Plugin Name:       Cloud Weather
 * Description:       This is a gutenberg weather block to display weather and forecast
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Version:           0.4.1
 * Author:            Stefano Frasson Pianizzola
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cloud-weather
 * Domain Path:       /languages
 *
 * @package           cloud-weather
 */

defined( 'ABSPATH' ) || exit;

define( 'CLOUD_WEATHER_VERSION', '0.4.1' );
define( 'CLOUD_WEATHER_PLUGIN_FILE', __FILE__ );
define( 'CLOUD_WEATHER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CLOUD_WEATHER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CLOUD_WEATHER_PLUGIN_DIR . 'includes/api.php';
require_once CLOUD_WEATHER_PLUGIN_DIR . 'includes/render.php';
require_once CLOUD_WEATHER_PLUGIN_DIR . 'includes/admin.php';

/**
 * Registers the block using metadata from block.json.
 */
function cloud_weather_block_init() {
	register_block_type(
		CLOUD_WEATHER_PLUGIN_DIR,
		array(
			'render_callback' => 'cloud_weather_block_render_callback',
		)
	);

	cloud_weather_localize_editor_data();
}
add_action( 'init', 'cloud_weather_block_init' );

/**
 * Expose curated location dataset URLs to the block editor script.
 */
function cloud_weather_localize_editor_data() {
	$handle = 'cloud-weather-cloud-weather-editor-script';

	if ( ! wp_script_is( $handle, 'registered' ) ) {
		return;
	}

	wp_localize_script(
		$handle,
		'CloudWeatherData',
		array(
			'countriesUrl' => add_query_arg(
				'ver',
				CLOUD_WEATHER_VERSION,
				CLOUD_WEATHER_PLUGIN_URL . 'data/countries.json'
			),
			'citiesUrl'    => add_query_arg(
				'ver',
				CLOUD_WEATHER_VERSION,
				CLOUD_WEATHER_PLUGIN_URL . 'data/cities.json'
			),
		)
	);
}

/**
 * Load plugin translations.
 */
function cloud_weather_load_textdomain() {
	load_plugin_textdomain(
		'cloud-weather',
		false,
		dirname( plugin_basename( CLOUD_WEATHER_PLUGIN_FILE ) ) . '/languages'
	);
}
add_action( 'init', 'cloud_weather_load_textdomain' );

/**
 * Enqueue Poppins via wp_enqueue_style (avoids render-blocking CSS @import).
 */
function cloud_weather_enqueue_fonts() {
	wp_enqueue_style(
		'cloud-weather-fonts',
		'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
		array(),
		null
	);
}
add_action( 'enqueue_block_editor_assets', 'cloud_weather_enqueue_fonts' );
add_action( 'wp_enqueue_scripts', 'cloud_weather_maybe_enqueue_fonts' );

/**
 * Load fonts on the front only when the block is present.
 */
function cloud_weather_maybe_enqueue_fonts() {
	if ( ! is_singular() || ! has_block( 'cloud-weather/cloud-weather' ) ) {
		return;
	}
	cloud_weather_enqueue_fonts();
}
