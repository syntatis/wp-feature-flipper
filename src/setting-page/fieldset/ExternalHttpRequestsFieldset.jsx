/* eslint-disable jsx-a11y/label-has-associated-control -- Handled by the `labelProps` */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import { Switch, TextArea } from '@syntatis/kubrick';
import { useSettingsContext } from '../form';
import { HelpContent, HelpTip } from '../components';
import styles from './styles.module.scss';

export const ExternalHttpRequestsFieldset = () => {
	const { getOption, getOptionName, inputProps, labelProps, inlineData } =
		useSettingsContext();

	const feature = inlineData.features?.externalHttpRequests || {};
	const isLocked = feature.isLocked === true;
	const isHostsLocked = feature.isHostsLocked === true;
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
						{ isLocked ? (
							<HelpContent>
								<p>
									{ __(
										'This setting is currently locked because it is managed by the "WP_HTTP_BLOCK_EXTERNAL" constant.',
										'syntatis-feature-flipper'
									) }
								</p>
								<p>
									{ __(
										'To manage external HTTP requests here, remove or update the constant.',
										'syntatis-feature-flipper'
									) }
								</p>
							</HelpContent>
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
									? __(
											'This list is currently managed by the "WP_ACCESSIBLE_HOSTS" constant.',
											'syntatis-feature-flipper'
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
