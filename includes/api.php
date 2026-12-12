<?php
/**
 * WeatherAPI helpers: sanitization, fetching, and caching.
 *
 * @package cloud-weather
 */

defined( 'ABSPATH' ) || exit;

/**
 * Allowed WeatherAPI language codes.
 *
 * @return string[]
 */
function cloud_weather_allowed_languages() {
	return array(
		'ar', 'bn', 'bg', 'zh', 'zh_tw', 'cs', 'da', 'nl', 'fi', 'fr', 'de', 'el',
		'hi', 'hu', 'it', 'ja', 'jv', 'ko', 'zh_cmn', 'mr', 'pl', 'pt', 'pa', 'ro',
		'ru', 'sr', 'si', 'sk', 'es', 'sv', 'ta', 'te', 'tr', 'uk', 'ur', 'vi',
		'zh_wuu', 'zh_hsn', 'zh_yue', 'zu',
	);
}

/**
 * Sanitize the stored WeatherAPI key.
 *
 * @param mixed $value Raw option value.
 * @return string
 */
function cloud_weather_sanitize_api_key( $value ) {
	return sanitize_text_field( (string) $value );
}

/**
 * Sanitize a CSS color for inline styles (hex or named allowlist).
 *
 * @param mixed  $color   Raw color.
 * @param string $default Fallback.
 * @return string
 */
function cloud_weather_sanitize_color( $color, $default = '#ffffff' ) {
	$color = is_string( $color ) ? trim( $color ) : '';

	$hex = sanitize_hex_color( $color );
	if ( $hex ) {
		return $hex;
	}

	// Short hex (#fff) — sanitize_hex_color requires 3 or 6 after # in modern WP.
	if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color ) ) {
		return strtolower( $color );
	}

	$allowed_names = array( 'transparent', 'inherit', 'currentcolor', 'white', 'black' );
	$lower         = strtolower( $color );
	if ( in_array( $lower, $allowed_names, true ) ) {
		return $lower;
	}

	return $default;
}

/**
 * Parse a latitude or longitude attribute into a float, or null if invalid.
 *
 * @param mixed $value Raw attribute.
 * @param float $min   Inclusive minimum.
 * @param float $max   Inclusive maximum.
 * @return float|null
 */
function cloud_weather_parse_coordinate( $value, $min, $max ) {
	if ( ! is_numeric( $value ) ) {
		return null;
	}

	$coordinate = (float) $value;
	if ( $coordinate < $min || $coordinate > $max ) {
		return null;
	}

	return $coordinate;
}

/**
 * Build the WeatherAPI `q` parameter from normalized attributes.
 *
 * Prefers lat,lon when both coordinates are valid; falls back to city name.
 *
 * @param array $normalized Normalized attributes.
 * @return string
 */
function cloud_weather_build_query_location( $normalized ) {
	if ( null !== $normalized['latitude'] && null !== $normalized['longitude'] ) {
		// Locale-safe decimals (avoid comma separators under non-C locales).
		return sprintf(
			'%.6F,%.6F',
			(float) $normalized['latitude'],
			(float) $normalized['longitude']
		);
	}

	return $normalized['city'];
}

/**
 * Whether the block has a usable location (coordinates or city name).
 *
 * @param array $normalized Normalized attributes.
 * @return bool
 */
function cloud_weather_has_location( $normalized ) {
	return '' !== cloud_weather_build_query_location( $normalized );
}

/**
 * Normalize and validate block attributes used for API / render.
 *
 * @param array $attributes Raw block attributes.
 * @return array{
 *   city: string,
 *   country: string,
 *   latitude: float|null,
 *   longitude: float|null,
 *   weather_type: string,
 *   number_days: int,
 *   language: string,
 *   layout: string,
 *   border_radius: int,
 *   bg_color: string,
 *   text_color: string
 * }
 */
function cloud_weather_normalize_attributes( $attributes ) {
	$attributes = is_array( $attributes ) ? $attributes : array();

	$city = isset( $attributes['city'] ) ? sanitize_text_field( $attributes['city'] ) : '';
	if ( in_array( strtolower( $city ), array( '', 'city name' ), true ) ) {
		$city = '';
	}

	$country = isset( $attributes['country'] ) ? strtoupper( sanitize_key( $attributes['country'] ) ) : '';
	if ( ! preg_match( '/^[A-Z]{2}$/', $country ) ) {
		$country = '';
	}

	$latitude  = cloud_weather_parse_coordinate( $attributes['latitude'] ?? null, -90.0, 90.0 );
	$longitude = cloud_weather_parse_coordinate( $attributes['longitude'] ?? null, -180.0, 180.0 );
	if ( null === $latitude || null === $longitude ) {
		$latitude  = null;
		$longitude = null;
	}

	$weather_type = isset( $attributes['weatherType'] ) ? sanitize_key( $attributes['weatherType'] ) : 'current';
	if ( ! in_array( $weather_type, array( 'current', 'forecast' ), true ) ) {
		$weather_type = 'current';
	}

	$number_days = isset( $attributes['numberDays'] ) ? (int) $attributes['numberDays'] : 1;
	// Free WeatherAPI plan supports up to 3 forecast days.
	$number_days = max( 1, min( 3, $number_days ) );

	$language = isset( $attributes['languageData'] ) ? sanitize_text_field( $attributes['languageData'] ) : '';
	if ( ! in_array( $language, cloud_weather_allowed_languages(), true ) ) {
		$language = '';
	}

	$layout = isset( $attributes['layoutModel'] ) ? sanitize_key( $attributes['layoutModel'] ) : 'static_icons';
	if ( ! in_array( $layout, array( 'static_icons', 'animated_icons' ), true ) ) {
		$layout = 'static_icons';
	}

	$border_radius = isset( $attributes['borderRadius'] ) ? (int) $attributes['borderRadius'] : 0;
	$border_radius = max( 0, min( 30, $border_radius ) );

	return array(
		'city'          => $city,
		'country'       => $country,
		'latitude'      => $latitude,
		'longitude'     => $longitude,
		'weather_type'  => $weather_type,
		'number_days'   => $number_days,
		'language'      => $language,
		'layout'        => $layout,
		'border_radius' => $border_radius,
		'bg_color'      => cloud_weather_sanitize_color( $attributes['WidgetBgColor'] ?? '#ffffff', '#ffffff' ),
		'text_color'    => cloud_weather_sanitize_color( $attributes['WidgetColor'] ?? '#000000', '#000000' ),
	);
}

/**
 * Build a transient key for a weather request.
 *
 * @param array  $normalized Normalized attributes.
 * @param string $api_key    API key (hashed into key).
 * @return string
 */
function cloud_weather_cache_key( $normalized, $api_key ) {
	$parts = array(
		cloud_weather_build_query_location( $normalized ),
		$normalized['country'],
		$normalized['weather_type'],
		(string) $normalized['number_days'],
		$normalized['language'],
		substr( md5( $api_key ), 0, 8 ),
	);
	return 'cw_wx_' . md5( implode( '|', $parts ) );
}

/**
 * Ensure remote weather icon URLs use HTTPS and stay on WeatherAPI CDN when possible.
 *
 * @param string $icon Protocol-relative or absolute icon URL from the API.
 * @return string
 */
function cloud_weather_normalize_remote_icon_url( $icon ) {
	$icon = is_string( $icon ) ? trim( $icon ) : '';
	if ( '' === $icon ) {
		return '';
	}

	if ( 0 === strpos( $icon, '//' ) ) {
		$icon = 'https:' . $icon;
	} elseif ( 0 === strpos( $icon, 'http://' ) ) {
		$icon = 'https://' . substr( $icon, 7 );
	} elseif ( ! preg_match( '~^https?://~i', $icon ) ) {
		$icon = 'https://' . ltrim( $icon, '/' );
	}

	$host = wp_parse_url( $icon, PHP_URL_HOST );
	if ( ! $host || ! preg_match( '/(^|\.)weatherapi\.com$/i', $host ) ) {
		return '';
	}

	return esc_url_raw( $icon );
}

/**
 * Resolve icon URL for static CDN or local animated SVG.
 *
 * @param string $icon_from_api Icon field from WeatherAPI.
 * @param string $layout        static_icons|animated_icons.
 * @return string
 */
function cloud_weather_resolve_icon_url( $icon_from_api, $layout ) {
	$remote = cloud_weather_normalize_remote_icon_url( $icon_from_api );
	if ( 'animated_icons' !== $layout ) {
		return $remote;
	}

	$path = wp_parse_url( $remote, PHP_URL_PATH );
	if ( ! is_string( $path ) || '' === $path ) {
		return $remote;
	}

	$parts = array_values( array_filter( explode( '/', $path ) ) );
	$count = count( $parts );
	if ( $count < 2 ) {
		return $remote;
	}

	$day_night = $parts[ $count - 2 ];
	$file      = $parts[ $count - 1 ];

	if ( ! in_array( $day_night, array( 'day', 'night' ), true ) ) {
		return $remote;
	}

	if ( ! preg_match( '/^\d+\.png$/i', $file ) ) {
		return $remote;
	}

	$svg_file = str_ireplace( '.png', '.svg', $file );
	$relative = 'animated-icons/' . $day_night . '/' . $svg_file;
	$absolute = CLOUD_WEATHER_PLUGIN_DIR . $relative;

	if ( ! file_exists( $absolute ) ) {
		return $remote;
	}

	return CLOUD_WEATHER_PLUGIN_URL . $relative;
}

/**
 * Map a WeatherAPI error code to a user-facing message.
 *
 * @param int    $code            WeatherAPI error code.
 * @param string $fallback_message Sanitized API message fallback.
 * @return string
 */
function cloud_weather_map_api_error_message( $code, $fallback_message = '' ) {
	$code = (int) $code;

	switch ( $code ) {
		case 1002:
		case 2006:
			return __( 'The Weather API key is missing or invalid. Check Cloud Weather settings.', 'cloud-weather' );
		case 1003:
		case 1005:
		case 1006:
			return __( 'No matching location was found. Try another city.', 'cloud-weather' );
		case 1008:
		case 2007:
		case 2008:
			return __( 'This request is not allowed on your WeatherAPI plan (for example too many forecast days).', 'cloud-weather' );
		case 2009:
			return __( 'API key disabled. Check your WeatherAPI.com account.', 'cloud-weather' );
		case 9999:
			return __( 'WeatherAPI internal error. Please try again later.', 'cloud-weather' );
	}

	$fallback_message = sanitize_text_field( (string) $fallback_message );
	if ( '' !== $fallback_message ) {
		return $fallback_message;
	}

	return __( 'Unable to load weather data right now.', 'cloud-weather' );
}

/**
 * Whether an API/config error message should be shown publicly (not only in admin).
 *
 * @param string $error_code WP_Error code.
 * @return bool
 */
function cloud_weather_is_public_config_error( $error_code ) {
	return in_array(
		(string) $error_code,
		array(
			'cloud_weather_api_error',
			'cloud_weather_api_key',
			'cloud_weather_location',
			'cloud_weather_plan',
			'cloud_weather_ssl',
		),
		true
	);
}

/**
 * Whether outbound WeatherAPI requests should verify TLS certificates.
 *
 * Defaults to true. On local/development environments defaults to false because
 * many local stacks lack a CA bundle (cURL error 60). Override with the
 * `cloud_weather_sslverify` filter.
 *
 * @return bool
 */
function cloud_weather_should_sslverify() {
	$default = true;

	if ( function_exists( 'wp_get_environment_type' ) ) {
		$env = wp_get_environment_type();
		if ( in_array( $env, array( 'local', 'development' ), true ) ) {
			$default = false;
		}
	}

	/**
	 * Filter TLS verification for WeatherAPI requests.
	 *
	 * @param bool $sslverify Whether to verify SSL certificates.
	 */
	return (bool) apply_filters( 'cloud_weather_sslverify', $default );
}

/**
 * Normalize transport-level WP_Error (e.g. cURL SSL failures) into clear plugin errors.
 *
 * @param WP_Error $error Transport error from wp_remote_get.
 * @return WP_Error
 */
function cloud_weather_normalize_transport_error( $error ) {
	$message = $error->get_error_message();
	$lower   = strtolower( $message );

	if (
		false !== strpos( $lower, 'ssl' )
		|| false !== strpos( $lower, 'certificate' )
		|| false !== strpos( $lower, 'curl error 60' )
	) {
		return new WP_Error(
			'cloud_weather_ssl',
			__(
				'The server could not verify the SSL certificate when contacting WeatherAPI (cURL error 60). On local setups set WP_ENVIRONMENT_TYPE to local, or install a CA bundle (curl.cainfo) in php.ini. On production, fix the server CA certificates—do not disable SSL verification.',
				'cloud-weather'
			)
		);
	}

	return new WP_Error(
		'cloud_weather_http_error',
		__( 'Unable to load weather data right now.', 'cloud-weather' ),
		array(
			'transport_message' => sanitize_text_field( $message ),
		)
	);
}

/**
 * Build a WP_Error from a decoded WeatherAPI error object.
 *
 * @param object $error_obj WeatherAPI error object.
 * @return WP_Error
 */
function cloud_weather_wp_error_from_api_error( $error_obj ) {
	$api_code = isset( $error_obj->code ) ? (int) $error_obj->code : 0;
	$api_msg  = isset( $error_obj->message ) ? (string) $error_obj->message : '';
	$message  = cloud_weather_map_api_error_message( $api_code, $api_msg );

	$error_code = 'cloud_weather_api_error';
	if ( in_array( $api_code, array( 1002, 2006, 2009 ), true ) ) {
		$error_code = 'cloud_weather_api_key';
	} elseif ( in_array( $api_code, array( 1003, 1005, 1006 ), true ) ) {
		$error_code = 'cloud_weather_location';
	} elseif ( in_array( $api_code, array( 1008, 2007, 2008 ), true ) ) {
		$error_code = 'cloud_weather_plan';
	}

	return new WP_Error(
		$error_code,
		$message,
		array(
			'api_code' => $api_code,
		)
	);
}

/**
 * Fetch weather JSON from WeatherAPI with transient caching.
 *
 * @param array  $normalized Normalized attributes.
 * @param string $api_key    API key.
 * @return object|WP_Error Decoded JSON object or error.
 */
function cloud_weather_fetch_weather_data( $normalized, $api_key ) {
	$cache_key = cloud_weather_cache_key( $normalized, $api_key );
	$cached    = get_transient( $cache_key );

	if ( is_object( $cached ) && isset( $cached->current ) ) {
		return $cached;
	}

	$endpoint = 'https://api.weatherapi.com/v1/' . $normalized['weather_type'] . '.json';
	$args     = array(
		'key' => $api_key,
		'q'   => cloud_weather_build_query_location( $normalized ),
	);

	if ( 'forecast' === $normalized['weather_type'] ) {
		$args['days'] = $normalized['number_days'];
	}

	if ( '' !== $normalized['language'] ) {
		$args['lang'] = $normalized['language'];
	}

	$url = add_query_arg( $args, $endpoint );

	$response = wp_remote_get(
		$url,
		array(
			'timeout'   => 10,
			'sslverify' => cloud_weather_should_sslverify(),
		)
	);

	$stale_key = $cache_key . '_stale';

	if ( is_wp_error( $response ) ) {
		$stale = get_transient( $stale_key );
		if ( is_object( $stale ) && isset( $stale->current ) ) {
			return $stale;
		}
		return cloud_weather_normalize_transport_error( $response );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = wp_remote_retrieve_body( $response );
	$data = json_decode( $body );

	// WeatherAPI returns error payloads with non-200 statuses (e.g. 401).
	if ( is_object( $data ) && isset( $data->error ) ) {
		return cloud_weather_wp_error_from_api_error( $data->error );
	}

	if ( 200 !== $code || ! is_object( $data ) ) {
		$stale = get_transient( $stale_key );
		if ( is_object( $stale ) && isset( $stale->current ) ) {
			return $stale;
		}
		return new WP_Error(
			'cloud_weather_http_error',
			__( 'Unable to load weather data right now.', 'cloud-weather' )
		);
	}

	if ( ! isset( $data->current, $data->location ) ) {
		return new WP_Error(
			'cloud_weather_invalid_payload',
			__( 'Unable to load weather data right now.', 'cloud-weather' )
		);
	}

	/**
	 * Filter weather cache TTL in seconds.
	 *
	 * @param int   $ttl        Default 20 minutes.
	 * @param array $normalized Normalized request attributes.
	 */
	$ttl = (int) apply_filters( 'cloud_weather_cache_ttl', 20 * MINUTE_IN_SECONDS, $normalized );
	$ttl = max( MINUTE_IN_SECONDS, $ttl );

	set_transient( $cache_key, $data, $ttl );
	set_transient( $stale_key, $data, WEEK_IN_SECONDS );

	return $data;
}
