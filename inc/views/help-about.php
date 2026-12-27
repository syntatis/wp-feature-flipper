<?php
/**
 * Render the About help tab content.
 */

declare(strict_types=1);

?>
<p>
	<?php
	echo wp_kses_post(
		sprintf(
			/* translators: %s: The link to the plugin page in WordPress.org. */
			esc_html__('This setting page is provided by %s plugin.', 'syntatis-feature-flipper'),
			'<strong><a href="https://wordpress.org/plugins/syntatis-feature-flipper/" target="blank" rel="noopener">Feature Flipper</a></strong>',
		),
	);
	?>
</p>
<p>
	<?php esc_html_e('Here, you can manage some of the core WordPress features like Comments, the Block Editor (Gutenberg), Emojis, XML-RPC, Feeds, Updates, Automatic Updates, Cron, Heartbeat, and more. If you don\'t need certain features, you can easily toggle them off or customize their behavior.', 'syntatis-feature-flipper'); ?>
</p>
<p>
	<?php esc_html_e('The plugin also includes additional utility features, which you can enable or disable as needed in this setting page as well.', 'syntatis-feature-flipper'); ?>
</p>
