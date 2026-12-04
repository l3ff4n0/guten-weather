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
	TextControl,
	ColorPalette,
	RangeControl,
} from '@wordpress/components';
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

const DAY_OPTIONS = [ '1', '2', '3', '4', '5', '6', '7', '8', '9', '10' ].map(
	( day ) => ( { label: day, value: day } )
);

/**
 * @param {Object} props Block props.
 * @return {JSX.Element} Editor element.
 */
export default function Edit( props ) {
	const {
		attributes: {
			city,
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

	const previewAttributes = {
		city,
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
					<TextControl
						label={ __( 'City', 'cloud-weather' ) }
						help={ __(
							'Write the name of your city',
							'cloud-weather'
						) }
						value={ city }
						placeholder={ __( 'e.g. London', 'cloud-weather' ) }
						onChange={ ( value ) =>
							setAttributes( { city: value } )
						}
					/>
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
							value={ numberDays }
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
