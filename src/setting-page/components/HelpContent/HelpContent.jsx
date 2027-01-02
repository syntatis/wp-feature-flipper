import { __ } from '@wordpress/i18n';
import styles from './HelpContent.module.scss';
import { external, Icon } from '@wordpress/icons';

export const HelpContent = ( { children, readmore } ) => {
	return (
		<div className={ styles.root }>
			{ children }
			{ readmore && (
				<p>
					{
					/*
					 * A plain anchor on purpose. The content is rendered in a
					 * tooltip, and React context still flows through the portal,
					 * so any focusable react-aria component here (like kubrick's
					 * `Link`) also attaches the tooltip's trigger ref. That makes
					 * the tooltip position itself relative to this link.
					 */
					}
					<a
						className={ styles.readmore }
						href={ readmore }
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __( 'Read more', 'syntatis-feature-flipper' ) }
						<Icon icon={ external } size={ 18 } />
					</a>
				</p>
			) }
		</div>
	);
};
