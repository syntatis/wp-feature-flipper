<?php
/**
 * Render the MCP help tab content.
 *
 * The ability namespace is passed through `$args` so the rendered list
 * matches the abilities registered by `FeatureAbilities`.
 */

declare(strict_types=1);

?>
<p>
	<?php
	echo wp_kses_post(
		sprintf(
			/* translators: %s: The name of the WordPress MCP Adapter plugin. */
			esc_html__('Feature Flipper registers abilities with the WordPress Abilities API when it is available. These abilities can be used with the official %s so MCP-compatible AI assistants can inspect and manage the plugin settings.', 'syntatis-feature-flipper'),
			'<a href="https://wordpress.org/plugins/mcp-adapter/" target="_blank" rel="noopener">' . esc_html__('WordPress MCP Adapter', 'syntatis-feature-flipper') . '</a>',
		),
	);
	?>
</p>
<ul>
	<li>
		<code><?php echo esc_html($args['namespace'] . '/list'); ?></code>:
		<?php esc_html_e('Lists the Feature Flipper features with their state, supported options, and whether they can be modified.', 'syntatis-feature-flipper'); ?>
	</li>
	<li>
		<code><?php echo esc_html($args['namespace'] . '/get'); ?></code>:
		<?php esc_html_e('Retrieves the current configuration of a Feature Flipper feature, including its options, defaults, and locked state.', 'syntatis-feature-flipper'); ?>
	</li>
	<li>
		<code><?php echo esc_html($args['namespace'] . '/update'); ?></code>:
		<?php esc_html_e('Updates one or more options of a Feature Flipper feature, including enabling or disabling the feature.', 'syntatis-feature-flipper'); ?>
	</li>
</ul>
<p>
	<?php esc_html_e('Using the abilities requires the manage_options capability. Settings defined by a constant remain read-only, and attempts to change them return an error.', 'syntatis-feature-flipper'); ?>
</p>
<p>
	<?php esc_html_e('The MCP Adapter is optional. Feature Flipper continues to work normally when the adapter is not installed or the Abilities API is unavailable.', 'syntatis-feature-flipper'); ?>
</p>
