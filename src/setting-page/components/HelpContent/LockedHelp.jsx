import { __, sprintf } from '@wordpress/i18n';
import { HelpContent } from './HelpContent';

const formatSources = ( sources ) => {
	const unique = [ ...new Set( sources.filter( Boolean ) ) ];

	if ( unique.length <= 1 ) {
		return unique.map( ( source ) => `"${ source }"` ).join( '' );
	}

	const last = unique.pop();

	return `${ unique
		.map( ( source ) => `"${ source }"` )
		.join( ', ' ) } and "${ last }"`;
};

export const LockedHelp = ( { sources = [] } ) => {
	const list = Array.isArray( sources ) ? sources : [ sources ];

	return (
		<HelpContent>
			<p>
				{ sprintf(
					/* translators: %s: The constant name that defines the setting, e.g. "AUTOSAVE_INTERVAL". */
					__(
						'This setting is defined by %s in wp-config.php and cannot be changed here.',
						'syntatis-feature-flipper'
					),
					formatSources( list )
				) }
			</p>
			<p>
				{ __(
					'To change this setting here, remove or update the constant.',
					'syntatis-feature-flipper'
				) }
			</p>
		</HelpContent>
	);
};
