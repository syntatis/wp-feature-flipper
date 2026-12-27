import { __, sprintf } from '@wordpress/i18n';
import { SwitchFieldset } from './SwitchFieldset';
import { TextField } from '@syntatis/kubrick';
import { Fieldset, useSettingsContext } from '../form';
import { useState } from '@wordpress/element';
import { collectLockSources } from '../utils/locks';

export const ImageQualityFieldset = () => {
	const { getOption, getOptionLock, getOptionName } = useSettingsContext();
	const [ values, setValues ] = useState( {
		jpegCompression: getOption( 'jpeg_compression' ),
	} );
	const lockedSources = collectLockSources( getOptionLock, [
		'jpeg_compression',
		'jpeg_compression_quality',
	] );

	return (
		<Fieldset
			title={ __( 'Image Quality', 'syntatis-feature-flipper' ) }
			description={ __(
				'Settings to control the quality of the uploaded images.',
				'syntatis-feature-flipper'
			) }
		>
			<SwitchFieldset
				name="jpeg_compression"
				id="jpeg-compression"
				title="JPEG"
				label={ __(
					'Enable JPEG image compression',
					'syntatis-feature-flipper'
				) }
				description={ __(
					'If switched off, the image with JPEG format will be uploaded with the original quality.',
					'syntatis-feature-flipper'
				) }
				lockedSources={ lockedSources }
				onChange={ ( value ) => {
					setValues( ( currentValues ) => {
						return {
							...currentValues,
							jpegCompression: value,
						};
					} );
				} }
			>
				{ values.jpegCompression && (
					<div style={ { marginTop: '1rem' } }>
						<TextField
							min={ 10 }
							max={ 100 }
							validationBehavior="aria"
							validate={ ( value ) => {
								const parsedValue = Number( value );

								if (
									! Number.isFinite( parsedValue ) ||
									parsedValue < 10
								) {
									return sprintf(
										/* translators: %s: The minimum JPEG quality percentage. */
										__(
											'The value must be at least %s percent.',
											'syntatis-feature-flipper'
										),
										10
									);
								}

								if ( parsedValue > 100 ) {
									return sprintf(
										/* translators: %s: The maximum JPEG quality percentage. */
										__(
											'The value must be at most %s percent.',
											'syntatis-feature-flipper'
										),
										100
									);
								}

								return undefined;
							} }
							type="number"
							name={ getOptionName( 'jpeg_compression_quality' ) }
							defaultValue={ getOption(
								'jpeg_compression_quality'
							) }
							isDisabled={ Boolean(
								getOptionLock( 'jpeg_compression_quality' )
							) }
							className="code"
							prefix={
								<span aria-hidden>
									{ __(
										'Quality',
										'syntatis-feature-flipper'
									) }
								</span>
							}
							aria-label={ __(
								'Quality',
								'syntatis-feature-flipper'
							) }
							suffix="%"
						/>
					</div>
				) }
			</SwitchFieldset>
		</Fieldset>
	);
};
