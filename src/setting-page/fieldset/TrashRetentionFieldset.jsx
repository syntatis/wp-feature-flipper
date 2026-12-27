/* eslint-disable jsx-a11y/label-has-associated-control -- Handled by the `labelProps` */
import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Switch, TextField } from '@syntatis/kubrick';
import { useSettingsContext } from '../form';
import { HelpContent, HelpTip, LockedHelp } from '../components';
import styles from './styles.module.scss';

export const TrashRetentionFieldset = () => {
	const {
		getOption,
		getOptionLock,
		getOptionName,
		labelProps,
		inputProps,
		inlineData,
	} = useSettingsContext();

	const trashRetention = inlineData.features?.trashRetention || {};
	const lockSource = getOptionLock( 'trash_retention' );
	const isLocked = Boolean( lockSource );
	const defaultDays = Number( trashRetention.defaultDays );
	const maxDays = Number( trashRetention.maxDays );

	const option = getOption( 'trash_retention' );
	const parsed = Number( option );
	const initialDays =
		Number.isFinite( parsed ) && parsed > 0 ? parsed : defaultDays;
	const [ days, setDays ] = useState( initialDays );
	const [ isEnabled, setEnabled ] = useState( option !== 0 );

	const isSelected = isLocked ? parsed !== 0 : isEnabled;

	return (
		<tr>
			<th scope="row">
				<span className={ styles.label }>
					<label { ...labelProps( 'trash-retention' ) }>
						{ __( 'Trash Retention', 'syntatis-feature-flipper' ) }
					</label>
					<HelpTip>
						{ isLocked ? (
							<LockedHelp sources={ [ lockSource ] } />
						) : (
							<HelpContent readmore="https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#empty-trash">
								<p>
									{ __(
										'WordPress keeps deleted posts and comments in the Trash for 30 days by default.',
										'syntatis-feature-flipper'
									) }
								</p>
								<p>
									{ __(
										'You can change how long items remain in the Trash before they are permanently deleted, or disable the Trash so that deleted content is removed immediately.',
										'syntatis-feature-flipper'
									) }
								</p>
							</HelpContent>
						) }
					</HelpTip>
				</span>
			</th>
			<td>
				<Switch
					className={ styles.field }
					onChange={ setEnabled }
					isSelected={ isSelected }
					isDisabled={ isLocked }
					label={ __(
						'Enable Trash retention',
						'syntatis-feature-flipper'
					) }
					description={ __(
						'If switched off, deleted content is permanently removed instead of being moved to the Trash.',
						'syntatis-feature-flipper'
					) }
				/>
				{ isSelected ? (
					<div className={ styles.details }>
						<TextField
							{ ...inputProps( 'trash_retention' ) }
							type="number"
							min={ 1 }
							max={ maxDays }
							defaultValue={ days }
							onChange={ ( value ) => {
								const parsedValue = Number( value );

								if (
									Number.isFinite( parsedValue ) &&
									parsedValue >= 1
								) {
									setDays( parsedValue );
								}
							} }
							isDisabled={ isLocked }
							validationBehavior="aria"
							validate={ ( value ) => {
								const parsedValue = Number( value );

								if (
									! Number.isFinite( parsedValue ) ||
									parsedValue < 1
								) {
									return sprintf(
										/* translators: %s: The minimum trash retention in days. */
										__(
											'The value must be at least %s days.',
											'syntatis-feature-flipper'
										),
										1
									);
								}

								if ( parsedValue > maxDays ) {
									return sprintf(
										/* translators: %s: The maximum trash retention in days. */
										__(
											'The value must be at most %s days.',
											'syntatis-feature-flipper'
										),
										maxDays
									);
								}

								return undefined;
							} }
							suffix={ __( 'days', 'syntatis-feature-flipper' ) }
							description={ __(
								'Choose how long deleted content should remain in the Trash before it is permanently deleted.',
								'syntatis-feature-flipper'
							) }
						/>
					</div>
				) : (
					! isLocked && (
						<input
							type="hidden"
							name={ getOptionName( 'trash_retention' ) }
							value="0"
						/>
					)
				) }
			</td>
		</tr>
	);
};
