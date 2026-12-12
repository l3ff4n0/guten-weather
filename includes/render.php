<?php
/**
 * Block render callback and markup helpers.
 *
 * @package cloud-weather
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render a safe empty/error widget shell.
 *
 * @param array  $normalized Normalized attributes.
 * @param string $message    Escaped later.
 * @return string
 */
function cloud_weather_render_message( $normalized, $message ) {
	$style = sprintf(
		'background:%1$s;color:%2$s;border-radius:%3$dpx;',
		esc_attr( $normalized['bg_color'] ),
		esc_attr( $normalized['text_color'] ),
		(int) $normalized['border_radius']
	);

	return sprintf(
		'<section class="widget-weather-container" style="%1$s" aria-label="%2$s"><p class="weather-message">%3$s</p></section>',
		$style,
		esc_attr__( 'Weather', 'cloud-weather' ),
		esc_html( $message )
	);
}

/**
 * Format an hour label using the location timezone when available.
 *
 * @param object $hour_value Hour payload from WeatherAPI.
 * @param string $tz_id      Location tz_id.
 * @return string
 */
function cloud_weather_format_hour_label( $hour_value, $tz_id ) {
	if ( ! empty( $hour_value->time ) && is_string( $hour_value->time ) ) {
		// API format: "2024-01-01 13:00"
		$parts = explode( ' ', $hour_value->time );
		if ( isset( $parts[1] ) ) {
			return substr( $parts[1], 0, 5 );
		}
	}

	$timestamp = isset( $hour_value->time_epoch ) ? (int) $hour_value->time_epoch : 0;
	if ( $timestamp <= 0 ) {
		return '';
	}

	if ( $tz_id && function_exists( 'wp_date' ) ) {
		try {
			return wp_date( 'H:i', $timestamp, new DateTimeZone( $tz_id ) );
		} catch ( Exception $e ) {
			// Fall through to GMT if tz_id is invalid.
		}
	}

	return gmdate( 'H:i', $timestamp );
}

/**
 * Build forecast day + hourly carousel HTML.
 *
 * @param object $data       API payload.
 * @param string $layout     Icon layout.
 * @return string
 */
function cloud_weather_render_forecast( $data, $layout ) {
	if ( empty( $data->forecast->forecastday ) || ! is_array( $data->forecast->forecastday ) ) {
		return '';
	}

	$tz_id  = isset( $data->location->tz_id ) ? (string) $data->location->tz_id : '';
	$output = '<div class="weather-forecast-container">';

	foreach ( $data->forecast->forecastday as $day_key => $forecast ) {
		$day_data  = $forecast->day;
		$hour_data = isset( $forecast->hour ) && is_array( $forecast->hour ) ? $forecast->hour : array();
		$icon_url  = cloud_weather_resolve_icon_url( $day_data->condition->icon ?? '', $layout );

		$output .= sprintf(
			'<div id="weather-forecast-day-%1$d" class="weather-forecast-day-container">
				<div class="weather-forecast-day-main-title">%2$s %3$s</div>
				<div class="weather-day-container">
					<div class="weather-day-condition">
						<div class="weather-icon icon-%4$s">
							<img loading="lazy" src="%5$s" alt="%6$s" />
						</div>
						<div class="weather-day-content">
							<div class="weather-text">%7$s</div>
							<div class="weather-mintemp_c"><span class="weather-label">%8$s</span> %9$s°</div>
							<div class="weather-maxtemp_c"><span class="weather-label">%10$s</span> %11$s°</div>
							<div class="weather-mintemp_c"><span class="weather-label">%12$s</span> %13$s%%</div>
							<div class="weather-maxtemp_c"><span class="weather-label">%14$s</span> %15$smm</div>
						</div>
					</div>
				</div>
				<div class="weather-hour-wrapper">
					<div class="weather-hour-container">
						<div class="weather-carousel-wrapper">',
			(int) $day_key,
			esc_html__( 'Date', 'cloud-weather' ),
			esc_html( (string) ( $forecast->date ?? '' ) ),
			esc_attr( (string) ( $day_data->condition->code ?? '' ) ),
			esc_url( $icon_url ),
			esc_attr( (string) ( $day_data->condition->text ?? '' ) ),
			esc_html( (string) ( $day_data->condition->text ?? '' ) ),
			esc_html__( 'Min temperature', 'cloud-weather' ),
			esc_html( (string) ( $day_data->mintemp_c ?? '' ) ),
			esc_html__( 'Max temperature', 'cloud-weather' ),
			esc_html( (string) ( $day_data->maxtemp_c ?? '' ) ),
			esc_html__( 'Humidity', 'cloud-weather' ),
			esc_html( (string) ( $day_data->avghumidity ?? '' ) ),
			esc_html__( 'Total precipitation', 'cloud-weather' ),
			esc_html( (string) ( $day_data->totalprecip_mm ?? '' ) )
		);

		foreach ( $hour_data as $hour_key => $hour_value ) {
			// Cap DOM: every 3rd hour (0, 3, 6, ...).
			if ( ( (int) $hour_key ) % 3 !== 0 ) {
				continue;
			}

			$hour_condition = $hour_value->condition;
			$hour_icon      = cloud_weather_resolve_icon_url( $hour_condition->icon ?? '', $layout );
			$hour_label     = cloud_weather_format_hour_label( $hour_value, $tz_id );

			$output .= sprintf(
				'<div id="weather-forecast-day-%1$d-hour-%2$d" class="weather-carousel-slide weather-hour-content">
					<div class="weather-hour-depoint">%3$s</div>
					<div class="weather-hour-condition">
						<div class="weather-icon icon-%4$s">
							<img loading="lazy" src="%5$s" alt="%6$s" />
						</div>
					</div>
					<div class="weather-hour-humidity"><span class="weather-label">%7$s</span> %8$s%%</div>
					<div class="weather-hour-precip_mm"><span class="weather-label">%9$s</span> %10$smm</div>
					<div class="weather-hour-temp_c"><span class="weather-label">%11$s</span> %12$s°</div>
					<div class="weather-hour-wind-content">
						<div class="weather-hour-wind-degree"><span class="weather-label">%13$s</span> %14$s°</div>
						<div class="weather-hour-wind-dir"><span class="weather-label">%15$s</span> %16$s</div>
						<div class="weather-hour-wind-kph"><span class="weather-label">%17$s</span> %18$s</div>
						<div class="weather-hour-windchill_c"><span class="weather-label">%19$s</span> %20$s°</div>
					</div>
				</div>',
				(int) $day_key,
				(int) $hour_key,
				esc_html( $hour_label ),
				esc_attr( (string) ( $hour_condition->code ?? '' ) ),
				esc_url( $hour_icon ),
				esc_attr( (string) ( $hour_condition->text ?? '' ) ),
				esc_html__( 'Humidity', 'cloud-weather' ),
				esc_html( (string) ( $hour_value->humidity ?? '' ) ),
				esc_html__( 'Rainfall', 'cloud-weather' ),
				esc_html( (string) ( $hour_value->precip_mm ?? '' ) ),
				esc_html__( 'Temperature', 'cloud-weather' ),
				esc_html( (string) ( $hour_value->temp_c ?? '' ) ),
				esc_html__( 'Wind degree', 'cloud-weather' ),
				esc_html( (string) ( $hour_value->wind_degree ?? '' ) ),
				esc_html__( 'Wind direction', 'cloud-weather' ),
				esc_html( (string) ( $hour_value->wind_dir ?? '' ) ),
				esc_html__( 'Wind speed', 'cloud-weather' ),
				esc_html( (string) ( $hour_value->wind_kph ?? '' ) ),
				esc_html__( 'Wind chill', 'cloud-weather' ),
				esc_html( (string) ( $hour_value->windchill_c ?? '' ) )
			);
		}

		$output .= '</div></div></div></div>';
	}

	$output .= '</div>';
	return $output;
}

/**
 * Block render callback.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function cloud_weather_block_render_callback( $attributes ) {
	$normalized = cloud_weather_normalize_attributes( $attributes );
	$api_key    = cloud_weather_sanitize_api_key( get_option( 'weather_api_key', '' ) );

	if ( '' === $api_key ) {
		return cloud_weather_render_message(
			$normalized,
			__( 'Please add a Weather API key in Cloud Weather settings.', 'cloud-weather' )
		);
	}

	if ( ! cloud_weather_has_location( $normalized ) ) {
		return cloud_weather_render_message(
			$normalized,
			__( 'Please select a country and city to display the weather widget.', 'cloud-weather' )
		);
	}

	$data = cloud_weather_fetch_weather_data( $normalized, $api_key );

	if ( is_wp_error( $data ) ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'Cloud Weather: ' . $data->get_error_message() );
		}

		$error_code = $data->get_error_code();
		$message    = $data->get_error_message();
		$show_detail = is_admin() || cloud_weather_is_public_config_error( $error_code );

		return cloud_weather_render_message(
			$normalized,
			$show_detail && '' !== $message
				? $message
				: __( 'Unable to load weather data right now.', 'cloud-weather' )
		);
	}

	$icon_url = cloud_weather_resolve_icon_url( $data->current->condition->icon ?? '', $normalized['layout'] );
	$style    = sprintf(
		'background:%1$s;color:%2$s;border-radius:%3$dpx;',
		esc_attr( $normalized['bg_color'] ),
		esc_attr( $normalized['text_color'] ),
		(int) $normalized['border_radius']
	);

	$content  = sprintf(
		'<section class="widget-weather-container" style="%1$s" aria-label="%2$s">',
		$style,
		esc_attr__( 'Weather', 'cloud-weather' )
	);
	$content .= sprintf(
		'<div class="weather-icon icon-%1$s">
			<div class="weather-temperature">%2$s°</div>
			<img loading="lazy" src="%3$s" alt="%4$s" />
		</div>
		<div class="weather-text-content">
			<div class="weather-text">%5$s</div>
			<div class="weather-loc-name"><span class="weather-label">%6$s</span> %7$s - %8$s</div>
			<div class="weather-loc-coords"><span class="weather-label">%9$s</span> %10$s</div>
			<div class="weather-loc-feelslike"><span class="weather-label">%11$s</span> %12$s°</div>
			<div class="weather-loc-humidity"><span class="weather-label">%13$s</span> %14$s%%</div>
			<div class="weather-loc-wind"><span class="weather-label">%15$s</span> %16$s km/h - %17$s</div>
			<div class="weather-loc-pressure"><span class="weather-label">%18$s</span> %19$s mbar</div>
		</div>',
		esc_attr( (string) ( $data->current->condition->code ?? '' ) ),
		esc_html( (string) ( $data->current->temp_c ?? '' ) ),
		esc_url( $icon_url ),
		esc_attr( (string) ( $data->current->condition->text ?? '' ) ),
		esc_html( (string) ( $data->current->condition->text ?? '' ) ),
		esc_html__( 'Location', 'cloud-weather' ),
		esc_html( (string) ( $data->location->name ?? '' ) ),
		esc_html( (string) ( $data->location->country ?? '' ) ),
		esc_html__( 'Coordinates', 'cloud-weather' ),
		esc_html( (string) ( $data->location->lat ?? '' ) . ',' . (string) ( $data->location->lon ?? '' ) ),
		esc_html__( 'Feelslike', 'cloud-weather' ),
		esc_html( (string) ( $data->current->feelslike_c ?? '' ) ),
		esc_html__( 'Humidity', 'cloud-weather' ),
		esc_html( (string) ( $data->current->humidity ?? '' ) ),
		esc_html__( 'Wind', 'cloud-weather' ),
		esc_html( (string) ( $data->current->wind_kph ?? '' ) ),
		esc_html( (string) ( $data->current->wind_dir ?? '' ) ),
		esc_html__( 'Pressure', 'cloud-weather' ),
		esc_html( (string) ( $data->current->pressure_mb ?? '' ) )
	);

	if ( 'forecast' === $normalized['weather_type'] ) {
		$content .= cloud_weather_render_forecast( $data, $normalized['layout'] );
	}

	$content .= '</section>';

	return $content;
}
