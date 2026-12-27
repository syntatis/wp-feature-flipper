import { __, sprintf } from '@wordpress/i18n';
import { SwitchFieldset } from './SwitchFieldset';
import { useState } from '@wordpress/element';
import { Checkbox, TextField } from '@syntatis/kubrick';
import { useSettingsContext } from '../form';
import { collectLockSources } from '../utils/locks';
import styles from './CommentsFieldset.module.scss';

export const CommentsFieldset = () => {
	const { getOption, getOptionLock, getOptionName } = useSettingsContext();
	const [ isEnabled, setEnabled ] = useState( getOption( 'comments' ) );
	const [ isMinEnabled, setMinEnabled ] = useState(
		getOption( 'comment_min_length_enabled' )
	);
	const [ isMaxEnabled, setMaxEnabled ] = useState(
		getOption( 'comment_max_length_enabled' )
	);
	const minChars = getOption( 'comment_min_length' );
	const maxChars = getOption( 'comment_max_length' );
	const lockedSources = collectLockSources( getOptionLock, [
		'comments',
		'comment_min_length_enabled',
		'comment_min_length',
		'comment_max_length_enabled',
		'comment_max_length',
	] );

	return (
		<SwitchFieldset
			name="comments"
			id="comments"
			title={ __( 'Comments', 'syntatis-feature-flipper' ) }
			label={ __( 'Enable comments', 'syntatis-feature-flipper' ) }
			description={ __(
				'If switched off, comments will be disabled site-wide.',
				'syntatis-feature-flipper'
			) }
			onChange={ setEnabled }
			lockedSources={ lockedSources }
		>
			{ isEnabled && (
				<div className={ styles.details }>
					<Checkbox
						className={ styles.option }
						label={ __(
							'Minimum length:',
							'syntatis-feature-flipper'
						) }
						name={ getOptionName( 'comment_min_length_enabled' ) }
						onChange={ setMinEnabled }
						defaultSelected={ isMinEnabled }
						isDisabled={ Boolean(
							getOptionLock( 'comment_min_length_enabled' )
						) }
						description={ __(
							'Apply minimum number of characters required to post a comment.',
							'syntatis-feature-flipper'
						) }
						suffix={
							<TextField
								className={ `${ styles.inputNumber } code` }
								min={ 1 }
								validationBehavior="aria"
								validate={ ( value ) => {
									const parsedValue = Number( value );

									if (
										! Number.isFinite( parsedValue ) ||
										parsedValue < 1
									) {
										return sprintf(
											/* translators: %s: The minimum number of characters. */
											__(
												'The value must be at least %s characters.',
												'syntatis-feature-flipper'
											),
											1
										);
									}

									return undefined;
								} }
								name={ getOptionName( 'comment_min_length' ) }
								defaultValue={ minChars }
								type="number"
								isReadOnly={ ! isMinEnabled }
								isDisabled={ Boolean(
									getOptionLock( 'comment_min_length' )
								) }
								suffix={ __(
									'characters',
									'syntatis-feature-flipper'
								) }
							/>
						}
					/>
					<Checkbox
						className={ styles.option }
						label={ __(
							'Maximum length:',
							'syntatis-feature-flipper'
						) }
						isDisabled={ Boolean(
							getOptionLock( 'comment_max_length_enabled' )
						) }
						name={ getOptionName( 'comment_max_length_enabled' ) }
						onChange={ setMaxEnabled }
						defaultSelected={ isMaxEnabled }
						description={ __(
							'Apply maximum number of characters required to post a comment.',
							'syntatis-feature-flipper'
						) }
						suffix={
							<TextField
								className={ `${ styles.inputNumber } code` }
								min={ 1 }
								validationBehavior="aria"
								validate={ ( value ) => {
									const parsedValue = Number( value );

									if (
										! Number.isFinite( parsedValue ) ||
										parsedValue < 1
									) {
										return sprintf(
											/* translators: %s: The minimum number of characters. */
											__(
												'The value must be at least %s characters.',
												'syntatis-feature-flipper'
											),
											1
										);
									}

									return undefined;
								} }
								name={ getOptionName( 'comment_max_length' ) }
								defaultValue={ maxChars }
								type="number"
								isReadOnly={ ! isMaxEnabled }
								isDisabled={ Boolean(
									getOptionLock( 'comment_max_length' )
								) }
								suffix={ __(
									'characters',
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
