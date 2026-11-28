<?php
/**
 * Main Plugin Class.
 *
 * @package Phone_Country_Flag_For_FormCraft
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class PCFF_Phone_Flag
 */
class PCFF_Phone_Flag {

	/**
	 * Single instance of the class.
	 *
	 * @var PCFF_Phone_Flag|null
	 */
	private static $instance = null;

	/**
	 * Admin settings handler.
	 *
	 * @var PCFF_Admin|null
	 */
	public $admin = null;

	/**
	 * Frontend assets handler.
	 *
	 * @var PCFF_Frontend|null
	 */
	public $frontend = null;

	/**
	 * Main instance accessor.
	 *
	 * @return PCFF_Phone_Flag
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_components();
	}

	/**
	 * Initialize components.
	 */
	private function init_components() {
		if ( is_admin() ) {
			$this->admin = new PCFF_Admin();
		}

		$this->frontend = new PCFF_Frontend();
	}

	/**
	 * Get default configuration options.
	 *
	 * @return array
	 */
	public static function get_default_options() {
		return array(
			'custom_class'    => 'phone-country-flag, fcpf-phone-flag',
			'selector'        => '',
			'keywords'        => 'mobile,phone,whatsapp,contact,tel',
			'default_country' => 'in',
			'preferred'       => 'in,us,gb,ae',
			'only_countries'  => '',
			'geoip'           => 1,
			'validate'        => 1,
			'invalid_message' => __( 'Please enter a valid phone number.', 'phone-country-flag-for-formcraft' ),
		);
	}

	/**
	 * Retrieve saved plugin options merged with defaults.
	 *
	 * @return array
	 */
	public static function get_options() {
		$saved = get_option( 'pcff_options', null );

		// Fallback to legacy options if available.
		if ( null === $saved ) {
			$saved = get_option( 'fcpf_options', array() );
		}

		$defaults = self::get_default_options();

		return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	}
}

// Backward compatibility alias class.
if ( ! class_exists( 'FCPF_Phone_Flag' ) ) {
	class_alias( 'PCFF_Phone_Flag', 'FCPF_Phone_Flag' );
}
