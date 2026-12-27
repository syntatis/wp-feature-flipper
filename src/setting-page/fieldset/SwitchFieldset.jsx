/* eslint-disable jsx-a11y/label-has-associated-control -- Handled by the `labelProps` */
import { Switch } from '@syntatis/kubrick';
import { useSettingsContext } from '../form';
import { HelpTip, LockedHelp } from '../components';
import styles from './styles.module.scss';

export const SwitchFieldset = ( {
	description,
	id,
	label,
	name,
	onChange,
	title,
	children,
	isDisabled,
	isSelected,
	help,
	lockedSources,
} ) => {
	const { labelProps, inputProps, getOption, getOptionLock } =
		useSettingsContext();
	const lockSource = getOptionLock( name );
	let sources = [];

	if ( Array.isArray( lockedSources ) ) {
		sources = lockedSources;
	} else if ( lockSource ) {
		sources = [ lockSource ];
	}

	const effectiveHelp =
		sources.length > 0 ? <LockedHelp sources={ sources } /> : help;

	return (
		<tr>
			<th scope="row">
				<span className={ styles.label }>
					<label { ...labelProps( id ) }>{ title }</label>
					{ effectiveHelp && <HelpTip>{ effectiveHelp }</HelpTip> }
				</span>
			</th>
			<td>
				<Switch
					{ ...inputProps( name ) }
					className={ styles.field }
					onChange={ ( checked ) => {
						if ( onChange !== undefined ) {
							onChange( checked );
						}
					} }
					defaultSelected={ getOption( name ) }
					description={ description }
					label={ label }
					isDisabled={ isDisabled || Boolean( lockSource ) }
					isSelected={ isSelected }
				/>
				{ children }
			</td>
		</tr>
	);
};
