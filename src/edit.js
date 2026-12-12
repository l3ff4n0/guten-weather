/**
 * Block editor UI for Cloud Weather.
 *
 * @see https://developer.wordpress.org/block-editor/developers/block-api/block-edit-save/#edit
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import ServerSideRender from '@wordpress/server-side-render';
import {
	PanelBody,
	SelectControl,
	ColorPalette,
	RangeControl,
	Spinner,
} from '@wordpress/components';
import { useEffect, useMemo, useState } from '@wordpress/element';
import './editor.scss';

const BACKGROUND_COLORS = [
	{ name: __( 'White', 'cloud-weather' ), color: '#fff' },
	{ name: __( 'Black', 'cloud-weather' ), color: '#000' },
	{ name: __( 'Orange', 'cloud-weather' ), color: '#FFA500' },
	{ name: __( 'Pink Illusion', 'cloud-weather' ), color: '#D0A7F5' },
	{ name: __( 'Baby Blue Eyes', 'cloud-weather' ), color: '#AFC6F5' },
	{ name: __( 'Rose Bonbon', 'cloud-weather' ), color: '#F542A3' },
	{ name: __( 'Fuchsia Red', 'cloud-weather' ), color: '#A83674' },
	{ name: __( 'Pastel Maybe Maui', 'cloud-weather' ), color: '#F5D38C' },
	{ name: __( 'Machine Green', 'cloud-weather' ), color: '#9EA83E' },
	{ name: __( 'Python Blue', 'cloud-weather' ), color: '#387CA9' },
	{ name: __( 'California Poppy', 'cloud-weather' ), color: '#A83F3E' },
	{ name: __( 'Pastel Pale Pear', 'cloud-weather' ), color: '#F4D66C' },
];

const TEXT_COLORS = [
	{ name: __( 'White', 'cloud-weather' ), color: '#fff' },
	{ name: __( 'Black', 'cloud-weather' ), color: '#000' },
	{ name: __( 'Soulstone Blue', 'cloud-weather' ), color: '#0049A6' },
	{ name: __( 'Lush Greenery', 'cloud-weather' ), color: '#E3ED39' },
	{ name: __( 'Pastel Triforce Yellow', 'cloud-weather' ), color: '#E6F20A' },
	{ name: __( 'Free Speech Green', 'cloud-weather' ), color: '#12F20A' },
	{ name: __( 'Aquamentus Green', 'cloud-weather' ), color: '#06A600' },
	{ name: __( 'Y7 K Blue', 'cloud-weather' ), color: '#0A5CF2' },
	{ name: __( 'Electric Violet', 'cloud-weather' ), color: '#8E0AF2' },
	{ name: __( 'Cheddar', 'cloud-weather' ), color: '#F2930A' },
	{ name: __( 'Mike Wazowski Green', 'cloud-weather' ), color: '#0AF253' },
	{ name: __( 'Rich Blue', 'cloud-weather' ), color: '#0A1FF2' },
];

const LANGUAGE_OPTIONS = [
	{ label: __( 'Default (English)', 'cloud-weather' ), value: '' },
	{ label: __( 'Arabic', 'cloud-weather' ), value: 'ar' },
	{ label: __( 'Bengali', 'cloud-weather' ), value: 'bn' },
	{ label: __( 'Bulgarian', 'cloud-weather' ), value: 'bg' },
	{ label: __( 'Chinese Simplified', 'cloud-weather' ), value: 'zh' },
	{ label: __( 'Chinese Traditional', 'cloud-weather' ), value: 'zh_tw' },
	{ label: __( 'Czech', 'cloud-weather' ), value: 'cs' },
	{ label: __( 'Danish', 'cloud-weather' ), value: 'da' },
	{ label: __( 'Dutch', 'cloud-weather' ), value: 'nl' },
	{ label: __( 'Finnish', 'cloud-weather' ), value: 'fi' },
	{ label: __( 'French', 'cloud-weather' ), value: 'fr' },
	{ label: __( 'German', 'cloud-weather' ), value: 'de' },
	{ label: __( 'Greek', 'cloud-weather' ), value: 'el' },
	{ label: __( 'Hindi', 'cloud-weather' ), value: 'hi' },
	{ label: __( 'Hungarian', 'cloud-weather' ), value: 'hu' },
	{ label: __( 'Italian', 'cloud-weather' ), value: 'it' },
	{ label: __( 'Japanese', 'cloud-weather' ), value: 'ja' },
	{ label: __( 'Javanese', 'cloud-weather' ), value: 'jv' },
	{ label: __( 'Korean', 'cloud-weather' ), value: 'ko' },
	{ label: __( 'Mandarin', 'cloud-weather' ), value: 'zh_cmn' },
	{ label: __( 'Marathi', 'cloud-weather' ), value: 'mr' },
	{ label: __( 'Polish', 'cloud-weather' ), value: 'pl' },
	{ label: __( 'Portuguese', 'cloud-weather' ), value: 'pt' },
	{ label: __( 'Punjabi', 'cloud-weather' ), value: 'pa' },
	{ label: __( 'Romanian', 'cloud-weather' ), value: 'ro' },
	{ label: __( 'Russian', 'cloud-weather' ), value: 'ru' },
	{ label: __( 'Serbian', 'cloud-weather' ), value: 'sr' },
	{ label: __( 'Sinhalese', 'cloud-weather' ), value: 'si' },
	{ label: __( 'Slovak', 'cloud-weather' ), value: 'sk' },
	{ label: __( 'Spanish', 'cloud-weather' ), value: 'es' },
	{ label: __( 'Swedish', 'cloud-weather' ), value: 'sv' },
	{ label: __( 'Tamil', 'cloud-weather' ), value: 'ta' },
	{ label: __( 'Telugu', 'cloud-weather' ), value: 'te' },
	{ label: __( 'Turkish', 'cloud-weather' ), value: 'tr' },
	{ label: __( 'Ukrainian', 'cloud-weather' ), value: 'uk' },
	{ label: __( 'Urdu', 'cloud-weather' ), value: 'ur' },
	{ label: __( 'Vietnamese', 'cloud-weather' ), value: 'vi' },
	{ label: __( 'Wu (Shanghainese)', 'cloud-weather' ), value: 'zh_wuu' },
	{ label: __( 'Xiang', 'cloud-weather' ), value: 'zh_hsn' },
	{ label: __( 'Yue (Cantonese)', 'cloud-weather' ), value: 'zh_yue' },
	{ label: __( 'Zulu', 'cloud-weather' ), value: 'zu' },
];

// Free WeatherAPI plan supports up to 3 forecast days.
const DAY_OPTIONS = [ '1', '2', '3' ].map( ( day ) => ( {
	label: day,
	value: day,
} ) );

/**
 * @return {{countriesUrl?: string, citiesUrl?: string}} Localized dataset URLs.
 */
function getLocationDataConfig() {
	return (
		( typeof window !== 'undefined' && window.CloudWeatherData ) || {
			countriesUrl: '',
			citiesUrl: '',
		}
	);
}

/**
 * @param {Object} props Block props.
 * @return {JSX.Element} Editor element.
 */
export default function Edit( props ) {
	const {
		attributes: {
			city,
			country,
			latitude,
			longitude,
			weatherType,
			numberDays,
			languageData,
			layoutModel,
			borderRadius,
			WidgetBgColor,
			WidgetColor,
		},
		setAttributes,
	} = props;

	const [ countries, setCountries ] = useState( [] );
	const [ citiesByCountry, setCitiesByCountry ] = useState( {} );
	const [ locationsStatus, setLocationsStatus ] = useState( 'loading' );

	useEffect( () => {
		if (
			weatherType === 'forecast' &&
			! [ '1', '2', '3' ].includes( numberDays )
		) {
			setAttributes( { numberDays: '3' } );
		}
	}, [ weatherType, numberDays, setAttributes ] );

	useEffect( () => {
		const { countriesUrl, citiesUrl } = getLocationDataConfig();
		if ( ! countriesUrl || ! citiesUrl ) {
			setLocationsStatus( 'error' );
			return;
		}

		let cancelled = false;

		Promise.all( [
			fetch( countriesUrl ).then( ( response ) => {
				if ( ! response.ok ) {
					throw new Error( 'countries' );
				}
				return response.json();
			} ),
			fetch( citiesUrl ).then( ( response ) => {
				if ( ! response.ok ) {
					throw new Error( 'cities' );
				}
				return response.json();
			} ),
		] )
			.then( ( [ countriesData, citiesData ] ) => {
				if ( cancelled ) {
					return;
				}
				setCountries(
					Array.isArray( countriesData ) ? countriesData : []
				);
				setCitiesByCountry(
					citiesData && typeof citiesData === 'object'
						? citiesData
						: {}
				);
				setLocationsStatus( 'ready' );
			} )
			.catch( () => {
				if ( ! cancelled ) {
					setLocationsStatus( 'error' );
				}
			} );

		return () => {
			cancelled = true;
		};
	}, [] );

	const countryOptions = useMemo( () => {
		const options = countries.map( ( item ) => ( {
			label: item.name,
			value: item.code,
		} ) );
		return [
			{
				label: __( 'Select a country', 'cloud-weather' ),
				value: '',
			},
			...options,
		];
	}, [ countries ] );

	const cityOptions = useMemo( () => {
		const rows = country ? citiesByCountry[ country ] || [] : [];
		return [
			{
				label: __( 'Select a city', 'cloud-weather' ),
				value: '',
			},
			...rows.map( ( item ) => ( {
				label: item.name,
				value: item.name,
			} ) ),
		];
	}, [ citiesByCountry, country ] );

	const previewAttributes = {
		city,
		country,
		latitude,
		longitude,
		weatherType,
		numberDays,
		languageData,
		layoutModel,
		// Visual styles applied on the wrapper so color/radius edits do not re-hit the API.
		borderRadius: 0,
		WidgetBgColor: 'transparent',
		WidgetColor: '#000000',
	};

	const previewStyle = {
		background: WidgetBgColor,
		color: WidgetColor,
		borderRadius: `${ borderRadius || 0 }px`,
	};

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody
					title={ __( 'Cloud weather settings', 'cloud-weather' ) }
				>
					{ locationsStatus === 'loading' && (
						<p>
							<Spinner />{ ' ' }
							{ __(
								'Loading countries and cities…',
								'cloud-weather'
							) }
						</p>
					) }
					{ locationsStatus === 'error' && (
						<p>
							{ __(
								'Unable to load the location list.',
								'cloud-weather'
							) }
						</p>
					) }
					{ locationsStatus === 'ready' && (
						<>
							<SelectControl
								label={ __( 'Country', 'cloud-weather' ) }
								value={ country || '' }
								options={ countryOptions }
								onChange={ ( value ) =>
									setAttributes( {
										country: value,
										city: '',
										latitude: undefined,
										longitude: undefined,
									} )
								}
							/>
							<SelectControl
								label={ __( 'City', 'cloud-weather' ) }
								value={ city || '' }
								options={ cityOptions }
								disabled={ ! country }
								onChange={ ( value ) => {
									if ( ! value ) {
										setAttributes( {
											city: '',
											latitude: undefined,
											longitude: undefined,
										} );
										return;
									}
									const match = (
										citiesByCountry[ country ] || []
									).find( ( item ) => item.name === value );
									if ( ! match ) {
										return;
									}
									setAttributes( {
										city: match.name,
										latitude: match.lat,
										longitude: match.lon,
									} );
								} }
							/>
							{ city &&
								typeof latitude === 'number' &&
								typeof longitude === 'number' && (
									<p className="components-base-control__help">
										{ __( 'Coordinates', 'cloud-weather' ) }
										{ `: ${ latitude }, ${ longitude }` }
									</p>
								) }
						</>
					) }
					<SelectControl
						label={ __( 'Weather type', 'cloud-weather' ) }
						value={ weatherType }
						options={ [
							{
								label: __( 'Current', 'cloud-weather' ),
								value: 'current',
							},
							{
								label: __( 'Forecast', 'cloud-weather' ),
								value: 'forecast',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { weatherType: value } )
						}
					/>
					{ weatherType === 'forecast' && (
						<SelectControl
							label={ __(
								'Number of forecast days',
								'cloud-weather'
							) }
							help={ __(
								'Free WeatherAPI plans support up to 3 days.',
								'cloud-weather'
							) }
							value={
								[ '1', '2', '3' ].includes( numberDays )
									? numberDays
									: '3'
							}
							options={ DAY_OPTIONS }
							onChange={ ( value ) =>
								setAttributes( { numberDays: value } )
							}
						/>
					) }
					<SelectControl
						label={ __( 'Language', 'cloud-weather' ) }
						value={ languageData }
						options={ LANGUAGE_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { languageData: value } )
						}
					/>
					<SelectControl
						label={ __( 'Layout', 'cloud-weather' ) }
						value={ layoutModel }
						options={ [
							{
								label: __( 'Static icons', 'cloud-weather' ),
								value: 'static_icons',
							},
							{
								label: __( 'Animated icons', 'cloud-weather' ),
								value: 'animated_icons',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layoutModel: value } )
						}
					/>
					<RangeControl
						label={ __( 'Border radius', 'cloud-weather' ) }
						value={ borderRadius }
						onChange={ ( value ) =>
							setAttributes( { borderRadius: value } )
						}
						initialPosition={ 0 }
						min={ 0 }
						max={ 30 }
						step={ 5 }
					/>
					<p>{ __( 'Background color', 'cloud-weather' ) }</p>
					<ColorPalette
						colors={ BACKGROUND_COLORS }
						value={ WidgetBgColor }
						enableAlpha={ true }
						onChange={ ( value ) =>
							setAttributes( { WidgetBgColor: value || '#fff' } )
						}
					/>
					<p>{ __( 'Text color', 'cloud-weather' ) }</p>
					<ColorPalette
						colors={ TEXT_COLORS }
						value={ WidgetColor }
						enableAlpha={ true }
						onChange={ ( value ) =>
							setAttributes( { WidgetColor: value || '#000' } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div className="widget-weather-wrapper" style={ previewStyle }>
				<ServerSideRender
					block="cloud-weather/cloud-weather"
					attributes={ previewAttributes }
				/>
			</div>
		</div>
	);
}
