/* eslint-disable jsx-a11y/label-has-associated-control -- Handled by the `labelProps` */
import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Switch, TextArea } from '@syntatis/kubrick';
import { useSettingsContext } from '../form';
import { HelpContent, HelpTip, LockedHelp } from '../components';
import { collectLockSources } from '../utils/locks';
import styles from './styles.module.scss';

export const HttpExternalRequestsFieldset = () => {
	const {
		getOption,
		getOptionLock,
		getOptionName,
		inputProps,
		labelProps,
		inlineData,
	} = useSettingsContext();

	const feature = inlineData.features?.externalHttpRequests || {};
	const mainLock = getOptionLock( 'http_external_requests' );
	const hostsLockSource = getOptionLock( 'http_accessible_hosts' );
	const isLocked = Boolean( mainLock );
	const isHostsLocked = Boolean( hostsLockSource );
	const lockedSources = collectLockSources( getOptionLock, [
		'http_external_requests',
		'http_accessible_hosts',
	] );
	const initialAllowed =
		typeof feature.isAllowed === 'boolean'
			? feature.isAllowed
			: getOption( 'http_external_requests' ) !== false;
	const storedHosts = getOption( 'http_accessible_hosts' );
	let hosts = [];

	if ( Array.isArray( feature.hosts ) ) {
		hosts = feature.hosts;
	} else if ( Array.isArray( storedHosts ) ) {
		hosts = storedHosts;
	}

	const [ isAllowed, setAllowed ] = useState( initialAllowed );

	return (
		<tr>
			<th scope="row">
				<span className={ styles.label }>
					<label { ...labelProps( 'http-external-requests' ) }>
						{ __(
							'External HTTP Requests',
							'syntatis-feature-flipper'
						) }
					</label>
					<HelpTip>
						{ lockedSources.length > 0 ? (
							<LockedHelp sources={ lockedSources } />
						) : (
							<HelpContent readmore="https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#block-external-url-requests">
								<p>
									{ __(
										'WordPress makes outbound HTTP requests to external services for updates, translations, Site Health checks, and other integrations.',
										'syntatis-feature-flipper'
									) }
								</p>
								<p>
									{ __(
										'Disabling external requests can improve security, but it may break WordPress features and plugins that rely on external services. Make sure any required hosts are added to the accessible hosts list before disabling it.',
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
					{ ...inputProps( 'http_external_requests' ) }
					className={ styles.field }
					defaultSelected={ initialAllowed }
					onChange={ setAllowed }
					isDisabled={ isLocked }
					label={ __(
						'Allow external requests',
						'syntatis-feature-flipper'
					) }
					description={ __(
						'If switched off, WordPress will not be able to make outbound HTTP requests, except to hosts in the accessible hosts list.',
						'syntatis-feature-flipper'
					) }
				/>
				{ ( ! isAllowed || isHostsLocked ) && (
					<div className={ styles.details }>
						<TextArea
							id={ getOptionName(
								'http_accessible_hosts'
							).replaceAll( '_', '-' ) }
							name={ getOptionName( 'http_accessible_hosts' ) }
							data-list="true"
							label={ __(
								'Accessible Hosts',
								'syntatis-feature-flipper'
							) }
							description={
								isHostsLocked
									? sprintf(
											/* translators: %s: The constant name that defines the list. */
											__(
												'This list is currently managed by the "%s" constant.',
												'syntatis-feature-flipper'
											),
											hostsLockSource
										)
									: __(
											'Enter one host per line. Wildcard entries, such as "*.wordpress.org", are supported.',
											'syntatis-feature-flipper'
										)
							}
							placeholder={
								'api.wordpress.org\ndownloads.wordpress.org'
							}
							defaultValue={ hosts.join( '\n' ) }
							rows={ 5 }
							isCode
							isDisabled={ isHostsLocked }
						/>
					</div>
				) }
			</td>
		</tr>
	);
};
