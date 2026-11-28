<?php
/**
 * Admin Settings Handler.
 *
 * @package Phone_Country_Flag_For_FormCraft
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PCFF_Admin
 */
class PCFF_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		$basename = defined( 'PCFF_PLUGIN_BASENAME' ) ? PCFF_PLUGIN_BASENAME : ( defined( 'FCPF_PLUGIN_BASENAME' ) ? FCPF_PLUGIN_BASENAME : '' );
		if ( $basename ) {
			add_filter( 'plugin_action_links_' . $basename, array( $this, 'add_plugin_action_links' ) );
		}
	}

	/**
	 * Register Admin Options Menu.
	 */
	public function register_menu() {
		add_options_page(
			__( 'FormCraft Phone Flag Settings', 'phone-country-flag-for-formcraft' ),
			__( 'FormCraft Phone Flag', 'phone-country-flag-for-formcraft' ),
			'manage_options',
			'phone-country-flag-for-formcraft',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings with sanitization callback.
	 */
	public function register_settings() {
		register_setting(
			'pcff_options_group',
			'pcff_options',
			array(
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => PCFF_Phone_Flag::get_default_options(),
			)
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param array $input Raw form data.
	 * @return array Sanitized settings.
	 */
	public function sanitize_options( $input ) {
		$defaults = PCFF_Phone_Flag::get_default_options();
		$output   = array();

		// Custom CSS class for direct field targeting in FormCraft.
		$output['custom_class'] = isset( $input['custom_class'] ) ? sanitize_text_field( $input['custom_class'] ) : $defaults['custom_class'];

		// Advanced selector (optional).
		$output['selector'] = isset( $input['selector'] ) ? sanitize_text_field( $input['selector'] ) : '';

		// Discovery keywords.
		$output['keywords'] = isset( $input['keywords'] ) ? sanitize_text_field( $input['keywords'] ) : $defaults['keywords'];

		// Fallback default country (2-letter ISO).
		$country = isset( $input['default_country'] ) ? strtolower( preg_replace( '/[^a-z]/i', '', (string) $input['default_country'] ) ) : 'in';
		$output['default_country'] = substr( $country, 0, 2 );
		if ( empty( $output['default_country'] ) ) {
			$output['default_country'] = 'in';
		}

		// Preferred countries (clean comma-separated 2-letter codes).
		if ( isset( $input['preferred'] ) ) {
			$pref_raw = sanitize_text_field( $input['preferred'] );
			$pref_arr = array_filter( array_map( 'trim', explode( ',', strtolower( $pref_raw ) ) ) );
			$pref_clean = array();
			foreach ( $pref_arr as $code ) {
				$code = preg_replace( '/[^a-z]/', '', $code );
				if ( strlen( $code ) === 2 ) {
					$pref_clean[] = $code;
				}
			}
			$output['preferred'] = implode( ',', array_unique( $pref_clean ) );
		} else {
			$output['preferred'] = $defaults['preferred'];
		}

		// Restrict to specific countries (optional comma-separated 2-letter codes).
		if ( isset( $input['only_countries'] ) ) {
			$only_raw = sanitize_text_field( $input['only_countries'] );
			$only_arr = array_filter( array_map( 'trim', explode( ',', strtolower( $only_raw ) ) ) );
			$only_clean = array();
			foreach ( $only_arr as $code ) {
				$code = preg_replace( '/[^a-z]/', '', $code );
				if ( strlen( $code ) === 2 ) {
					$only_clean[] = $code;
				}
			}
			$output['only_countries'] = implode( ',', array_unique( $only_clean ) );
		} else {
			$output['only_countries'] = '';
		}

		// GeoIP lookup toggle.
		$output['geoip'] = ! empty( $input['geoip'] ) ? 1 : 0;

		// Validation toggle.
		$output['validate'] = ! empty( $input['validate'] ) ? 1 : 0;

		// Invalid message.
		$output['invalid_message'] = isset( $input['invalid_message'] ) ? sanitize_text_field( $input['invalid_message'] ) : $defaults['invalid_message'];

		return $output;
	}

	/**
	 * Enqueue admin styles.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_phone-country-flag-for-formcraft' !== $hook && 'settings_page_fcpf-phone-flag' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'pcff-admin',
			PCFF_PLUGIN_URL . 'assets/css/phone-country-flag-admin.css',
			array(),
			PCFF_VERSION
		);
	}

	/**
	 * Add shortcut settings link on Plugins screen.
	 *
	 * @param array $links Existing plugin links.
	 * @return array Modified links.
	 */
	public function add_plugin_action_links( $links ) {
		$settings_url = admin_url( 'options-general.php?page=phone-country-flag-for-formcraft' );
		$custom_links = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'phone-country-flag-for-formcraft' ) . '</a>',
		);

		return array_merge( $custom_links, $links );
	}

	/**
	 * Render plugin admin settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$options = PCFF_Phone_Flag::get_options();
		?>
		<div class="wrap pcff-admin-wrap">
			<div class="pcff-header">
				<div class="pcff-header-content">
					<h1 class="pcff-title">
						<?php esc_html_e( 'Phone Country Flag for FormCraft', 'phone-country-flag-for-formcraft' ); ?>
						<span class="pcff-badge"><?php echo esc_html( PCFF_VERSION ); ?></span>
					</h1>
					<p class="pcff-subtitle">
						<?php esc_html_e( 'Auto-detect visitor country codes and display international phone flags on FormCraft phone and number fields.', 'phone-country-flag-for-formcraft' ); ?>
					</p>
				</div>
			</div>

			<?php settings_errors(); ?>

			<div class="pcff-container">
				<div class="pcff-main-content">
					<form method="post" action="options.php">
						<?php
						settings_fields( 'pcff_options_group' );
						?>

						<!-- FormCraft Direct Field Setup Guide -->
						<div class="pcff-card pcff-guide-card">
							<div class="pcff-card-header">
								<h2><?php esc_html_e( 'How to Target Fields in FormCraft', 'phone-country-flag-for-formcraft' ); ?></h2>
							</div>
							<div class="pcff-card-body">
								<p>
									<?php
									printf(
										/* translators: %s: Custom class code */
										esc_html__( 'You can target any FormCraft field directly by adding the CSS class %s in FormCraft field settings:', 'phone-country-flag-for-formcraft' ),
										'<code>' . esc_html( $options['custom_class'] ) . '</code>'
									);
									?>
								</p>
								<ol class="pcff-steps-list">
									<li><?php esc_html_e( 'Open FormCraft and edit your form.', 'phone-country-flag-for-formcraft' ); ?></li>
									<li><?php esc_html_e( 'Click on the phone or number field to open its Field Options.', 'phone-country-flag-for-formcraft' ); ?></li>
									<li>
										<?php
										printf(
											/* translators: %s: CSS class name */
											esc_html__( 'Under the "Extra Classes" (or "Custom CSS Class") setting, enter %s.', 'phone-country-flag-for-formcraft' ),
											'<code>phone-country-flag</code>'
										);
										?>
									</li>
									<li><?php esc_html_e( 'Save your form. The field will now automatically display the country flag dropdown and dial code!', 'phone-country-flag-for-formcraft' ); ?></li>
								</ol>
							</div>
						</div>

						<!-- Field Targeting Section -->
						<div class="pcff-card">
							<div class="pcff-card-header">
								<h2><?php esc_html_e( 'Field Targeting Settings', 'phone-country-flag-for-formcraft' ); ?></h2>
							</div>
							<div class="pcff-card-body">
								<table class="form-table" role="presentation">
									<tr>
										<th scope="row">
											<label for="pcff_custom_class"><?php esc_html_e( 'Custom Field Class', 'phone-country-flag-for-formcraft' ); ?></label>
										</th>
										<td>
											<input type="text" id="pcff_custom_class" class="regular-text" name="pcff_options[custom_class]" value="<?php echo esc_attr( $options['custom_class'] ); ?>" placeholder="phone-country-flag, fcpf-phone-flag">
											<p class="description">
												<?php esc_html_e( 'Add this class to any FormCraft field in Field Options > Extra Class to directly enable the phone country flag.', 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="pcff_keywords"><?php esc_html_e( 'Auto-detect Keywords', 'phone-country-flag-for-formcraft' ); ?></label>
										</th>
										<td>
											<input type="text" id="pcff_keywords" class="regular-text" name="pcff_options[keywords]" value="<?php echo esc_attr( $options['keywords'] ); ?>">
											<p class="description">
												<?php esc_html_e( 'Comma-separated keywords. FormCraft fields whose label, placeholder, or name matches one of these words will automatically get the country flag.', 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="pcff_selector"><?php esc_html_e( 'Custom CSS Selector (Optional)', 'phone-country-flag-for-formcraft' ); ?></label>
										</th>
										<td>
											<input type="text" id="pcff_selector" class="regular-text" name="pcff_options[selector]" value="<?php echo esc_attr( $options['selector'] ); ?>" placeholder=".formcraft-css input[name='field3']">
											<p class="description">
												<?php esc_html_e( 'Optional custom CSS selector for advanced targeting. Leave empty for automatic field detection.', 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Country & GeoIP Section -->
						<div class="pcff-card">
							<div class="pcff-card-header">
								<h2><?php esc_html_e( 'Country & GeoIP Settings', 'phone-country-flag-for-formcraft' ); ?></h2>
							</div>
							<div class="pcff-card-body">
								<table class="form-table" role="presentation">
									<tr>
										<th scope="row"><?php esc_html_e( 'Auto-Detect Country', 'phone-country-flag-for-formcraft' ); ?></th>
										<td>
											<label for="pcff_geoip">
												<input type="checkbox" id="pcff_geoip" name="pcff_options[geoip]" value="1" <?php checked( $options['geoip'], 1 ); ?>>
												<?php esc_html_e( "Detect visitor's country automatically from their IP address", 'phone-country-flag-for-formcraft' ); ?>
											</label>
											<p class="description">
												<?php esc_html_e( "Uses browser-based GeoIP lookup (ipwho.is with ipapi.co fallback). The result is cached locally in the visitor's browser for 7 days to eliminate redundant lookups.", 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="pcff_default_country"><?php esc_html_e( 'Default Fallback Country', 'phone-country-flag-for-formcraft' ); ?></label>
										</th>
										<td>
											<input type="text" id="pcff_default_country" class="small-text" name="pcff_options[default_country]" value="<?php echo esc_attr( $options['default_country'] ); ?>" maxlength="2">
											<p class="description">
												<?php esc_html_e( '2-letter ISO country code (e.g., in, us, gb, ca, ae). Used when auto-detection is disabled or fails.', 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="pcff_preferred"><?php esc_html_e( 'Preferred Countries', 'phone-country-flag-for-formcraft' ); ?></label>
										</th>
										<td>
											<input type="text" id="pcff_preferred" class="regular-text" name="pcff_options[preferred]" value="<?php echo esc_attr( $options['preferred'] ); ?>" placeholder="in,us,gb,ae">
											<p class="description">
												<?php esc_html_e( 'Comma-separated 2-letter country codes shown at the top of the dropdown list. Example: in,us,gb,ae', 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="pcff_only_countries"><?php esc_html_e( 'Restrict Allowed Countries', 'phone-country-flag-for-formcraft' ); ?></label>
										</th>
										<td>
											<input type="text" id="pcff_only_countries" class="regular-text" name="pcff_options[only_countries]" value="<?php echo esc_attr( $options['only_countries'] ); ?>" placeholder="in,us,gb">
											<p class="description">
												<?php esc_html_e( 'Optional. Leave blank to allow all countries, or enter comma-separated codes (e.g., us,ca,gb) to limit options.', 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<!-- Validation Section -->
						<div class="pcff-card">
							<div class="pcff-card-header">
								<h2><?php esc_html_e( 'Phone Number Validation', 'phone-country-flag-for-formcraft' ); ?></h2>
							</div>
							<div class="pcff-card-body">
								<table class="form-table" role="presentation">
									<tr>
										<th scope="row"><?php esc_html_e( 'Real-time Validation', 'phone-country-flag-for-formcraft' ); ?></th>
										<td>
											<label for="pcff_validate">
												<input type="checkbox" id="pcff_validate" name="pcff_options[validate]" value="1" <?php checked( $options['validate'], 1 ); ?>>
												<?php esc_html_e( 'Validate international number format on input blur and change', 'phone-country-flag-for-formcraft' ); ?>
											</label>
											<p class="description">
												<?php esc_html_e( 'Validates against Google libphonenumber standards via bundled utils script.', 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<label for="pcff_invalid_message"><?php esc_html_e( 'Invalid Number Message', 'phone-country-flag-for-formcraft' ); ?></label>
										</th>
										<td>
											<input type="text" id="pcff_invalid_message" class="regular-text" name="pcff_options[invalid_message]" value="<?php echo esc_attr( $options['invalid_message'] ); ?>">
											<p class="description">
												<?php esc_html_e( 'Error message displayed beneath the input field when an invalid number is entered.', 'phone-country-flag-for-formcraft' ); ?>
											</p>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<?php submit_button( __( 'Save Settings', 'phone-country-flag-for-formcraft' ), 'primary' ); ?>
					</form>
				</div>

				<!-- Sidebar Info Column -->
				<div class="pcff-sidebar">
					<div class="pcff-card">
						<div class="pcff-card-header">
							<h3><?php esc_html_e( 'About Plugin', 'phone-country-flag-for-formcraft' ); ?></h3>
						</div>
						<div class="pcff-card-body">
							<p>
								<?php esc_html_e( 'Phone Country Flag for FormCraft is a high-performance enhancement plugin that adds country flags and dial code detection to FormCraft forms.', 'phone-country-flag-for-formcraft' ); ?>
							</p>
							<ul class="pcff-meta-list">
								<li><strong><?php esc_html_e( 'Version:', 'phone-country-flag-for-formcraft' ); ?></strong> <?php echo esc_html( PCFF_VERSION ); ?></li>
								<li><strong><?php esc_html_e( 'Library:', 'phone-country-flag-for-formcraft' ); ?></strong> intl-tel-input <?php echo esc_html( PCFF_ITI_VERSION ); ?></li>
								<li><strong><?php esc_html_e( 'Author:', 'phone-country-flag-for-formcraft' ); ?></strong> Parth Kanani</li>
								<li><strong><?php esc_html_e( 'License:', 'phone-country-flag-for-formcraft' ); ?></strong> GPLv2 or later</li>
							</ul>
						</div>
					</div>

					<div class="pcff-card">
						<div class="pcff-card-header">
							<h3><?php esc_html_e( 'Support & Donations', 'phone-country-flag-for-formcraft' ); ?></h3>
						</div>
						<div class="pcff-card-body">
							<p>
								<?php esc_html_e( 'If you find this free plugin useful, consider supporting its active development and maintenance:', 'phone-country-flag-for-formcraft' ); ?>
							</p>
							<p>
								<a href="https://pages.razorpay.com/pl_T7Kh8oN3Z8jAyN/view" target="_blank" rel="noopener noreferrer" class="button button-secondary pcff-donate-btn">
									<?php esc_html_e( '☕ Support / Donate via Razorpay', 'phone-country-flag-for-formcraft' ); ?>
								</a>
							</p>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}

// Backward compatibility alias class.
if ( ! class_exists( 'FCPF_Admin' ) ) {
	class_alias( 'PCFF_Admin', 'FCPF_Admin' );
}
