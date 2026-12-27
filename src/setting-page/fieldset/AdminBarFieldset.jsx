import { __ } from '@wordpress/i18n';
import { SwitchFieldset } from './SwitchFieldset';
import { Checkbox, CheckboxGroup } from '@syntatis/kubrick';
import { useSettingsContext } from '../form';
import { Details, HelpContent } from '../components';
import { collectLockSources } from '../utils/locks';

export const AdminBarFieldset = () => {
	const { getOption, getOptionLock, inputProps, inlineData } =
		useSettingsContext();
	const menu = inlineData.$wp.adminBarMenu || [];
	const lockedSources = collectLockSources( getOptionLock, [
		'admin_bar',
		'admin_bar_menu',
	] );

	return (
		<SwitchFieldset
			name="admin_bar"
			id="admin-bar"
			title={ __( 'Admin Bar', 'syntatis-feature-flipper' ) }
			label={ __(
				'Show the Admin Bar on the front end',
				'syntatis-feature-flipper'
			) }
			description={ __(
				'If switched off, the Admin Bar will not be displayed on the front end.',
				'syntatis-feature-flipper'
			) }
			lockedSources={ lockedSources }
			help={
				<HelpContent>
					<p>
						{ __(
							'When disabling the Admin Bar through this option, it will hide the Admin Bar on the front end only. The Admin Bar will still be visible in the admin area, and you will still be able to selectively hide which items are displayed on the Admin Bar.',
							'syntatis-feature-flipper'
						) }
					</p>
				</HelpContent>
			}
		>
			<Details summary={ __( 'Settings', 'syntatis-feature-flipper' ) }>
				<CheckboxGroup
					defaultValue={ getOption( 'admin_bar_menu' ) }
					label={ __( 'Menu', 'syntatis-feature-flipper' ) }
					description={ __(
						'Unchecked menu items will be removed from the Admin Bar.',
						'syntatis-feature-flipper'
					) }
					isDisabled={ Boolean( getOptionLock( 'admin_bar_menu' ) ) }
					{ ...inputProps( 'admin_bar_menu' ) }
				>
					{ menu.map( ( id ) => (
						<Checkbox
							key={ id }
							value={ id }
							label={ <code>{ id }</code> }
						/>
					) ) }
				</CheckboxGroup>
			</Details>
		</SwitchFieldset>
	);
};
