<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Features;

use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Facades\App;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Helpers\Admin;
use WP_Admin_Bar;
use WP_Block_Type_Registry;
use WP_Comment;
use WP_Comment_Query;
use WP_Error;
use WP_REST_Comments_Controller;
use WP_REST_Request;

use function in_array;
use function is_array;
use function is_bool;
use function is_int;
use function is_numeric;
use function is_readable;
use function is_string;
use function remove_post_type_support;
use function strip_tags;

use const PHP_INT_MAX;

final class Comments implements Hookable
{
	private const EXCLUDE_POST_TYPES = ['product'];

	public function hook(Hook $hook): void
	{
		$hook->addFilter('rest_comment_query', [$this, 'filterRestCommentQuery'], PHP_INT_MAX);
		$hook->addFilter('rest_request_before_callbacks', [$this, 'filterRestRequest'], PHP_INT_MAX, 3);
		$hook->addFilter('xmlrpc_methods', [$this, 'filterXmlrpcMethods'], PHP_INT_MAX);

		/**
		 * Remove comments UI from the admin area.
		 */
		$hook->addAction('admin_bar_menu', [$this, 'removeAdminBarMenu'], PHP_INT_MAX);
		$hook->addAction('admin_init', [$this, 'removePostTypeSupport'], PHP_INT_MAX);
		$hook->addAction('admin_menu', [$this, 'removeAdminMenu'], PHP_INT_MAX);
		$hook->addAction('do_meta_boxes', [$this, 'removePostMetabox'], PHP_INT_MAX);

		/**
		 * Remove Core comments blocks from the block editor.
		 */
		$hook->addAction('init', [$this, 'unregisterBlocksServer'], PHP_INT_MAX);
		$hook->addAction('enqueue_block_editor_assets', [$this, 'unregisterBlocksClient'], PHP_INT_MAX);

		/**
		 * Modify the comments query to prevent comments from being displayed in the
		 * admin "Dashboard".
		 */
		$hook->addFilter('comments_pre_query', [$this, 'filterCommentsPreQuery'], PHP_INT_MAX, 2);
		$hook->addFilter('wp_count_comments', [$this, 'filterCommentsCount'], PHP_INT_MAX, 2);

		/**
		 * Prevent comments from being displayed on the theme template.
		 *
		 * @see https://github.com/WordPress/WordPress/blob/master/wp-includes/comment-template.php
		 */
		$hook->addFilter('comments_array', [$this, 'filterCommentsArray'], PHP_INT_MAX, 2);
		$hook->addFilter('comments_open', [$this, 'filterCommentsOpen'], PHP_INT_MAX, 2);
		$hook->addFilter('get_comments_number', [$this, 'filterGetCommentsNumber'], PHP_INT_MAX, 2);
		$hook->addFilter('pings_open', [$this, 'filterPingsOpen'], PHP_INT_MAX, 2);

		/**
		 * Handle feed links and page for comments.
		 */
		$hook->addFilter('feed_links_show_comments_feed', '__return_false', PHP_INT_MAX, 2);
		$hook->addFilter('post_comments_feed_link', '__return_empty_string', PHP_INT_MAX);
		$hook->addFilter('post_comments_feed_link_html', '__return_empty_string', PHP_INT_MAX);
	}

	public function removePostTypeSupport(): void
	{
		foreach (get_post_types_by_support('comments') as $postType) {
			if (in_array($postType, self::EXCLUDE_POST_TYPES, true)) {
				continue;
			}

			remove_post_type_support($postType, 'comments');
			remove_post_type_support($postType, 'trackbacks');
		}
	}

	/** @param mixed $postType The post type identifier. */
	public function removePostMetabox($postType): void
	{
		if (! is_string($postType) || in_array($postType, self::EXCLUDE_POST_TYPES, true)) {
			return;
		}

		remove_meta_box('commentstatusdiv', $postType, 'normal');
		remove_meta_box('commentsdiv', $postType, 'normal');
	}

	public function removeAdminMenu(): void
	{
		if (Admin::isScreen('comment.php') || Admin::isScreen('edit-comments.php')) {
			wp_die(
				esc_html__('Comments are disabled.', 'syntatis-feature-flipper'),
				esc_html(strip_tags(get_admin_page_title())),
				['response' => 403],
			);
		}

		remove_menu_page('edit-comments.php');

		if (Admin::isScreen('options-discussion.php')) {
			wp_die(
				esc_html__('Comments are disabled.', 'syntatis-feature-flipper'),
				esc_html(strip_tags(get_admin_page_title())),
				['response' => 403],
			);
		}

		remove_submenu_page('options-general.php', 'options-discussion.php');
	}

	/** @param mixed $wpAdminBar The admin bar instance. */
	public function removeAdminBarMenu($wpAdminBar): void
	{
		if (! $wpAdminBar instanceof WP_Admin_Bar) {
			return;
		}

		$wpAdminBar->remove_node('comments');
	}

	public function unregisterBlocksServer(): void
	{
		$blocks = WP_Block_Type_Registry::get_instance()->get_all_registered();
		$commentBlocks = [
			'core/comment-author-name',
			'core/comment-content',
			'core/comment-date',
			'core/comment-edit-link',
			'core/comment-reply-link',
			'core/comment-template',
			'core/comments',
			'core/comments-pagination',
			'core/comments-pagination-next',
			'core/comments-pagination-numbers',
			'core/comments-pagination-previous',
			'core/comments-title',
			'core/latest-comments',
			'core/post-comments-form',
			'core/post-comments',
		];

		foreach ($commentBlocks as $block) {
			if (! isset($blocks[$block])) {
				continue;
			}

			unregister_block_type($block);
		}
	}

	public function unregisterBlocksClient(): void
	{
		$assetFile = App::dir('dist/assets/comments/index.asset.php');

		/** @phpstan-var array{dependencies?:list<non-empty-string>,version?:string} $asset */
		$asset = is_readable($assetFile) ? require $assetFile : [];
		$asset['dependencies'] ??= [];
		$asset['version'] ??= null;

		wp_enqueue_script(
			App::name() . '-comments',
			App::url('dist/assets/comments/index.js'),
			$asset['dependencies'],
			$asset['version'],
			true,
		);
	}

	/**
	 * @see https://github.com/WordPress/WordPress/blob/mster/wp-includes/class-wp-xmlrpc-server.php#L70 For the full list of XML-RPC methods.
	 *
	 * @param mixed $methods
	 *
	 * @return mixed
	 */
	public function filterXmlrpcMethods($methods)
	{
		if (! is_array($methods)) {
			return $methods;
		}

		unset($methods['wp.deleteComment']);
		unset($methods['wp.editComment']);
		unset($methods['wp.getComment']);
		unset($methods['wp.getCommentCount']);
		unset($methods['wp.getCommentStatusList']);
		unset($methods['wp.getComments']);
		unset($methods['wp.newComment']);

		return $methods;
	}

	/**
	 * Restricts REST comment queries to post types excluded from the
	 * Comments feature.
	 *
	 * The shared `/wp/v2/comments` routes remain registered so post types
	 * that are excluded, such as the WooCommerce product reviews, keep
	 * working. This filter prevents comments on any other post type
	 * from being listed.
	 *
	 * @param mixed $args Arguments for `WP_Comment_Query`.
	 *
	 * @return mixed
	 */
	public function filterRestCommentQuery($args)
	{
		if (! is_array($args)) {
			return $args;
		}

		$args['post_type'] = self::EXCLUDE_POST_TYPES;

		return $args;
	}

	/**
	 * Blocks REST comment requests for post types disabled by the feature.
	 *
	 * Requests to read, create, update, or delete comments on excluded
	 * post types remain accessible. All other comment requests will
	 * be rejected before the REST controller handles them.
	 *
	 * @param mixed $response
	 * @param mixed $handler
	 * @param mixed $request
	 *
	 * @return mixed
	 */
	public function filterRestRequest($response, $handler, $request)
	{
		if (is_wp_error($response)) {
			return $response;
		}

		if (! is_array($handler) || ! $request instanceof WP_REST_Request) {
			return $response;
		}

		$callback = $handler['callback'] ?? null;

		if (! is_array($callback) || ! isset($callback[0], $callback[1])) {
			return $response;
		}

		if (! ($callback[0] instanceof WP_REST_Comments_Controller)) {
			return $response;
		}

		if ($callback[1] === 'get_items') {
			return $response;
		}

		$postIds = [];
		$commentId = $request->get_param('id');

		if (is_numeric($commentId)) {
			$comment = get_comment((int) $commentId);

			// phpcs:disable Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps -- WordPress core variable.
			if ($comment instanceof WP_Comment && (int) $comment->comment_post_ID > 0) {
				$postIds[] = (int) $comment->comment_post_ID;
			}
			// phpcs:enable
		}

		$post = $request->get_param('post');

		if (is_numeric($post)) {
			$postId = (int) $post;

			if ($postId > 0) {
				$postIds[] = $postId;
			}
		} elseif (is_array($post)) {
			foreach ($post as $postId) {
				if (! is_numeric($postId) || (int) $postId < 1) {
					continue;
				}

				$postIds[] = (int) $postId;
			}
		}

		foreach ($postIds as $postId) {
			if (in_array(get_post_type($postId), self::EXCLUDE_POST_TYPES, true)) {
				continue;
			}

			return new WP_Error(
				'rest_comment_disabled',
				__('Comments are disabled.', 'syntatis-feature-flipper'),
				['status' => 403],
			);
		}

		return $response;
	}

	/**
	 * @param mixed $comments
	 * @param mixed $query
	 *
	 * @return mixed
	 */
	public function filterCommentsPreQuery($comments, $query)
	{
		if (! $query instanceof WP_Comment_Query || (! is_array($comments) && $comments !== null)) {
			return $comments;
		}

		// phpcs:disable Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps -- WordPress core variable.
		$postType = $query->query_vars['post_type'] ?? '';
		$postId = $query->query_vars['post_id'] ?? 0;
		// phpcs:enable

		$postId = is_numeric($postId) ? absint($postId) : null;

		if (! is_int($postId)) {
			return $comments;
		}

		$postIdType = (string) get_post_type($postId);
		$postType = is_string($postType) ? $postType : $postIdType;

		if (Admin::isScreen('dashboard')) {
			if ($postType === '' || ! in_array($postType, self::EXCLUDE_POST_TYPES, true)) {
				return [];
			}

			return $comments;
		}

		if (! is_admin()) {
			if ((bool) $postType && ! in_array($postType, self::EXCLUDE_POST_TYPES, true)) {
				return [];
			}

			return $comments;
		}

		return $comments;
	}

	/**
	 * Filter the number of comments to show on the "At a glance" widget in the
	 * Dashboard.
	 *
	 * @param mixed $count  The comment count object or array.
	 * @param mixed $postId The post ID.
	 *
	 * @return mixed
	 */
	public function filterCommentsCount($count, $postId)
	{
		if (! is_numeric($postId)) {
			return $count;
		}

		$postId = (int) $postId;

		if (
			(Admin::isScreen('dashboard') && $postId === 0) ||
			! in_array(get_post_type($postId), self::EXCLUDE_POST_TYPES, true)
		) {
			return (object) [
				'approved' => 0,
				'awaiting_moderation' => 0,
				'spam' => 0,
				'trash' => 0,
				'post-trashed' => 0,
				'total_comments' => 0,
				'all' => 0,
				'moderated' => 0,
			];
		}

		return is_array($count) && $count !== [] ? (object) $count : $count;
	}

	/**
	 * Filter the output of comments to be rendered in the theme template.
	 *
	 * @param mixed $comments The comments list.
	 * @param mixed $postId   The post ID.
	 *
	 * @return mixed
	 */
	public function filterCommentsArray($comments, $postId)
	{
		if (! is_array($comments) || ! is_numeric($postId)) {
			return $comments;
		}

		if (! in_array(get_post_type((int) $postId), self::EXCLUDE_POST_TYPES, true)) {
			return [];
		}

		return $comments;
	}

	/**
	 * Filter whether the current post is open for comments.
	 *
	 * @param mixed $isOpen Whether comments are open.
	 * @param mixed $postId The post ID.
	 *
	 * @return mixed
	 */
	public function filterCommentsOpen($isOpen, $postId)
	{
		if (! is_bool($isOpen) || ! is_numeric($postId)) {
			return $isOpen;
		}

		if (! in_array(get_post_type((int) $postId), self::EXCLUDE_POST_TYPES, true)) {
			return false;
		}

		return $isOpen;
	}

	/**
	 * Filter whether the current post is open for pings.
	 *
	 * @param mixed $isOpen Whether pings are open.
	 * @param mixed $postId The post ID.
	 *
	 * @return mixed
	 */
	public function filterPingsOpen($isOpen, $postId)
	{
		if (! is_bool($isOpen) || ! is_numeric($postId)) {
			return $isOpen;
		}

		if (! in_array(get_post_type((int) $postId), self::EXCLUDE_POST_TYPES, true)) {
			return false;
		}

		return $isOpen;
	}

	/**
	 * Filter the number of comments a post has to show on the theme template.
	 *
	 * @param mixed $number The number of comments.
	 * @param mixed $postId The post ID.
	 *
	 * @return mixed
	 */
	public function filterGetCommentsNumber($number, $postId)
	{
		if (! is_numeric($number) || ! is_numeric($postId)) {
			return $number;
		}

		if (! in_array(get_post_type((int) $postId), self::EXCLUDE_POST_TYPES, true)) {
			return 0;
		}

		return (int) $number;
	}
}
