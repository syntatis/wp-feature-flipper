<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use Faker\Factory;
use Faker\Generator;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Features\Comments;
use Syntatis\FeatureFlipper\Modules\General;
use Syntatis\Tests\WithAdminBar;
use Syntatis\Tests\WPTestCase;
use WP_Block_Type_Registry;
use WP_Comment_Query;
use WP_REST_Request;

use function sprintf;
use function version_compare;

use const PHP_INT_MAX;

/**
 * @group feature-comments
 * @group module-general
 */
class CommentsTest extends WPTestCase
{
	use WithAdminBar;

	private Hook $hook;
	private Comments $instance;
	private Generator $faker;

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function set_up(): void
	{
		parent::set_up();

		$this->hook = new Hook();
		$this->instance = new Comments();
		$this->instance->hook($this->hook);
		$this->faker = Factory::create();

		register_post_type(
			'product',
			[
				'public' => true,
				'show_in_rest' => true,
				'supports' => ['comments', 'trackbacks'],
			],
		);
	}

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function tear_down(): void
	{
		unset($GLOBALS['pagenow']);
		unregister_post_type('product');
		self::tearDownAdminBar();

		parent::tear_down();
	}

	/** @testdox should have callback attached to hooks */
	public function testHook(): void
	{
		// Reload the hooks.
		$this->instance->hook($this->hook);

		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('rest_comment_query', [$this->instance, 'filterRestCommentQuery']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('rest_request_before_callbacks', [$this->instance, 'filterRestRequest']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('xmlrpc_methods', [$this->instance, 'filterXmlrpcMethods']));

		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('admin_bar_menu', [$this->instance, 'removeAdminBarMenu']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('admin_init', [$this->instance, 'removePostTypeSupport']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('admin_menu', [$this->instance, 'removeAdminMenu']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('do_meta_boxes', [$this->instance, 'removePostMetabox']));

		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('init', [$this->instance, 'unregisterBlocksServer']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('enqueue_block_editor_assets', [$this->instance, 'unregisterBlocksClient']));

		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('comments_pre_query', [$this->instance, 'filterCommentsPreQuery']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('wp_count_comments', [$this->instance, 'filterCommentsCount']));

		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('comments_array', [$this->instance, 'filterCommentsArray']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('comments_open', [$this->instance, 'filterCommentsOpen']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('get_comments_number', [$this->instance, 'filterGetCommentsNumber']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('pings_open', [$this->instance, 'filterPingsOpen']));

		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('feed_links_show_comments_feed', '__return_false'));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('post_comments_feed_link', '__return_empty_string'));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('post_comments_feed_link_html', '__return_empty_string'));
	}

	/** @testdox should remove "comments" support from selected post types */
	public function testRemovePostTypeSupport(): void
	{
		$this->assertTrue(post_type_supports('page', 'comments'));
		$this->assertTrue(post_type_supports('post', 'comments'));
		$this->assertTrue(post_type_supports('post', 'trackbacks'));
		$this->assertTrue(post_type_supports('product', 'comments'));
		$this->assertTrue(post_type_supports('product', 'trackbacks'));

		$this->instance->removePostTypeSupport();

		$this->assertFalse(post_type_supports('post', 'comments'));
		$this->assertFalse(post_type_supports('page', 'comments'));
		$this->assertFalse(post_type_supports('page', 'trackbacks'));

		// WooCommerce product post type should not be affected.
		$this->assertTrue(post_type_supports('product', 'comments'));
		$this->assertTrue(post_type_supports('product', 'trackbacks'));
	}

	/**
	 * @dataProvider dataRemovePostMetabox
	 * @testdox should remove "comments" metabox from the selected post types
	 */
	public function testRemovePostMetabox(string $postType): void
	{
		add_meta_box('commentstatusdiv', 'Discussion', static fn () => '', $postType, 'normal');
		add_meta_box('commentsdiv', 'Comments', static fn () => '', $postType, 'normal');

		$this->instance->removePostMetabox($postType);

		$wpMetaboxes = (array) ($GLOBALS['wp_meta_boxes'] ?? []);

		$this->assertFalse($wpMetaboxes[$postType]['normal']['default']['commentstatusdiv']);
		$this->assertFalse($wpMetaboxes[$postType]['normal']['default']['commentsdiv']);
	}

	public static function dataRemovePostMetabox(): iterable
	{
		yield 'post' => ['post'];
		yield 'page' => ['page'];
	}

	/**
	 * @dataProvider dataRemovePostMetaboxExcluded
	 * @testdox should not remove "comments" metabox from the selected post types
	 */
	public function testRemovePostMetaboxExcluded(string $postType): void
	{
		add_meta_box('commentstatusdiv', 'Discussion', static fn () => '', $postType, 'normal');
		add_meta_box('commentsdiv', 'Comments', static fn () => '', $postType, 'normal');

		$this->instance->removePostMetabox($postType);

		$wpMetaboxes = (array) ($GLOBALS['wp_meta_boxes'] ?? []);

		$this->assertArrayHasKey('commentstatusdiv', $wpMetaboxes[$postType]['normal']['default']);
		$this->assertArrayHasKey('commentsdiv', $wpMetaboxes[$postType]['normal']['default']);
	}

	public static function dataRemovePostMetaboxExcluded(): iterable
	{
		yield 'product' => ['product'];
	}

	/** @testdox should remove "comments" menu in the admin bar */
	public function testRemoveAdminBarMenu(): void
	{
		wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
		self::setUpAdminBar();

		$wpAdminBar = $GLOBALS['wp_admin_bar'];

		$this->assertNull($wpAdminBar->get_node('comments'));
	}

	/**
	 * @group test
	 * @testdox should remove comments-related block from core
	 */
	public function testUnregisterBlocksServer(): void
	{
		$commentBlocks = [
			'core/comment-author-name',
			'core/comment-content',
			'core/comment-date',
			'core/comment-edit-link',
			'core/comment-reply-link',
			'core/comment-template',
			'core/comments-pagination',
			'core/comments-pagination-next',
			'core/comments-pagination-numbers',
			'core/comments-pagination-previous',
			'core/comments-title',
			'core/latest-comments',
			'core/post-comments-form',
			'core/post-comments',
		];

		if (version_compare($GLOBALS['wp_version'], '6.1', '>=')) {
			/** @see https://github.com/WordPress/WordPress/blob/712a4ea227fee52af3106072b5b3e51e82c2449a/wp-includes/blocks/comments.php#L8-L27 */
			$commentBlocks[] = 'core/comments';
		}

		$instance = WP_Block_Type_Registry::get_instance();

		foreach ($commentBlocks as $blockName) {
			$this->assertTrue($instance->is_registered($blockName), 'Block ' . $blockName . ' should be registered');
		}

		$this->instance->unregisterBlocksServer();

		foreach ($commentBlocks as $blockName) {
			$this->assertFalse($instance->is_registered($blockName), 'Block ' . $blockName . ' should not be registered');
		}
	}

	/** @testdox should filter out the comments-related xmlrpc methods */
	public function testFilterXmlrpcMethods(): void
	{
		$methods = $this->instance->filterXmlrpcMethods([
			'wp.deleteComment' => 'wp_deleteComment',
			'wp.editComment' => 'wp_deleteComment',
			'wp.getComment' => 'wp_getComment',
			'wp.getCommentCount' => 'wp_deleteComment',
			'wp.getCommentStatusList' => 'wp_deleteComment',
			'wp.getComments' => 'wp_deleteComment',
			'wp.newComment' => 'wp_deleteComment',
			'wp.newPost' => 'wp_newPost',
		]);

		$this->assertArrayNotHasKey('wp.deleteComment', $methods);
		$this->assertArrayNotHasKey('wp.editComment', $methods);
		$this->assertArrayNotHasKey('wp.getComment', $methods);
		$this->assertArrayNotHasKey('wp.getCommentCount', $methods);
		$this->assertArrayNotHasKey('wp.getCommentStatusList', $methods);
		$this->assertArrayNotHasKey('wp.getComments', $methods);
		$this->assertArrayNotHasKey('wp.newComment', $methods);
		$this->assertArrayHasKey('wp.newPost', $methods);
	}

	/** @testdox should keep the shared comment rest routes registered */
	public function testRestRoutesRemainRegistered(): void
	{
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey('/wp/v2/comments', $routes);
		$this->assertArrayHasKey('/wp/v2/comments/(?P<id>[\d]+)', $routes);
	}

	/** @testdox should restrict rest comment queries to the excluded post types */
	public function testFilterRestCommentQuery(): void
	{
		$args = $this->instance->filterRestCommentQuery(['post__in' => [123]]);

		$this->assertSame(['post__in' => [123], 'post_type' => ['product']], $args);
	}

	/** @testdox should list product comments through the rest api */
	public function testRestListProductComments(): void
	{
		$productId = self::factory()->post->create(['post_type' => 'product']);
		$postId = self::factory()->post->create(['post_type' => 'post']);
		$productCommentId = self::factory()->comment->create([
			'comment_post_ID' => $productId,
			'comment_content' => 'Product review',
			'comment_approved' => 1,
		]);
		$postCommentId = self::factory()->comment->create([
			'comment_post_ID' => $postId,
			'comment_content' => 'Post comment',
			'comment_approved' => 1,
		]);

		$request = new WP_REST_Request('GET', '/wp/v2/comments');
		$request->set_query_params(['post' => [$productId]]);
		$response = rest_do_request($request);

		$this->assertSame(200, $response->get_status());
		$this->assertSame([$productCommentId], wp_list_pluck($response->get_data(), 'id'));

		// Comments on disabled post types are not listed.
		$request = new WP_REST_Request('GET', '/wp/v2/comments');
		$request->set_query_params(['post' => [$postId]]);
		$response = rest_do_request($request);

		$this->assertSame(200, $response->get_status());
		$this->assertSame([], $response->get_data());

		// Without a post filter, comments on disabled post types are excluded.
		$request = new WP_REST_Request('GET', '/wp/v2/comments');
		$response = rest_do_request($request);
		$commentIds = wp_list_pluck($response->get_data(), 'id');

		$this->assertSame(200, $response->get_status());
		$this->assertContains($productCommentId, $commentIds);
		$this->assertNotContains($postCommentId, $commentIds);
	}

	/** @testdox should allow product reviews to be created through the rest api */
	public function testRestCreateProductReview(): void
	{
		wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
		$productId = self::factory()->post->create(['post_type' => 'product']);

		$request = new WP_REST_Request('POST', '/wp/v2/comments');
		$request->set_body_params([
			'post' => $productId,
			'content' => 'A product review.',
		]);
		$response = rest_do_request($request);

		$this->assertSame(201, $response->get_status());
		$this->assertSame($productId, $response->get_data()['post']);
	}

	/** @testdox should allow product review updates and deletes through the rest api */
	public function testRestUpdateAndDeleteProductReview(): void
	{
		wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
		$productId = self::factory()->post->create(['post_type' => 'product']);
		$commentId = self::factory()->comment->create([
			'comment_post_ID' => $productId,
			'comment_content' => 'Product review',
			'comment_approved' => 1,
		]);

		$request = new WP_REST_Request('PUT', sprintf('/wp/v2/comments/%d', $commentId));
		$request->set_body_params(['content' => 'Updated product review.']);
		$response = rest_do_request($request);

		$this->assertSame(200, $response->get_status());

		$request = new WP_REST_Request('DELETE', sprintf('/wp/v2/comments/%d', $commentId));
		$request->set_param('force', true);
		$response = rest_do_request($request);

		$this->assertSame(200, $response->get_status());
	}

	/** @testdox should block rest comment requests on disabled post types */
	public function testRestBlockCommentsOnDisabledPostTypes(): void
	{
		wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
		$postId = self::factory()->post->create(['post_type' => 'post']);
		$commentId = self::factory()->comment->create([
			'comment_post_ID' => $postId,
			'comment_content' => 'Post comment',
			'comment_approved' => 1,
		]);

		$request = new WP_REST_Request('POST', '/wp/v2/comments');
		$request->set_body_params([
			'post' => $postId,
			'content' => 'Blocked comment.',
		]);
		$response = rest_do_request($request);

		$this->assertSame(403, $response->get_status());
		$this->assertSame('rest_comment_disabled', $response->get_data()['code']);

		$response = rest_do_request(new WP_REST_Request('GET', sprintf('/wp/v2/comments/%d', $commentId)));

		$this->assertSame(403, $response->get_status());
		$this->assertSame('rest_comment_disabled', $response->get_data()['code']);
	}

	/** @testdox should return empty array if the comments feature is disabled */
	public function testFilterCommentsQueryOnDashboard(): void
	{
		wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
		set_current_screen('dashboard');

		// phpcs:ignore
		$GLOBALS['pagenow'] = 'index.php';

		$this->assertTrue(is_admin());
		$this->assertSame([], $this->instance->filterCommentsPreQuery([1], new WP_Comment_Query(['post_type' => ''])));
		$this->assertSame([], $this->instance->filterCommentsPreQuery([1], new WP_Comment_Query(['post_type' => 'post'])));

		// Post type is excluded.
		$this->assertSame([1], $this->instance->filterCommentsPreQuery([1], new WP_Comment_Query(['post_type' => 'product'])));
	}

	/** @testdox should return inherited value if the comments feature is disabled */
	public function testFilterCommentsQueryNotOnDashboard(): void
	{
		$postId = self::factory()->post->create(['post_type' => 'post']);
		$productId = self::factory()->post->create(['post_type' => 'product']);

		$this->assertFalse(is_admin());
		$this->assertSame(
			[],
			$this->instance->filterCommentsPreQuery(
				[1],
				new WP_Comment_Query([
					'post_type' => 'post',
					'post_id' => $postId,
				]),
			),
		);
		$this->assertSame(
			[],
			$this->instance->filterCommentsPreQuery(
				[1],
				new WP_Comment_Query([
					'post_type' => 'post',
					'post_id' => $postId,
				]),
			),
		);

		// Post type is excluded.
		$this->assertSame(
			[1],
			$this->instance->filterCommentsPreQuery(
				[1],
				new WP_Comment_Query([
					'post_type' => 'product',
					'post_id' => $productId,
				]),
			),
		);

		// Without ID.
		$this->assertSame(
			[],
			$this->instance->filterCommentsPreQuery(
				[1],
				new WP_Comment_Query(['post_type' => 'post']),
			),
		);

		$this->assertSame(
			[1],
			$this->instance->filterCommentsPreQuery(
				[1],
				new WP_Comment_Query(['post_type' => 'product']),
			),
		);
	}

	/** @testdox should filter out the comments count when queried on the dashboard */
	public function testFilterCommentsCountOnDashboard(): void
	{
		wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
		set_current_screen('dashboard');
		$GLOBALS['pagenow'] = 'index.php'; // phpcs:ignore

		$postId = self::factory()->post->create(['post_type' => 'post']);
		$productId = self::factory()->post->create(['post_type' => 'product']);

		$this->assertTrue(is_admin());
		$this->assertEquals(
			(object) [
				'approved' => 0,
				'awaiting_moderation' => 0,
				'spam' => 0,
				'trash' => 0,
				'post-trashed' => 0,
				'total_comments' => 0,
				'all' => 0,
				'moderated' => 0,
			],
			$this->instance->filterCommentsCount(
				[
					'approved' => 2,
					'awaiting_moderation' => 0,
					'spam' => 0,
					'trash' => 0,
					'post-trashed' => 0,
					'total_comments' => 0,
					'all' => 2,
					'moderated' => 0,
				],
				$postId,
			),
		);

		// Post type is excluded.
		$this->assertEquals(
			(object) [
				'approved' => 3,
				'awaiting_moderation' => 0,
				'spam' => 0,
				'trash' => 0,
				'post-trashed' => 0,
				'total_comments' => 0,
				'all' => 3,
				'moderated' => 0,
			],
			$this->instance->filterCommentsCount(
				[
					'approved' => 3,
					'awaiting_moderation' => 0,
					'spam' => 0,
					'trash' => 0,
					'post-trashed' => 0,
					'total_comments' => 0,
					'all' => 3,
					'moderated' => 0,
				],
				$productId,
			),
		);
	}

	/** @testdox should filter out the comments count when queried outside the dashboard */
	public function testFilterCommentsCountOutsideDashboard(): void
	{
		$postId = self::factory()->post->create(['post_type' => 'post']);
		$productId = self::factory()->post->create(['post_type' => 'product']);

		$this->assertFalse(is_admin());
		$this->assertEquals(
			(object) [
				'approved' => 0,
				'awaiting_moderation' => 0,
				'spam' => 0,
				'trash' => 0,
				'post-trashed' => 0,
				'total_comments' => 0,
				'all' => 0,
				'moderated' => 0,
			],
			$this->instance->filterCommentsCount(
				[
					'approved' => 2,
					'awaiting_moderation' => 0,
					'spam' => 0,
					'trash' => 0,
					'post-trashed' => 0,
					'total_comments' => 0,
					'all' => 2,
					'moderated' => 0,
				],
				$postId,
			),
		);

		// Post type is excluded.
		$this->assertEquals(
			(object) [
				'approved' => 3,
				'awaiting_moderation' => 0,
				'spam' => 0,
				'trash' => 0,
				'post-trashed' => 0,
				'total_comments' => 0,
				'all' => 3,
				'moderated' => 0,
			],
			$this->instance->filterCommentsCount(
				[
					'approved' => 3,
					'awaiting_moderation' => 0,
					'spam' => 0,
					'trash' => 0,
					'post-trashed' => 0,
					'total_comments' => 0,
					'all' => 3,
					'moderated' => 0,
				],
				$productId,
			),
		);
	}

	/**
	 * @dataProvider dataFilterCommentsArray
	 * @testdox should empty comments array
	 */
	public function testFilterCommentsArray(string $postType, array $expect): void
	{
		$postId = self::factory()->post->create(['post_type' => $postType]);

		$this->assertSame($expect, $this->instance->filterCommentsArray([1], $postId));
	}

	public static function dataFilterCommentsArray(): iterable
	{
		yield 'post' => ['post', []];
		yield 'product' => ['product', [1]];
	}

	/**
	 * @dataProvider dataFilterCommentsOpen
	 * @testdox should open or close comments
	 */
	public function testFilterCommentsOpen(string $postType, bool $expect): void
	{
		$postId = self::factory()->post->create(['post_type' => $postType]);

		$this->assertSame($expect, $this->instance->filterCommentsOpen(true, $postId));
	}

	public static function dataFilterCommentsOpen(): iterable
	{
		yield 'post' => ['post', false];
		yield 'product' => ['product', true];
	}

	/**
	 * @dataProvider dataFilterPingsOpen
	 * @testdox should open or close pings
	 */
	public function testFilterPingsOpen(string $postType, bool $expect): void
	{
		$postId = self::factory()->post->create(['post_type' => $postType]);

		$this->assertSame($expect, $this->instance->filterPingsOpen(true, $postId));
	}

	public static function dataFilterPingsOpen(): iterable
	{
		yield 'post' => ['post', false];
		yield 'product' => ['product', true];
	}

	/**
	 * @dataProvider dataFilterGetCommentsNumber
	 * @testdox should return the number of comments or 0
	 */
	public function testFilterGetCommentsNumber(string $postType, int $expect): void
	{
		$postId = self::factory()->post->create(['post_type' => $postType]);

		$this->assertSame($expect, $this->instance->filterGetCommentsNumber(2, $postId));
	}

	public static function dataFilterGetCommentsNumber(): iterable
	{
		yield 'post' => ['post', 0];
		yield 'product' => ['product', 2];
	}

	/** @testdox should ignore filter and action values with unexpected types */
	public function testUnexpectedTypes(): void
	{
		$this->assertSame('invalid', $this->instance->filterXmlrpcMethods('invalid'));
		$this->assertSame('invalid', $this->instance->filterRestCommentQuery('invalid'));
		$this->assertSame('result', $this->instance->filterRestRequest('result', 'invalid', 'invalid'));
		$this->assertSame('invalid', $this->instance->filterCommentsPreQuery('invalid', new WP_Comment_Query()));
		$this->assertSame([1], $this->instance->filterCommentsPreQuery([1], 'invalid'));
		$this->assertSame('invalid', $this->instance->filterCommentsCount('invalid', 'not-a-post-id'));
		$this->assertSame('invalid', $this->instance->filterCommentsArray('invalid', 0));
		$this->assertSame('invalid', $this->instance->filterCommentsOpen('invalid', 0));
		$this->assertSame('invalid', $this->instance->filterPingsOpen('invalid', 0));
		$this->assertSame('invalid', $this->instance->filterGetCommentsNumber('invalid', 0));

		$this->instance->removePostMetabox(['invalid']);
		$this->instance->removeAdminBarMenu('invalid');
	}
}
