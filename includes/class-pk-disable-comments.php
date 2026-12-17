<?php
/**
 * Core plugin class for Pk Disable Comments.
 *
 * @package Pk_Disable_Comments
 */

// Restrict direct access to the file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'PK_Disable_Comments' ) ) {

	/**
	 * Main plugin class for Pk Disable Comments.
	 */
	class PK_Disable_Comments {

		/**
		 * Primary option key in wp_options.
		 *
		 * @var string
		 */
		const OPTION_NAME = 'pkdc_options';

		/**
		 * Legacy v1.x option key in wp_options.
		 *
		 * @var string
		 */
		const LEGACY_OPTION_NAME = 'PhpswDCOptions';

		/**
		 * Allowed mode values for comments and pings settings.
		 *
		 * @var array
		 */
		const ALLOWED_MODES = array( 'none', 'open', 'closed', 'custom' );

		/**
		 * Loaded plugin options array.
		 *
		 * @var array
		 */
		public $options = array();

		/**
		 * Comments mode: 'none', 'open', 'closed', or 'custom'.
		 *
		 * @var string
		 */
		public $comments_mode = 'none';

		/**
		 * Post type slugs with comments disabled in 'custom' mode.
		 *
		 * @var array
		 */
		public $comments_post_types = array();

		/**
		 * Trackbacks & pingbacks mode: 'none', 'open', 'closed', or 'custom'.
		 *
		 * @var string
		 */
		public $pings_mode = 'none';

		/**
		 * Post type slugs with trackbacks & pingbacks disabled in 'custom' mode.
		 *
		 * @var array
		 */
		public $pings_post_types = array();

		/**
		 * Tracks whether runtime enforcement hooks have already been registered.
		 *
		 * @var bool
		 */
		private $runtime_hooks_registered = false;

		/**
		 * Returns default plugin option values.
		 *
		 * @return array
		 */
		public static function get_default_options() {
			return array(
				'version'             => defined( 'PKDC_VERSION' ) ? PKDC_VERSION : '2.1',
				'comments_mode'       => 'none',
				'comments_post_types' => array(),
				'pings_mode'          => 'none',
				'pings_post_types'    => array(),
			);
		}

		/**
		 * Migrates legacy v1.x PhpSword Disable Comments options if present.
		 *
		 * @return array|null Migrated options array, or null if no legacy option exists.
		 */
		public static function migrate_legacy_options() {
			$legacy = get_option( self::LEGACY_OPTION_NAME, false );

			if ( ! is_array( $legacy ) ) {
				return null;
			}

			$defaults = self::get_default_options();

			$comments_mode = isset( $legacy['PhpswDCType'] ) ? sanitize_key( $legacy['PhpswDCType'] ) : 'none';
			if ( ! in_array( $comments_mode, self::ALLOWED_MODES, true ) ) {
				$comments_mode = 'none';
			}

			$comments_post_types = array();
			if ( ! empty( $legacy['PhpswDCFrom'] ) && is_array( $legacy['PhpswDCFrom'] ) ) {
				$comments_post_types = array_values(
					array_unique(
						array_filter(
							array_map( 'sanitize_key', $legacy['PhpswDCFrom'] )
						)
					)
				);
			}

			$pings_mode = isset( $legacy['PhpswDCTPType'] ) ? sanitize_key( $legacy['PhpswDCTPType'] ) : 'none';
			if ( ! in_array( $pings_mode, self::ALLOWED_MODES, true ) ) {
				$pings_mode = 'none';
			}

			$pings_post_types = array();
			if ( ! empty( $legacy['PhpswDCTPFrom'] ) && is_array( $legacy['PhpswDCTPFrom'] ) ) {
				$pings_post_types = array_values(
					array_unique(
						array_filter(
							array_map( 'sanitize_key', $legacy['PhpswDCTPFrom'] )
						)
					)
				);
			}

			$migrated = wp_parse_args(
				array(
					'version'             => $defaults['version'],
					'comments_mode'       => $comments_mode,
					'comments_post_types' => $comments_post_types,
					'pings_mode'          => $pings_mode,
					'pings_post_types'    => $pings_post_types,
				),
				$defaults
			);

			update_option( self::OPTION_NAME, $migrated );
			return $migrated;
		}

		/**
		 * Constructor: loads settings and registers only required hooks.
		 */
		public function __construct() {
			$this->load_options();

			// Register admin script strictly on the plugin's own settings page.
			if ( is_admin() ) {
				add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
			}

			// Register runtime hooks only when comments or pings are actively restricted.
			$this->register_runtime_hooks();
		}

		/**
		 * Loads plugin settings from the database, migrating legacy v1.x data if needed.
		 */
		public function load_options() {
			$defaults = self::get_default_options();
			$saved    = get_option( self::OPTION_NAME, false );

			if ( false === $saved ) {
				$migrated = self::migrate_legacy_options();
				$saved    = is_array( $migrated ) ? $migrated : array();
			} elseif ( ! is_array( $saved ) ) {
				$saved = array();
			}

			$options = wp_parse_args( $saved, $defaults );

			$comments_mode = sanitize_key( (string) $options['comments_mode'] );
			$pings_mode    = sanitize_key( (string) $options['pings_mode'] );

			$this->comments_mode       = in_array( $comments_mode, self::ALLOWED_MODES, true ) ? $comments_mode : 'none';
			$this->comments_post_types = is_array( $options['comments_post_types'] )
				? array_values( array_unique( array_filter( array_map( 'sanitize_key', $options['comments_post_types'] ) ) ) )
				: array();

			$this->pings_mode       = in_array( $pings_mode, self::ALLOWED_MODES, true ) ? $pings_mode : 'none';
			$this->pings_post_types = is_array( $options['pings_post_types'] )
				? array_values( array_unique( array_filter( array_map( 'sanitize_key', $options['pings_post_types'] ) ) ) )
				: array();

			$this->options = array(
				'version'             => $defaults['version'],
				'comments_mode'       => $this->comments_mode,
				'comments_post_types' => $this->comments_post_types,
				'pings_mode'          => $this->pings_mode,
				'pings_post_types'    => $this->pings_post_types,
			);
		}

		/**
		 * Registers only the runtime hooks needed for the active plugin configuration.
		 */
		private function register_runtime_hooks() {
			if ( $this->runtime_hooks_registered ) {
				return;
			}
			$this->runtime_hooks_registered = true;

			// Comments disabling hooks.
			if ( 'closed' === $this->comments_mode ) {
				// Remove comment support from all registered post types (Classic & Block Editor).
				add_action( 'init', array( $this, 'disable_all_post_types_comments_support' ), 100 );

				// Close comments and hide existing comment lists/counts on the frontend.
				add_filter( 'comments_open', '__return_false', 20, 2 );
				add_filter( 'comments_array', array( $this, 'return_empty_comments_array' ), 20, 2 );
				add_filter( 'get_comments_number', array( $this, 'return_zero_comments_number' ), 20, 2 );

				// Block direct submissions to wp-comments-post.php.
				add_filter( 'preprocess_comment', array( $this, 'block_comment_submission' ), 1 );

				// Remove comments feeds and block direct access to comment feed URLs.
				add_filter( 'feed_links_show_comments_feed', '__return_false' );
				add_action( 'template_redirect', array( $this, 'block_comment_feeds' ), 9 );

				// Remove inline Recent Comments CSS and unregister the Recent Comments widget.
				add_filter( 'show_recent_comments_widget_style', '__return_false' );
				add_action( 'widgets_init', array( $this, 'unregister_recent_comments_widget' ), 20 );

				// Block comment-related core blocks in block themes (WP 6.x–7.2).
				add_filter( 'render_block', array( $this, 'filter_comment_blocks' ), 10, 2 );

				// Remove comments REST API endpoints.
				add_filter( 'rest_endpoints', array( $this, 'disable_comments_rest_endpoints' ) );

				// Remove comments link from the admin bar.
				add_action( 'admin_bar_menu', array( $this, 'remove_admin_bar_comments' ), 999 );

				// Admin-only cleanup hooks.
				if ( is_admin() ) {
					add_action( 'admin_menu', array( $this, 'hide_comments_admin_menu' ), 999 );
					add_action( 'admin_init', array( $this, 'redirect_comments_admin_pages' ) );
					add_action( 'wp_dashboard_setup', array( $this, 'remove_dashboard_recent_comments' ) );
					add_action( 'add_meta_boxes', array( $this, 'remove_comments_meta_boxes' ), 999 );
					add_filter( 'wp_count_comments', array( $this, 'return_zero_comment_counts' ), 20 );
				}
			} elseif ( 'custom' === $this->comments_mode && ! empty( $this->comments_post_types ) ) {
				add_action( 'init', array( $this, 'disable_selected_post_types_comments_support' ), 100 );
				add_filter( 'comments_open', array( $this, 'filter_custom_comments_open' ), 20, 2 );
				add_filter( 'comments_array', array( $this, 'filter_custom_comments_array' ), 20, 2 );
				add_filter( 'get_comments_number', array( $this, 'filter_custom_comments_number' ), 20, 2 );
				add_filter( 'preprocess_comment', array( $this, 'block_custom_comment_submission' ), 1 );
				add_filter( 'rest_pre_insert_comment', array( $this, 'block_custom_rest_comment' ), 10, 2 );

				if ( is_admin() ) {
					add_action( 'add_meta_boxes', array( $this, 'remove_comments_meta_boxes' ), 999 );
				}
			}

			// Trackbacks & pingbacks disabling hooks.
			if ( 'closed' === $this->pings_mode ) {
				add_action( 'init', array( $this, 'disable_all_post_types_trackbacks_support' ), 100 );
				add_filter( 'pings_open', '__return_false', 20, 2 );
				add_filter( 'wp_headers', array( $this, 'remove_x_pingback_header' ) );
				add_filter( 'xmlrpc_methods', array( $this, 'disable_xmlrpc_pingback_methods' ) );
				add_action( 'pre_ping', array( $this, 'disable_self_pings' ) );
				add_filter( 'preprocess_comment', array( $this, 'block_ping_submission' ), 1 );
			} elseif ( 'custom' === $this->pings_mode && ! empty( $this->pings_post_types ) ) {
				add_action( 'init', array( $this, 'disable_selected_post_types_trackbacks_support' ), 100 );
				add_filter( 'pings_open', array( $this, 'filter_custom_pings_open' ), 20, 2 );
				add_filter( 'preprocess_comment', array( $this, 'block_custom_ping_submission' ), 1 );
			}
		}

		/**
		 * Enqueues lightweight vanilla JS strictly on the plugin's settings page.
		 *
		 * @param string $hook_suffix Current admin page hook suffix.
		 */
		public function enqueue_admin_assets( $hook_suffix ) {
			if ( 'toplevel_page_pk-disable-comments' !== $hook_suffix ) {
				return;
			}

			wp_enqueue_script(
				'pkdc-admin-js',
				PKDC_PLUGIN_URL . 'js/pkdc-admin.js',
				array(),
				PKDC_VERSION,
				true
			);

			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( in_array( $tab, array( 'more-plugins', 'more' ), true ) ) {
				wp_enqueue_style(
					'pkdc-more-plugins-css',
					PKDC_PLUGIN_URL . 'css/pkdc-more-plugins.css',
					array(),
					PKDC_VERSION
				);

				wp_enqueue_script(
					'pkdc-more-plugins-js',
					PKDC_PLUGIN_URL . 'js/pkdc-more-plugins.js',
					array(),
					PKDC_VERSION,
					true
				);
			}
		}

		/**
		 * Returns public post types that can be configured in the settings UI.
		 *
		 * @return array<string, WP_Post_Type>
		 */
		public static function get_selectable_post_types() {
			$post_types = get_post_types( array( 'public' => true ), 'objects' );

			if ( ! is_array( $post_types ) ) {
				return array();
			}

			// Keep built-in post, page, and attachment first, followed by custom public post types.
			$ordered = array();
			foreach ( array( 'post', 'page', 'attachment' ) as $core_type ) {
				if ( isset( $post_types[ $core_type ] ) ) {
					$ordered[ $core_type ] = $post_types[ $core_type ];
					unset( $post_types[ $core_type ] );
				}
			}

			ksort( $post_types );
			$ordered = array_merge( $ordered, $post_types );

			/**
			 * Filters the list of post types shown on the Pk Disable Comments settings page.
			 *
			 * @param array<string, WP_Post_Type> $ordered Associative array of post type objects.
			 */
			return apply_filters( 'pkdc_selectable_post_types', $ordered );
		}

		/**
		 * Checks if comments are disabled for a given post ID in custom mode.
		 *
		 * @param int|WP_Post $post Post ID or WP_Post object.
		 * @return bool
		 */
		public function is_post_type_comments_disabled( $post ) {
			if ( 'closed' === $this->comments_mode ) {
				return true;
			}

			if ( 'custom' !== $this->comments_mode || empty( $this->comments_post_types ) ) {
				return false;
			}

			$post_type = get_post_type( $post );
			return is_string( $post_type ) && in_array( $post_type, $this->comments_post_types, true );
		}

		/**
		 * Checks if trackbacks/pingbacks are disabled for a given post ID.
		 *
		 * @param int|WP_Post $post Post ID or WP_Post object.
		 * @return bool
		 */
		public function is_post_type_pings_disabled( $post ) {
			if ( 'closed' === $this->pings_mode ) {
				return true;
			}

			if ( 'custom' !== $this->pings_mode || empty( $this->pings_post_types ) ) {
				return false;
			}

			$post_type = get_post_type( $post );
			return is_string( $post_type ) && in_array( $post_type, $this->pings_post_types, true );
		}

		/**
		 * Removes 'comments' support from all registered post types.
		 */
		public function disable_all_post_types_comments_support() {
			$post_types = get_post_types( array(), 'names' );
			foreach ( $post_types as $post_type ) {
				if ( post_type_supports( $post_type, 'comments' ) ) {
					remove_post_type_support( $post_type, 'comments' );
				}
			}
		}

		/**
		 * Removes 'comments' support from selected post types in custom mode.
		 */
		public function disable_selected_post_types_comments_support() {
			foreach ( $this->comments_post_types as $post_type ) {
				if ( post_type_supports( $post_type, 'comments' ) ) {
					remove_post_type_support( $post_type, 'comments' );
				}
			}
		}

		/**
		 * Removes 'trackbacks' support from all registered post types.
		 */
		public function disable_all_post_types_trackbacks_support() {
			$post_types = get_post_types( array(), 'names' );
			foreach ( $post_types as $post_type ) {
				if ( post_type_supports( $post_type, 'trackbacks' ) ) {
					remove_post_type_support( $post_type, 'trackbacks' );
				}
			}
		}

		/**
		 * Removes 'trackbacks' support from selected post types in custom mode.
		 */
		public function disable_selected_post_types_trackbacks_support() {
			foreach ( $this->pings_post_types as $post_type ) {
				if ( post_type_supports( $post_type, 'trackbacks' ) ) {
					remove_post_type_support( $post_type, 'trackbacks' );
				}
			}
		}

		/**
		 * Returns an empty comments array when comments are disabled globally.
		 *
		 * @param array $comments Existing comments array.
		 * @param int   $post_id  Post ID.
		 * @return array
		 */
		public function return_empty_comments_array( $comments, $post_id = 0 ) {
			return array();
		}

		/**
		 * Returns zero comments count when comments are disabled globally.
		 *
		 * @param string|int $count   Existing comment count.
		 * @param int        $post_id Post ID.
		 * @return int
		 */
		public function return_zero_comments_number( $count, $post_id = 0 ) {
			return 0;
		}

		/**
		 * Filters comments_open for selected post types in custom mode.
		 *
		 * @param bool $open    Whether comments are open.
		 * @param int  $post_id Post ID.
		 * @return bool
		 */
		public function filter_custom_comments_open( $open, $post_id ) {
			if ( $this->is_post_type_comments_disabled( $post_id ) ) {
				return false;
			}
			return $open;
		}

		/**
		 * Filters comments_array for selected post types in custom mode.
		 *
		 * @param array $comments Existing comments array.
		 * @param int   $post_id  Post ID.
		 * @return array
		 */
		public function filter_custom_comments_array( $comments, $post_id ) {
			if ( $this->is_post_type_comments_disabled( $post_id ) ) {
				return array();
			}
			return $comments;
		}

		/**
		 * Filters get_comments_number for selected post types in custom mode.
		 *
		 * @param string|int $count   Existing comment count.
		 * @param int        $post_id Post ID.
		 * @return string|int
		 */
		public function filter_custom_comments_number( $count, $post_id ) {
			if ( $this->is_post_type_comments_disabled( $post_id ) ) {
				return 0;
			}
			return $count;
		}

		/**
		 * Blocks all comment submissions (including direct POST to wp-comments-post.php).
		 *
		 * @param array $commentdata Comment data.
		 * @return array
		 */
		public function block_comment_submission( $commentdata ) {
			$comment_type = isset( $commentdata['comment_type'] ) ? (string) $commentdata['comment_type'] : '';

			// Allow pingbacks/trackbacks to be governed independently by the trackbacks setting.
			if ( in_array( $comment_type, array( 'pingback', 'trackback' ), true ) ) {
				return $commentdata;
			}

			wp_die(
				esc_html__( 'Comments are closed on this website.', 'phpsword-disable-comments' ),
				esc_html__( 'Comments Closed', 'phpsword-disable-comments' ),
				array( 'response' => 403 )
			);
		}

		/**
		 * Blocks comment submissions targeting post types disabled in custom mode.
		 *
		 * @param array $commentdata Comment data.
		 * @return array
		 */
		public function block_custom_comment_submission( $commentdata ) {
			$comment_type = isset( $commentdata['comment_type'] ) ? (string) $commentdata['comment_type'] : '';
			if ( in_array( $comment_type, array( 'pingback', 'trackback' ), true ) ) {
				return $commentdata;
			}

			$post_id = isset( $commentdata['comment_post_ID'] ) ? absint( $commentdata['comment_post_ID'] ) : 0;
			if ( $post_id > 0 && $this->is_post_type_comments_disabled( $post_id ) ) {
				wp_die(
					esc_html__( 'Comments are closed for this content type.', 'phpsword-disable-comments' ),
					esc_html__( 'Comments Closed', 'phpsword-disable-comments' ),
					array( 'response' => 403 )
				);
			}

			return $commentdata;
		}

		/**
		 * Blocks REST API comment creation for disabled post types in custom mode.
		 *
		 * @param array|WP_Error  $prepared_comment Prepared comment data.
		 * @param WP_REST_Request $request          REST request object.
		 * @return array|WP_Error
		 */
		public function block_custom_rest_comment( $prepared_comment, $request ) {
			if ( is_wp_error( $prepared_comment ) ) {
				return $prepared_comment;
			}

			$post_id = isset( $prepared_comment['comment_post_ID'] ) ? absint( $prepared_comment['comment_post_ID'] ) : 0;
			if ( $post_id > 0 && $this->is_post_type_comments_disabled( $post_id ) ) {
				return new WP_Error(
					'pkdc_comments_disabled',
					__( 'Comments are closed for this content type.', 'phpsword-disable-comments' ),
					array( 'status' => 403 )
				);
			}

			return $prepared_comment;
		}

		/**
		 * Blocks comment feeds when comments are globally disabled.
		 */
		public function block_comment_feeds() {
			if ( is_comment_feed() ) {
				wp_die(
					esc_html__( 'Comments are closed on this website.', 'phpsword-disable-comments' ),
					esc_html__( 'Comments Closed', 'phpsword-disable-comments' ),
					array( 'response' => 403 )
				);
			}
		}

		/**
		 * Unregisters the legacy Recent Comments widget when comments are disabled globally.
		 */
		public function unregister_recent_comments_widget() {
			unregister_widget( 'WP_Widget_Recent_Comments' );
		}

		/**
		 * Hides core comment blocks in block themes when comments are disabled globally.
		 *
		 * @param string $block_content Rendered block HTML.
		 * @param array  $block         Parsed block array.
		 * @return string
		 */
		public function filter_comment_blocks( $block_content, $block ) {
			if ( empty( $block['blockName'] ) ) {
				return $block_content;
			}

			$comment_blocks = array(
				'core/comments',
				'core/post-comments',
				'core/post-comments-form',
				'core/comments-query-loop',
				'core/comment-template',
				'core/latest-comments',
				'core/comments-title',
				'core/comments-pagination',
			);

			if ( in_array( $block['blockName'], $comment_blocks, true ) ) {
				return '';
			}

			return $block_content;
		}

		/**
		 * Removes comments REST API endpoints when comments are disabled globally.
		 *
		 * @param array $endpoints Registered REST API routes.
		 * @return array
		 */
		public function disable_comments_rest_endpoints( $endpoints ) {
			if ( isset( $endpoints['/wp/v2/comments'] ) ) {
				unset( $endpoints['/wp/v2/comments'] );
			}
			if ( isset( $endpoints['/wp/v2/comments/(?P<id>[\d]+)'] ) ) {
				unset( $endpoints['/wp/v2/comments/(?P<id>[\d]+)'] );
			}
			return $endpoints;
		}

		/**
		 * Removes the comments icon from the WordPress admin toolbar.
		 *
		 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
		 */
		public function remove_admin_bar_comments( $wp_admin_bar ) {
			if ( is_object( $wp_admin_bar ) && method_exists( $wp_admin_bar, 'remove_node' ) ) {
				$wp_admin_bar->remove_node( 'comments' );
			}
		}

		/**
		 * Removes the Comments item from the admin sidebar menu.
		 */
		public function hide_comments_admin_menu() {
			remove_menu_page( 'edit-comments.php' );
		}

		/**
		 * Redirects direct access to Comments admin screens when comments are globally disabled.
		 */
		public function redirect_comments_admin_pages() {
			global $pagenow;

			if ( in_array( $pagenow, array( 'edit-comments.php', 'comment.php' ), true ) ) {
				wp_safe_redirect( admin_url() );
				exit;
			}
		}

		/**
		 * Removes the Recent Comments widget from the WordPress Dashboard.
		 */
		public function remove_dashboard_recent_comments() {
			remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
		}

		/**
		 * Removes Discussion and Comments meta boxes in the Classic Editor.
		 */
		public function remove_comments_meta_boxes() {
			$target_types = ( 'closed' === $this->comments_mode )
				? get_post_types( array(), 'names' )
				: $this->comments_post_types;

			foreach ( $target_types as $post_type ) {
				remove_meta_box( 'commentstatusdiv', $post_type, 'normal' );
				remove_meta_box( 'commentsdiv', $post_type, 'normal' );
			}
		}

		/**
		 * Short-circuits comment count queries in wp-admin when comments are globally disabled.
		 *
		 * @return stdClass
		 */
		public function return_zero_comment_counts() {
			return (object) array(
				'approved'       => 0,
				'moderated'      => 0,
				'spam'           => 0,
				'trash'          => 0,
				'post-trashed'   => 0,
				'total_comments' => 0,
				'all'            => 0,
			);
		}

		/**
		 * Filters pings_open for selected post types in custom mode.
		 *
		 * @param bool $open    Whether pings are open.
		 * @param int  $post_id Post ID.
		 * @return bool
		 */
		public function filter_custom_pings_open( $open, $post_id ) {
			if ( $this->is_post_type_pings_disabled( $post_id ) ) {
				return false;
			}
			return $open;
		}

		/**
		 * Removes the X-Pingback HTTP header when trackbacks & pingbacks are globally disabled.
		 *
		 * @param array $headers HTTP headers.
		 * @return array
		 */
		public function remove_x_pingback_header( $headers ) {
			unset( $headers['X-Pingback'] );
			return $headers;
		}

		/**
		 * Disables XML-RPC pingback methods when trackbacks & pingbacks are globally disabled.
		 *
		 * @param array $methods Registered XML-RPC methods.
		 * @return array
		 */
		public function disable_xmlrpc_pingback_methods( $methods ) {
			unset( $methods['pingback.ping'] );
			unset( $methods['pingback.extensions.getPingbacks'] );
			return $methods;
		}

		/**
		 * Prevents WordPress from sending self-pings when trackbacks & pingbacks are disabled.
		 *
		 * @param array $links Array of URLs to ping (passed by reference).
		 */
		public function disable_self_pings( &$links ) {
			$links = array();
		}

		/**
		 * Blocks incoming pingbacks and trackbacks when globally disabled.
		 *
		 * @param array $commentdata Comment data.
		 * @return array
		 */
		public function block_ping_submission( $commentdata ) {
			$comment_type = isset( $commentdata['comment_type'] ) ? (string) $commentdata['comment_type'] : '';

			if ( in_array( $comment_type, array( 'pingback', 'trackback' ), true ) ) {
				wp_die(
					esc_html__( 'Trackbacks and pingbacks are closed on this website.', 'phpsword-disable-comments' ),
					esc_html__( 'Pingbacks Closed', 'phpsword-disable-comments' ),
					array( 'response' => 403 )
				);
			}

			return $commentdata;
		}

		/**
		 * Blocks incoming pingbacks and trackbacks for disabled post types in custom mode.
		 *
		 * @param array $commentdata Comment data.
		 * @return array
		 */
		public function block_custom_ping_submission( $commentdata ) {
			$comment_type = isset( $commentdata['comment_type'] ) ? (string) $commentdata['comment_type'] : '';

			if ( ! in_array( $comment_type, array( 'pingback', 'trackback' ), true ) ) {
				return $commentdata;
			}

			$post_id = isset( $commentdata['comment_post_ID'] ) ? absint( $commentdata['comment_post_ID'] ) : 0;
			if ( $post_id > 0 && $this->is_post_type_pings_disabled( $post_id ) ) {
				wp_die(
					esc_html__( 'Trackbacks and pingbacks are closed for this content type.', 'phpsword-disable-comments' ),
					esc_html__( 'Pingbacks Closed', 'phpsword-disable-comments' ),
					array( 'response' => 403 )
				);
			}

			return $commentdata;
		}

		/**
		 * Applies comment status updates to WordPress defaults and existing posts (runs only on settings save).
		 *
		 * @param string $mode       Selected comments mode ('none', 'open', 'closed', 'custom').
		 * @param array  $post_types Validated post type slugs to disable when mode is 'custom'.
		 */
		public function apply_comment_status_to_posts( $mode, $post_types = array() ) {
			global $wpdb;

			if ( 'none' === $mode || ! isset( $wpdb ) ) {
				return;
			}

			if ( 'open' === $mode ) {
				update_option( 'default_comment_status', 'open' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->posts} SET comment_status = %s WHERE comment_status != %s",
						'open',
						'open'
					)
				);
			} elseif ( 'closed' === $mode ) {
				update_option( 'default_comment_status', 'closed' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->posts} SET comment_status = %s WHERE comment_status != %s",
						'closed',
						'closed'
					)
				);
			} elseif ( 'custom' === $mode ) {
				update_option( 'default_comment_status', 'open' );

				$valid_types    = array_keys( self::get_selectable_post_types() );
				$disabled_types = array_values( array_intersect( $post_types, $valid_types ) );
				$enabled_types  = array_values( array_diff( $valid_types, $disabled_types ) );

				if ( ! empty( $enabled_types ) ) {
					$placeholders = implode( ', ', array_fill( 0, count( $enabled_types ), '%s' ) );
					$params       = array_merge( array( 'open', 'open' ), $enabled_types );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$wpdb->posts} SET comment_status = %s WHERE comment_status != %s AND post_type IN ({$placeholders})",
							$params
						)
					);
				}

				if ( ! empty( $disabled_types ) ) {
					$placeholders = implode( ', ', array_fill( 0, count( $disabled_types ), '%s' ) );
					$params       = array_merge( array( 'closed', 'closed' ), $disabled_types );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$wpdb->posts} SET comment_status = %s WHERE comment_status != %s AND post_type IN ({$placeholders})",
							$params
						)
					);
				}
			}

			$this->flush_posts_cache();
		}

		/**
		 * Applies trackback/pingback status updates to WordPress defaults and existing posts (runs only on settings save).
		 *
		 * @param string $mode       Selected pings mode ('none', 'open', 'closed', 'custom').
		 * @param array  $post_types Validated post type slugs to disable when mode is 'custom'.
		 */
		public function apply_ping_status_to_posts( $mode, $post_types = array() ) {
			global $wpdb;

			if ( 'none' === $mode || ! isset( $wpdb ) ) {
				return;
			}

			if ( 'open' === $mode ) {
				update_option( 'default_ping_status', 'open' );
				update_option( 'default_pingback_flag', '1' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->posts} SET ping_status = %s WHERE ping_status != %s",
						'open',
						'open'
					)
				);
			} elseif ( 'closed' === $mode ) {
				update_option( 'default_ping_status', 'closed' );
				update_option( 'default_pingback_flag', '0' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->posts} SET ping_status = %s WHERE ping_status != %s",
						'closed',
						'closed'
					)
				);
			} elseif ( 'custom' === $mode ) {
				update_option( 'default_ping_status', 'open' );

				$valid_types    = array_keys( self::get_selectable_post_types() );
				$disabled_types = array_values( array_intersect( $post_types, $valid_types ) );
				$enabled_types  = array_values( array_diff( $valid_types, $disabled_types ) );

				if ( ! empty( $enabled_types ) ) {
					$placeholders = implode( ', ', array_fill( 0, count( $enabled_types ), '%s' ) );
					$params       = array_merge( array( 'open', 'open' ), $enabled_types );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$wpdb->posts} SET ping_status = %s WHERE ping_status != %s AND post_type IN ({$placeholders})",
							$params
						)
					);
				}

				if ( ! empty( $disabled_types ) ) {
					$placeholders = implode( ', ', array_fill( 0, count( $disabled_types ), '%s' ) );
					$params       = array_merge( array( 'closed', 'closed' ), $disabled_types );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$wpdb->posts} SET ping_status = %s WHERE ping_status != %s AND post_type IN ({$placeholders})",
							$params
						)
					);
				}
			}

			$this->flush_posts_cache();
		}

		/**
		 * Flushes cached post objects after a bulk status update so changes take effect immediately.
		 */
		private function flush_posts_cache() {
			if ( function_exists( 'wp_cache_flush_group' ) && function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
				wp_cache_flush_group( 'posts' );
			} elseif ( function_exists( 'wp_cache_flush' ) ) {
				wp_cache_flush();
			}
		}
	}
}
