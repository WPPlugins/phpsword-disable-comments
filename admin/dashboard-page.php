<?php
/**
 * Admin settings, documentation, and info dashboard page for Pk Disable Comments.
 *
 * @package Pk_Disable_Comments
 */

// Restrict direct access to the file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Processes settings form submissions on admin_init using Post-Redirect-Get
 * so admin menus and toolbar changes take effect immediately without duplicate submissions.
 */
function pkdc_handle_settings_save() {
	if ( ! isset( $_POST['pkdc_submitted'] ) || 'yes' !== sanitize_key( wp_unslash( $_POST['pkdc_submitted'] ) ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die(
			esc_html__( 'You do not have permission to update these settings.', 'phpsword-disable-comments' ),
			esc_html__( 'Forbidden', 'phpsword-disable-comments' ),
			array( 'response' => 403 )
		);
	}

	check_admin_referer( 'pkdc_save_settings', 'pkdc_nonce' );

	global $pkdc;

	if ( ! $pkdc instanceof PK_Disable_Comments ) {
		return;
	}

	$selectable_post_types = PK_Disable_Comments::get_selectable_post_types();
	$valid_post_type_slugs = array_keys( $selectable_post_types );

	$submitted_comments_mode = isset( $_POST['pkdc_comments_mode'] )
		? sanitize_key( wp_unslash( $_POST['pkdc_comments_mode'] ) )
		: 'none';
	$comments_mode = in_array( $submitted_comments_mode, PK_Disable_Comments::ALLOWED_MODES, true )
		? $submitted_comments_mode
		: 'none';

	$submitted_comments_types = array();
	if ( isset( $_POST['pkdc_comments_post_types'] ) && is_array( $_POST['pkdc_comments_post_types'] ) ) {
		$raw_types                = array_map( 'sanitize_key', wp_unslash( $_POST['pkdc_comments_post_types'] ) );
		$submitted_comments_types = array_values( array_intersect( array_unique( $raw_types ), $valid_post_type_slugs ) );
	}

	if ( 'open' === $comments_mode ) {
		$comments_post_types = array();
	} elseif ( 'closed' === $comments_mode ) {
		$comments_post_types = $valid_post_type_slugs;
	} elseif ( 'custom' === $comments_mode ) {
		$comments_post_types = $submitted_comments_types;
	} else {
		$comments_post_types = $pkdc->comments_post_types;
	}

	$submitted_pings_mode = isset( $_POST['pkdc_pings_mode'] )
		? sanitize_key( wp_unslash( $_POST['pkdc_pings_mode'] ) )
		: 'none';
	$pings_mode = in_array( $submitted_pings_mode, PK_Disable_Comments::ALLOWED_MODES, true )
		? $submitted_pings_mode
		: 'none';

	$submitted_pings_types = array();
	if ( isset( $_POST['pkdc_pings_post_types'] ) && is_array( $_POST['pkdc_pings_post_types'] ) ) {
		$raw_ping_types        = array_map( 'sanitize_key', wp_unslash( $_POST['pkdc_pings_post_types'] ) );
		$submitted_pings_types = array_values( array_intersect( array_unique( $raw_ping_types ), $valid_post_type_slugs ) );
	}

	if ( 'open' === $pings_mode ) {
		$pings_post_types = array();
	} elseif ( 'closed' === $pings_mode ) {
		$pings_post_types = $valid_post_type_slugs;
	} elseif ( 'custom' === $pings_mode ) {
		$pings_post_types = $submitted_pings_types;
	} else {
		$pings_post_types = $pkdc->pings_post_types;
	}

	$new_options = array(
		'version'             => PKDC_VERSION,
		'comments_mode'       => $comments_mode,
		'comments_post_types' => $comments_post_types,
		'pings_mode'          => $pings_mode,
		'pings_post_types'    => $pings_post_types,
	);

	$existing_options = get_option( PK_Disable_Comments::OPTION_NAME, array() );
	$saved_ok         = ( $existing_options === $new_options ) || update_option( PK_Disable_Comments::OPTION_NAME, $new_options );

	$base_url = admin_url( 'admin.php?page=pk-disable-comments' );

	if ( $saved_ok ) {
		// Apply bulk database updates only on save (never on front-end page views).
		$pkdc->apply_comment_status_to_posts( $comments_mode, $comments_post_types );
		$pkdc->apply_ping_status_to_posts( $pings_mode, $pings_post_types );
		$pkdc->load_options();

		wp_safe_redirect( add_query_arg( 'settings-updated', 'true', $base_url ) );
		exit;
	}

	wp_safe_redirect( add_query_arg( 'pkdc_error', '1', $base_url ) );
	exit;
}
add_action( 'admin_init', 'pkdc_handle_settings_save' );

/**
 * Renders the Pk Disable Comments dashboard page with tabbed navigation.
 */
function pkdc_display_dashboard_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	global $pkdc;

	if ( ! $pkdc instanceof PK_Disable_Comments ) {
		return;
	}

	$sel_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$updated = isset( $_GET['settings-updated'] ) && 'true' === sanitize_key( wp_unslash( $_GET['settings-updated'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$has_err = isset( $_GET['pkdc_error'] ) && '1' === sanitize_key( wp_unslash( $_GET['pkdc_error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// Ensure current settings are loaded.
	$pkdc->load_options();

	$selectable_post_types = PK_Disable_Comments::get_selectable_post_types();

	$comments_mode       = $pkdc->comments_mode;
	$comments_post_types = $pkdc->comments_post_types;
	$pings_mode          = $pkdc->pings_mode;
	$pings_post_types    = $pkdc->pings_post_types;

	$base_url           = admin_url( 'admin.php?page=pk-disable-comments' );
	$is_custom_comments = ( 'custom' === $comments_mode );
	$is_custom_pings    = ( 'custom' === $pings_mode );
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<?php if ( $updated ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved successfully!', 'phpsword-disable-comments' ); ?></p></div>
		<?php endif; ?>

		<?php if ( $has_err ) : ?>
			<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'There was an error saving your settings. Please try again.', 'phpsword-disable-comments' ); ?></p></div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Plugin sections', 'phpsword-disable-comments' ); ?>">
			<a href="<?php echo esc_url( $base_url ); ?>" class="nav-tab <?php echo ( '' === $sel_tab ) ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'Plugin Settings', 'phpsword-disable-comments' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'documentation', $base_url ) ); ?>" class="nav-tab <?php echo ( 'documentation' === $sel_tab ) ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'Documentation', 'phpsword-disable-comments' ); ?>
			</a>
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'more-plugins', $base_url ) ); ?>" class="nav-tab <?php echo in_array( $sel_tab, array( 'more-plugins', 'more' ), true ) ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'More Plugins', 'phpsword-disable-comments' ); ?>
			</a>
		</nav>

		<div class="tab-content" style="margin-top: 20px;">
			<?php
			switch ( $sel_tab ) :
				case 'documentation':
					?>
					<h2><?php esc_html_e( 'How to Disable Comments Across Your Entire Website', 'phpsword-disable-comments' ); ?></h2>
					<p><?php esc_html_e( 'Pk Disable Comments lets you completely shut down comments across both classic and block themes without slowing down your site:', 'phpsword-disable-comments' ); ?></p>
					<ol>
						<li><?php esc_html_e( 'Open the "Plugin Settings" tab.', 'phpsword-disable-comments' ); ?></li>
						<li><?php esc_html_e( 'Under "Comments Option", select "Disable Comments Everywhere".', 'phpsword-disable-comments' ); ?></li>
						<li><?php esc_html_e( 'Click "Save Settings".', 'phpsword-disable-comments' ); ?></li>
					</ol>
					<p><?php esc_html_e( 'When "Disable Comments Everywhere" is active, the plugin closes comments on all existing and future content, hides comment forms and blocks, removes the Comments admin menu, toolbar icon, dashboard widget, and legacy Recent Comments widget, disables comment feeds, removes comments REST API endpoints, and blocks direct comment submissions.', 'phpsword-disable-comments' ); ?></p>

					<hr />

					<h2><?php esc_html_e( 'How to Disable Comments for Specific Post Types', 'phpsword-disable-comments' ); ?></h2>
					<p><?php esc_html_e( 'If you want comments enabled on blog posts while disabling them on pages, media attachments, or custom post types:', 'phpsword-disable-comments' ); ?></p>
					<ol>
						<li><?php esc_html_e( 'Under "Comments Option", select "Custom Comments Setting".', 'phpsword-disable-comments' ); ?></li>
						<li><?php esc_html_e( 'Check the post types where you want comments disabled (for example, Pages and Media).', 'phpsword-disable-comments' ); ?></li>
						<li><?php esc_html_e( 'Click "Save Settings". Comments will be disabled on the checked post types and kept available on unchecked post types.', 'phpsword-disable-comments' ); ?></li>
					</ol>

					<hr />

					<h2><?php esc_html_e( 'How to Disable Trackbacks & Pingbacks', 'phpsword-disable-comments' ); ?></h2>
					<p><?php esc_html_e( 'Trackbacks and pingbacks are frequently abused for spam and XML-RPC pingback attacks. You can control them independently from regular comments:', 'phpsword-disable-comments' ); ?></p>
					<ol>
						<li><?php esc_html_e( 'Under "Trackbacks & Pingbacks Option", select "Disable Trackbacks & Pingbacks Everywhere" (or choose "Custom Trackbacks & Pingbacks Setting" to target specific post types).', 'phpsword-disable-comments' ); ?></li>
						<li><?php esc_html_e( 'Click "Save Settings". When disabled globally, the plugin closes pings on all content, removes the X-Pingback HTTP header, disables XML-RPC pingback methods, and stops self-pings.', 'phpsword-disable-comments' ); ?></li>
					</ol>

					<hr />

					<h2><?php esc_html_e( 'Re-Enabling Comments or Restoring WordPress Defaults', 'phpsword-disable-comments' ); ?></h2>
					<p><?php esc_html_e( 'Select "Enable Comments Everywhere" to reopen comments across your posts and pages, or choose "WordPress Default (No Override)" to let WordPress manage comment settings natively without plugin overrides.', 'phpsword-disable-comments' ); ?></p>
					<?php
					break;

				case 'more-plugins':
				case 'more':
					if ( function_exists( 'pkdc_render_more_plugins_tab' ) ) {
						pkdc_render_more_plugins_tab( 'Pk Disable Comments', 'pk-disable-comments' );
					}
					break;

				default:
					?>
					<h2><?php esc_html_e( 'Pk Disable Comments Settings', 'phpsword-disable-comments' ); ?></h2>
					<form method="post" action="<?php echo esc_url( $base_url ); ?>" id="pkdc-settings-form">
						<?php wp_nonce_field( 'pkdc_save_settings', 'pkdc_nonce' ); ?>

						<h3 class="title"><?php esc_html_e( 'Comments Setting', 'phpsword-disable-comments' ); ?></h3>
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th scope="row">
										<label for="pkdc_comments_mode"><?php esc_html_e( 'Comments Option', 'phpsword-disable-comments' ); ?></label>
									</th>
									<td>
										<select name="pkdc_comments_mode" id="pkdc_comments_mode">
											<option value="none" <?php selected( $comments_mode, 'none' ); ?>><?php esc_html_e( 'WordPress Default (No Override)', 'phpsword-disable-comments' ); ?></option>
											<option value="open" <?php selected( $comments_mode, 'open' ); ?>><?php esc_html_e( 'Enable Comments Everywhere', 'phpsword-disable-comments' ); ?></option>
											<option value="closed" <?php selected( $comments_mode, 'closed' ); ?>><?php esc_html_e( 'Disable Comments Everywhere', 'phpsword-disable-comments' ); ?></option>
											<option value="custom" <?php selected( $comments_mode, 'custom' ); ?>><?php esc_html_e( 'Custom Comments Setting', 'phpsword-disable-comments' ); ?></option>
										</select>
										<p class="description">
											<?php esc_html_e( '"Disable Comments Everywhere" completely removes comments, comment menus, widgets, blocks, feeds, and REST API comment endpoints across your website. Choose "Custom Comments Setting" to disable comments only for specific post types.', 'phpsword-disable-comments' ); ?>
										</p>
									</td>
								</tr>

								<tr class="pkdc-custom-comments-row" <?php echo $is_custom_comments ? '' : 'hidden style="display:none;"'; ?>>
									<th scope="row"><?php esc_html_e( 'Disable Comments for Post Types', 'phpsword-disable-comments' ); ?></th>
									<td>
										<fieldset>
											<legend class="screen-reader-text">
												<span><?php esc_html_e( 'Disable Comments for Post Types', 'phpsword-disable-comments' ); ?></span>
											</legend>
											<?php foreach ( $selectable_post_types as $post_type_slug => $post_type_obj ) : ?>
												<?php
												$checkbox_id = 'pkdc_comments_pt_' . $post_type_slug;
												$label_text  = ! empty( $post_type_obj->labels->name ) ? $post_type_obj->labels->name : ucfirst( $post_type_slug );
												?>
												<label for="<?php echo esc_attr( $checkbox_id ); ?>" style="display:inline-block; margin: 0 16px 8px 0;">
													<input
														type="checkbox"
														name="pkdc_comments_post_types[]"
														id="<?php echo esc_attr( $checkbox_id ); ?>"
														value="<?php echo esc_attr( $post_type_slug ); ?>"
														<?php checked( in_array( $post_type_slug, $comments_post_types, true ) ); ?>
													>
													<?php echo esc_html( $label_text ); ?>
													<span class="description">(<?php echo esc_html( $post_type_slug ); ?>)</span>
												</label>
											<?php endforeach; ?>
											<p class="description">
												<?php esc_html_e( 'Select the post types where comments should be disabled. Unchecked post types will remain open for comments.', 'phpsword-disable-comments' ); ?>
											</p>
										</fieldset>
									</td>
								</tr>
							</tbody>
						</table>

						<hr />

						<h3 class="title"><?php esc_html_e( 'Trackbacks & Pingbacks Setting', 'phpsword-disable-comments' ); ?></h3>
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th scope="row">
										<label for="pkdc_pings_mode"><?php esc_html_e( 'Trackbacks & Pingbacks Option', 'phpsword-disable-comments' ); ?></label>
									</th>
									<td>
										<select name="pkdc_pings_mode" id="pkdc_pings_mode">
											<option value="none" <?php selected( $pings_mode, 'none' ); ?>><?php esc_html_e( 'WordPress Default (No Override)', 'phpsword-disable-comments' ); ?></option>
											<option value="open" <?php selected( $pings_mode, 'open' ); ?>><?php esc_html_e( 'Enable Trackbacks & Pingbacks Everywhere', 'phpsword-disable-comments' ); ?></option>
											<option value="closed" <?php selected( $pings_mode, 'closed' ); ?>><?php esc_html_e( 'Disable Trackbacks & Pingbacks Everywhere', 'phpsword-disable-comments' ); ?></option>
											<option value="custom" <?php selected( $pings_mode, 'custom' ); ?>><?php esc_html_e( 'Custom Trackbacks & Pingbacks Setting', 'phpsword-disable-comments' ); ?></option>
										</select>
										<p class="description">
											<?php esc_html_e( '"Disable Trackbacks & Pingbacks Everywhere" closes pings across all content, removes the X-Pingback HTTP header, blocks XML-RPC pingback methods, and prevents self-pings.', 'phpsword-disable-comments' ); ?>
										</p>
									</td>
								</tr>

								<tr class="pkdc-custom-pings-row" <?php echo $is_custom_pings ? '' : 'hidden style="display:none;"'; ?>>
									<th scope="row"><?php esc_html_e( 'Disable Trackbacks & Pingbacks for Post Types', 'phpsword-disable-comments' ); ?></th>
									<td>
										<fieldset>
											<legend class="screen-reader-text">
												<span><?php esc_html_e( 'Disable Trackbacks & Pingbacks for Post Types', 'phpsword-disable-comments' ); ?></span>
											</legend>
											<?php foreach ( $selectable_post_types as $post_type_slug => $post_type_obj ) : ?>
												<?php
												$checkbox_id = 'pkdc_pings_pt_' . $post_type_slug;
												$label_text  = ! empty( $post_type_obj->labels->name ) ? $post_type_obj->labels->name : ucfirst( $post_type_slug );
												?>
												<label for="<?php echo esc_attr( $checkbox_id ); ?>" style="display:inline-block; margin: 0 16px 8px 0;">
													<input
														type="checkbox"
														name="pkdc_pings_post_types[]"
														id="<?php echo esc_attr( $checkbox_id ); ?>"
														value="<?php echo esc_attr( $post_type_slug ); ?>"
														<?php checked( in_array( $post_type_slug, $pings_post_types, true ) ); ?>
													>
													<?php echo esc_html( $label_text ); ?>
													<span class="description">(<?php echo esc_html( $post_type_slug ); ?>)</span>
												</label>
											<?php endforeach; ?>
											<p class="description">
												<?php esc_html_e( 'Select the post types where trackbacks and pingbacks should be disabled.', 'phpsword-disable-comments' ); ?>
											</p>
										</fieldset>
									</td>
								</tr>
							</tbody>
						</table>

						<input type="hidden" name="pkdc_submitted" value="yes">
						<?php submit_button( __( 'Save Settings', 'phpsword-disable-comments' ) ); ?>
					</form>

					<hr />
					<p>
						<?php
						printf(
							/* translators: %s: link to plugin homepage */
							esc_html__( 'This plugin is created and maintained by %s (developer Pradnyankur Nikam). If you find this plugin helpful, please share your rating and feedback.', 'phpsword-disable-comments' ),
							'<a href="https://pkplugins.com/wordress-disable-comments/" target="_blank" rel="noopener noreferrer">pkplugins.com</a>'
						);
						?>
					</p>
					<?php
					break;
			endswitch;
			?>
		</div>
	</div>
	<?php
}
