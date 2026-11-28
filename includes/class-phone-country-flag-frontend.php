<?php
/**
 * Frontend Assets & Scripts Handler.
 *
 * @package Phone_Country_Flag_For_FormCraft
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PCFF_Frontend
 */
class PCFF_Frontend {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Enqueue front-end stylesheets and scripts.
	 */
	public function enqueue_frontend_assets() {
		$options = PCFF_Phone_Flag::get_options();

		// Local vendor styles for intl-tel-input.
		wp_enqueue_style(
			'pcff-iti',
			PCFF_PLUGIN_URL . 'assets/vendor/intl-tel-input/css/intlTelInput.min.css',
			array(),
			PCFF_ITI_VERSION
		);

		// Plugin custom integration styles.
		wp_enqueue_style(
			'pcff-frontend',
			PCFF_PLUGIN_URL . 'assets/css/phone-country-flag.css',
			array( 'pcff-iti' ),
			PCFF_VERSION
		);

		// Local vendor script for intl-tel-input (with defer loading strategy).
		wp_enqueue_script(
			'pcff-iti',
			PCFF_PLUGIN_URL . 'assets/vendor/intl-tel-input/js/intlTelInput.min.js',
			array(),
			PCFF_ITI_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		// Plugin frontend detection and binding logic.
		wp_enqueue_script(
			'pcff-frontend',
			PCFF_PLUGIN_URL . 'assets/js/phone-country-flag.js',
			array( 'pcff-iti' ),
			PCFF_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		// Parse country arrays.
		$preferred      = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $options['preferred'] ) ) ) );
		$only_countries = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $options['only_countries'] ) ) ) );

		// Localize frontend parameters.
		$localized_data = array(
			'customClass'    => sanitize_text_field( $options['custom_class'] ),
			'selector'       => sanitize_text_field( $options['selector'] ),
			'keywords'       => sanitize_text_field( $options['keywords'] ),
			'defaultCountry' => sanitize_text_field( strtolower( (string) $options['default_country'] ) ),
			'preferred'      => array_values( $preferred ),
			'onlyCountries'  => array_values( $only_countries ),
			'geoip'          => (bool) $options['geoip'],
			'validate'       => (bool) $options['validate'],
			'invalidMessage' => esc_html( $options['invalid_message'] ),
			'utils'          => esc_url( PCFF_PLUGIN_URL . 'assets/vendor/intl-tel-input/js/utils.js' ),
		);

		wp_localize_script(
			'pcff-frontend',
			'PCFF',
			$localized_data
		);

		// Backward compatibility localization object for existing themes/scripts.
		wp_localize_script(
			'pcff-frontend',
			'FCPF',
			$localized_data
		);
	}
}

// Backward compatibility alias class.
if ( ! class_exists( 'FCPF_Frontend' ) ) {
	class_alias( 'PCFF_Frontend', 'FCPF_Frontend' );
}
