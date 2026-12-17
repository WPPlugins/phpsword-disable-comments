<?php
/**
 * "More Plugins" API fetcher and card showcase renderer for Pk Disable Comments.
 *
 * @package Pk_Disable_Comments
 */

// Restrict direct access to the file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'pkdc_get_more_plugins_data' ) ) {
	/**
	 * Fetches plugin catalog data from pkplugins.com API with transient caching.
	 *
	 * @param bool $force_refresh Whether to bypass the cached transient.
	 * @return array|WP_Error Array of plugin items on success, or WP_Error on failure.
	 */
	function pkdc_get_more_plugins_data( $force_refresh = false ) {
		$transient_key = 'pkplugins_catalog_cache';

		if ( ! $force_refresh ) {
			$cached = get_transient( $transient_key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$response = wp_remote_get(
			'https://pkplugins.com/api/all-plugins.php',
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $status_code ) {
			return new WP_Error(
				'pkdc_api_http_error',
				__( 'Unable to load plugins right now. Please visit pkplugins.com directly.', 'phpsword-disable-comments' )
			);
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! is_array( $data ) || empty( $data['success'] ) || empty( $data['plugins'] ) || ! is_array( $data['plugins'] ) ) {
			return new WP_Error(
				'pkdc_api_invalid_json',
				__( 'Received an unexpected response from the plugins directory.', 'phpsword-disable-comments' )
			);
		}

		set_transient( $transient_key, $data['plugins'], 12 * HOUR_IN_SECONDS );

		return $data['plugins'];
	}
}

if ( ! function_exists( 'pkdc_render_more_plugins_tab' ) ) {
	/**
	 * Renders the "More Plugins" card grid, excluding the currently active plugin.
	 *
	 * @param string $current_plugin_name Name of the current plugin to exclude.
	 * @param string $current_plugin_slug Slug fragment to also match when excluding self.
	 */
	function pkdc_render_more_plugins_tab( $current_plugin_name = 'Pk Disable Comments', $current_plugin_slug = 'pk-disable-comments' ) {
		$plugins = pkdc_get_more_plugins_data();
		?>
		<div class="pk-mp-section">
			<div class="pk-mp-header">
				<div class="pk-mp-header-text">
					<h2><?php esc_html_e( 'More WordPress Plugins by Pk Plugins', 'phpsword-disable-comments' ); ?></h2>
					<p><?php esc_html_e( 'Discover fast, lightweight, and secure WordPress plugins built for modern websites.', 'phpsword-disable-comments' ); ?></p>
				</div>
				<a href="https://pkplugins.com/" target="_blank" rel="noopener noreferrer" class="pk-mp-browse-all">
					<?php esc_html_e( 'Visit pkplugins.com', 'phpsword-disable-comments' ); ?>
					<span aria-hidden="true">&rarr;</span>
				</a>
			</div>

			<?php if ( is_wp_error( $plugins ) ) : ?>
				<div class="notice notice-warning inline pk-mp-fallback-notice">
					<p>
						<?php echo esc_html( $plugins->get_error_message() ); ?>
						<a href="https://pkplugins.com/" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Browse all plugins on pkplugins.com', 'phpsword-disable-comments' ); ?>
						</a>
					</p>
				</div>
			<?php else : ?>
				<?php
				$normalized_current_name = strtolower( trim( (string) $current_plugin_name ) );
				$normalized_current_slug = strtolower( trim( (string) $current_plugin_slug ) );
				$filtered_plugins        = array();

				foreach ( $plugins as $plugin ) {
					if ( ! is_array( $plugin ) ) {
						continue;
					}

					$name = isset( $plugin['plugin_name'] ) ? trim( (string) $plugin['plugin_name'] ) : '';
					$url  = isset( $plugin['plugin_url'] ) ? trim( (string) $plugin['plugin_url'] ) : '';

					if ( '' === $name ) {
						continue;
					}

					// Skip the plugin currently displaying this page.
					if ( strtolower( $name ) === $normalized_current_name ) {
						continue;
					}
					if ( '' !== $normalized_current_slug && '' !== $url && false !== stripos( $url, $normalized_current_slug ) ) {
						continue;
					}

					$filtered_plugins[] = $plugin;
				}
				?>

				<?php if ( empty( $filtered_plugins ) ) : ?>
					<p><?php esc_html_e( 'No additional plugins found right now. Visit pkplugins.com to explore our full collection.', 'phpsword-disable-comments' ); ?></p>
				<?php else : ?>
					<div class="pk-mp-grid">
						<?php foreach ( $filtered_plugins as $index => $plugin ) : ?>
							<?php
							$plugin_name = isset( $plugin['plugin_name'] ) ? trim( (string) $plugin['plugin_name'] ) : '';
							$plugin_url  = isset( $plugin['plugin_url'] ) ? esc_url( (string) $plugin['plugin_url'], array( 'http', 'https' ) ) : '';
							$image_url   = isset( $plugin['featured_image_url'] ) ? esc_url( (string) $plugin['featured_image_url'], array( 'http', 'https' ) ) : '';
							$short_desc  = isset( $plugin['short_description'] ) ? trim( (string) $plugin['short_description'] ) : '';
							$category    = isset( $plugin['category'] ) ? trim( (string) $plugin['category'] ) : '';
							$wp_version  = isset( $plugin['wp_version'] ) ? trim( (string) $plugin['wp_version'] ) : '';
							?>
							<article class="pk-mp-card" style="--pk-card-index: <?php echo (int) $index; ?>;">
								<div class="pk-mp-card-header">
									<h3 class="pk-mp-card-title">
										<?php if ( '' !== $plugin_url ) : ?>
											<a href="<?php echo esc_url( $plugin_url ); ?>" target="_blank" rel="noopener noreferrer">
												<?php echo esc_html( $plugin_name ); ?>
											</a>
										<?php else : ?>
											<?php echo esc_html( $plugin_name ); ?>
										<?php endif; ?>
									</h3>
								</div>

								<?php if ( '' !== $image_url ) : ?>
									<div class="pk-mp-card-media">
										<?php if ( '' !== $plugin_url ) : ?>
											<a href="<?php echo esc_url( $plugin_url ); ?>" target="_blank" rel="noopener noreferrer" class="pk-mp-image-link" tabindex="-1" aria-hidden="true">
												<img
													src="<?php echo esc_url( $image_url ); ?>"
													alt="<?php echo esc_attr( $plugin_name ); ?>"
													class="pk-mp-card-image"
													loading="lazy"
													decoding="async"
												>
												<span class="pk-mp-image-shine" aria-hidden="true"></span>
											</a>
										<?php else : ?>
											<div class="pk-mp-image-link">
												<img
													src="<?php echo esc_url( $image_url ); ?>"
													alt="<?php echo esc_attr( $plugin_name ); ?>"
													class="pk-mp-card-image"
													loading="lazy"
													decoding="async"
												>
												<span class="pk-mp-image-shine" aria-hidden="true"></span>
											</div>
										<?php endif; ?>
									</div>
								<?php endif; ?>

								<div class="pk-mp-card-body">
									<?php if ( '' !== $short_desc ) : ?>
										<p class="pk-mp-card-desc"><?php echo esc_html( $short_desc ); ?></p>
									<?php endif; ?>

									<div class="pk-mp-card-meta">
										<?php if ( '' !== $category ) : ?>
											<span class="pk-mp-badge pk-mp-badge-category">
												<span class="dashicons dashicons-category" aria-hidden="true"></span>
												<span><?php echo esc_html( $category ); ?></span>
											</span>
										<?php endif; ?>

										<?php if ( '' !== $wp_version ) : ?>
											<span class="pk-mp-badge pk-mp-badge-wp">
												<span class="dashicons dashicons-wordpress" aria-hidden="true"></span>
												<span>
													<?php
													printf(
														/* translators: %s: supported WordPress version text */
														esc_html__( 'WordPress %s', 'phpsword-disable-comments' ),
														esc_html( $wp_version )
													);
													?>
												</span>
											</span>
										<?php endif; ?>
									</div>
								</div>

								<?php if ( '' !== $plugin_url ) : ?>
									<div class="pk-mp-card-footer">
										<a href="<?php echo esc_url( $plugin_url ); ?>" target="_blank" rel="noopener noreferrer" class="pk-mp-learn-more-btn">
											<span class="pk-mp-btn-label"><?php esc_html_e( 'Learn More', 'phpsword-disable-comments' ); ?></span>
											<span class="pk-mp-btn-arrow" aria-hidden="true">
												<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
													<path d="M4 10h12"></path>
													<path d="M11 5l5 5-5 5"></path>
												</svg>
											</span>
										</a>
									</div>
								<?php endif; ?>
							</article>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
