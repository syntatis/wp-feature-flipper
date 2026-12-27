import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Checkbox, TextField } from '@syntatis/kubrick';
import { SwitchFieldset } from './SwitchFieldset';
import { useSettingsContext } from '../form';
import { HelpContent } from '../components';
import { collectLockSources } from '../utils/locks';
import styles from './LazyLoadingFieldset.module.scss';

export const LazyLoadingFieldset = () => {
	const { getOption, getOptionLock, getOptionName } = useSettingsContext();
	const [ isEnabled, setEnabled ] = useState( getOption( 'lazy_loading' ) );
	const [ isCustomThreshold, setCustomThreshold ] = useState(
		getOption( 'lazy_loading_threshold_enabled' )
	);
	const lockedSources = collectLockSources( getOptionLock, [
		'lazy_loading',
		'lazy_loading_images',
		'lazy_loading_iframes',
		'lazy_loading_threshold_enabled',
		'lazy_loading_threshold',
	] );

	return (
		<SwitchFieldset
			name="lazy_loading"
			id="lazy-loading"
			title={ __( 'Lazy Loading', 'syntatis-feature-flipper' ) }
			label={ __(
				'Enable native lazy loading',
				'syntatis-feature-flipper'
			) }
			description={ __(
				'If switched off, WordPress will not add the "loading" attribute to images and iframes.',
				'syntatis-feature-flipper'
			) }
			help={
				<HelpContent readmore="https://developer.wordpress.org/reference/functions/wp_lazy_loading_enabled/">
					<p>
						{ __(
							'Native lazy loading tells the browser to defer loading images and iframes until they are about to enter the viewport. WordPress adds the "loading" attribute automatically since version 5.5.',
							'syntatis-feature-flipper'
						) }
					</p>
					<p>
						{ __(
							'WordPress loads the first few content media elements eagerly so they appear sooner on the initial viewport. Customizing the number can be useful on pages with many media elements.',
							'syntatis-feature-flipper'
						) }
					</p>
				</HelpContent>
			}
			onChange={ setEnabled }
			lockedSources={ lockedSources }
		>
			{ isEnabled && (
				<div className={ styles.details }>
					<Checkbox
						label={ __( 'Images', 'syntatis-feature-flipper' ) }
						name={ getOptionName( 'lazy_loading_images' ) }
						defaultSelected={ getOption( 'lazy_loading_images' ) }
						isDisabled={ Boolean(
							getOptionLock( 'lazy_loading_images' )
						) }
						description={ __(
							'Add the "loading" attribute to images.',
							'syntatis-feature-flipper'
						) }
					/>
					<Checkbox
						label={ __( 'Iframes', 'syntatis-feature-flipper' ) }
						name={ getOptionName( 'lazy_loading_iframes' ) }
						defaultSelected={ getOption( 'lazy_loading_iframes' ) }
						isDisabled={ Boolean(
							getOptionLock( 'lazy_loading_iframes' )
						) }
						description={ __(
							'Add the "loading" attribute to iframes.',
							'syntatis-feature-flipper'
						) }
					/>
					<Checkbox
						className={ styles.option }
						label={ __(
							'Customize eager loading',
							'syntatis-feature-flipper'
						) }
						name={ getOptionName(
							'lazy_loading_threshold_enabled'
						) }
						defaultSelected={ isCustomThreshold }
						onChange={ setCustomThreshold }
						isDisabled={ Boolean(
							getOptionLock( 'lazy_loading_threshold_enabled' )
						) }
						description={ __(
							'Set how many of the first content media elements are loaded eagerly before lazy loading applies.',
							'syntatis-feature-flipper'
						) }
						suffix={
							<TextField
								className={ `${ styles.inputNumber } code` }
								type="number"
								min={ 0 }
								max={ 100 }
								name={ getOptionName(
									'lazy_loading_threshold'
								) }
								defaultValue={ getOption(
									'lazy_loading_threshold'
								) }
								isDisabled={
									! isCustomThreshold ||
									Boolean(
										getOptionLock(
											'lazy_loading_threshold'
										)
									)
								}
								validationBehavior="aria"
								validate={ ( value ) => {
									const parsedValue = Number( value );

									if (
										! Number.isFinite( parsedValue ) ||
										parsedValue < 0
									) {
										return sprintf(
											/* translators: %s: The minimum number of eagerly loaded media elements. */
											__(
												'The value must be at least %s.',
												'syntatis-feature-flipper'
											),
											0
										);
									}

									if ( parsedValue > 100 ) {
										return sprintf(
											/* translators: %s: The maximum number of eagerly loaded media elements. */
											__(
												'The value must be at most %s.',
												'syntatis-feature-flipper'
											),
											100
										);
									}

									return undefined;
								} }
								aria-label={ __(
									'Eagerly loaded media',
									'syntatis-feature-flipper'
								) }
								suffix={ __(
									'media',
									'syntatis-feature-flipper'
								) }
							/>
						}
					/>
				</div>
			) }
		</SwitchFieldset>
	);
};
