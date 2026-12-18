<?php
/**
 * WooCommerce Checkout, Cart, My Account & Admin Order Integration
 *
 * Supports Classic Checkout, Cart Shipping Calculator, My Account Edit Address,
 * WooCommerce Block Checkout, and HPOS / Legacy Admin Order screens.
 *
 * @package BD_Cities_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class BD_Cities_Checkout {

	/**
	 * Singleton instance.
	 *
	 * @var BD_Cities_Checkout|null
	 */
	private static $instance = null;

	/**
	 * Data manager instance.
	 *
	 * @var BD_Cities_Data
	 */
	private $data;

	/**
	 * Get singleton instance.
	 *
	 * @return BD_Cities_Checkout
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->data = BD_Cities_Data::get_instance();

		// States & Locale configuration (used by both Classic & Block Checkout).
		add_filter( 'woocommerce_states', array( $this, 'filter_woocommerce_states' ), 20 );
		add_filter( 'woocommerce_get_country_locale', array( $this, 'filter_country_locale' ), 20 );
		add_filter( 'woocommerce_default_address_fields', array( $this, 'filter_default_address_fields' ), 20 );

		// Classic checkout / Edit Address city field override.
		add_filter( 'woocommerce_billing_fields', array( $this, 'filter_billing_fields' ), 20, 2 );
		add_filter( 'woocommerce_shipping_fields', array( $this, 'filter_shipping_fields' ), 20, 2 );
		add_filter( 'woocommerce_form_field_city', array( $this, 'render_city_field' ), 10, 4 );

		// Default country behavior.
		add_filter( 'default_checkout_billing_country', array( $this, 'filter_default_country' ), 20 );
		add_filter( 'default_checkout_shipping_country', array( $this, 'filter_default_country' ), 20 );

		// Sync 3-level state selection into order city when needed (Classic + Store API Block Checkout).
		add_filter( 'woocommerce_checkout_posted_data', array( $this, 'sync_three_level_posted_city' ), 20 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'sync_three_level_block_order_city' ), 20, 2 );

		// Frontend & Admin Order assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ), 30 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_order_assets' ) );
	}

	/**
	 * Check whether Bangladesh is allowed by store settings.
	 *
	 * @return bool
	 */
	private function is_bd_allowed() {
		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			return true;
		}

		$allowed = array_merge(
			WC()->countries->get_allowed_countries(),
			WC()->countries->get_shipping_countries()
		);

		return isset( $allowed['BD'] );
	}

	/**
	 * Check whether 2-level city dropdown is active.
	 *
	 * @return bool
	 */
	private function is_city_dropdown_enabled() {
		$settings = $this->data->get_settings();
		if ( 'two_level' !== $settings['mode'] ) {
			return false;
		}
		if ( 'districts_only' === $settings['preset'] ) {
			return false;
		}
		return $this->is_bd_allowed();
	}

	/**
	 * Override WooCommerce states for BD.
	 *
	 * @param array $states States by country code.
	 * @return array
	 */
	public function filter_woocommerce_states( $states ) {
		if ( ! $this->is_bd_allowed() ) {
			return $states;
		}

		$settings = $this->data->get_settings();
		if ( 'three_level' === $settings['mode'] ) {
			$three_level  = $this->data->get_three_level_states_data();
			$states['BD'] = $three_level['states'];
		} else {
			$states['BD'] = $this->data->get_districts( false );
		}

		return $states;
	}

	/**
	 * Configure Bangladesh country locale (affects Classic & Block Checkout).
	 *
	 * @param array $locales Country locales.
	 * @return array
	 */
	public function filter_country_locale( $locales ) {
		$settings = $this->data->get_settings();

		if ( ! isset( $locales['BD'] ) || ! is_array( $locales['BD'] ) ) {
			$locales['BD'] = array();
		}

		$state_label = ( '' !== $settings['state_label'] && 'District' !== $settings['state_label'] )
			? $settings['state_label']
			: __( 'District', 'bd-cities-for-woocommerce' );
		$city_label  = ( '' !== $settings['city_label'] && 'City / Area' !== $settings['city_label'] )
			? $settings['city_label']
			: __( 'City / Area', 'bd-cities-for-woocommerce' );

		$locales['BD']['state'] = array_merge(
			$locales['BD']['state'] ?? array(),
			array(
				'label'    => $state_label,
				'required' => true,
				'hidden'   => false,
				'priority' => absint( $settings['state_priority'] ),
			)
		);

		$city_locale = array(
			'label'    => $city_label,
			'priority' => absint( $settings['city_priority'] ),
		);

		if ( 'three_level' === $settings['mode'] && 'hide_city' === $settings['three_level_city_behavior'] ) {
			$city_locale['required'] = false;
			$city_locale['hidden']   = true;
		}

		$locales['BD']['city'] = array_merge( $locales['BD']['city'] ?? array(), $city_locale );

		if ( 'optional' === $settings['postcode_behavior'] ) {
			$locales['BD']['postcode'] = array_merge(
				$locales['BD']['postcode'] ?? array(),
				array(
					'required' => false,
				)
			);
		} elseif ( 'hide_bd' === $settings['postcode_behavior'] ) {
			$locales['BD']['postcode'] = array_merge(
				$locales['BD']['postcode'] ?? array(),
				array(
					'required' => false,
					'hidden'   => true,
				)
			);
		}

		return $locales;
	}

	/**
	 * Adjust default address field priorities/labels when Bangladesh is the active country.
	 *
	 * @param array $fields Default address fields.
	 * @return array
	 */
	public function filter_default_address_fields( $fields ) {
		$settings = $this->data->get_settings();

		if ( isset( $fields['state'] ) ) {
			$fields['state']['priority'] = absint( $settings['state_priority'] );
		}
		if ( isset( $fields['city'] ) ) {
			$fields['city']['priority'] = absint( $settings['city_priority'] );
		}

		if ( 'lock_bd' === $settings['country_behavior'] && isset( $fields['country'] ) ) {
			$fields['country']['class']   = array_merge( $fields['country']['class'] ?? array(), array( 'bd-cities-locked-country' ) );
			$fields['country']['default'] = 'BD';
		}

		return $fields;
	}

	/**
	 * Modify billing fields for 2-level city dropdown or 3-level hidden city.
	 *
	 * @param array  $fields  Billing fields.
	 * @param string $country Selected country code.
	 * @return array
	 */
	public function filter_billing_fields( $fields, $country ) {
		return $this->adjust_address_fields( $fields, 'billing', $country );
	}

	/**
	 * Modify shipping fields for 2-level city dropdown or 3-level hidden city.
	 *
	 * @param array  $fields  Shipping fields.
	 * @param string $country Selected country code.
	 * @return array
	 */
	public function filter_shipping_fields( $fields, $country ) {
		return $this->adjust_address_fields( $fields, 'shipping', $country );
	}

	/**
	 * Apply field overrides for billing or shipping fields.
	 *
	 * @param array  $fields  Fields array.
	 * @param string $prefix  'billing' or 'shipping'.
	 * @param string $country Country code.
	 * @return array
	 */
	private function adjust_address_fields( $fields, $prefix, $country ) {
		$settings  = $this->data->get_settings();
		$city_key  = $prefix . '_city';
		$state_key = $prefix . '_state';

		$state_label = ( '' !== $settings['state_label'] && 'District' !== $settings['state_label'] )
			? $settings['state_label']
			: __( 'District', 'bd-cities-for-woocommerce' );
		$city_label  = ( '' !== $settings['city_label'] && 'City / Area' !== $settings['city_label'] )
			? $settings['city_label']
			: __( 'City / Area', 'bd-cities-for-woocommerce' );

		if ( isset( $fields[ $state_key ] ) ) {
			$fields[ $state_key ]['label']    = $state_label;
			$fields[ $state_key ]['priority'] = absint( $settings['state_priority'] );
		}

		if ( isset( $fields[ $city_key ] ) ) {
			$fields[ $city_key ]['label']    = $city_label;
			$fields[ $city_key ]['priority'] = absint( $settings['city_priority'] );

			if ( $this->is_city_dropdown_enabled() ) {
				$fields[ $city_key ]['type'] = 'city';
			} elseif ( 'three_level' === $settings['mode'] && 'hide_city' === $settings['three_level_city_behavior'] ) {
				if ( '' === $country || 'BD' === $country ) {
					$fields[ $city_key ]['required'] = false;
					$fields[ $city_key ]['class'][]  = 'bd-cities-hidden-field';
				}
			}
		}

		if ( 'hide_bd' === $settings['postcode_behavior'] && isset( $fields[ $prefix . '_postcode' ] ) && ( '' === $country || 'BD' === $country ) ) {
			$fields[ $prefix . '_postcode' ]['required'] = false;
			$fields[ $prefix . '_postcode' ]['class'][]  = 'bd-cities-hidden-field';
		} elseif ( 'optional' === $settings['postcode_behavior'] && isset( $fields[ $prefix . '_postcode' ] ) && ( '' === $country || 'BD' === $country ) ) {
			$fields[ $prefix . '_postcode' ]['required'] = false;
		}

		return $fields;
	}

	/**
	 * Render city form field as <select> for Bangladesh when 2-level dropdown is active,
	 * or fall back to standard text input for non-BD countries.
	 *
	 * @param string $field Field HTML.
	 * @param string $key   Field key.
	 * @param array  $args  Field arguments.
	 * @param string $value Current field value.
	 * @return string
	 */
	public function render_city_field( $field, $key, $args, $value ) {
		if ( ! $this->is_city_dropdown_enabled() ) {
			return $field;
		}

		$after = ! empty( $args['clear'] ) ? '<div class="clear"></div>' : '';

		if ( ! empty( $args['required'] ) ) {
			$args['class'][] = 'validate-required';
			$required        = ' <abbr class="required" title="' . esc_attr__( 'required', 'woocommerce' ) . '">*</abbr>';
		} else {
			$required = '';
		}

		$custom_attributes = array();
		if ( ! empty( $args['custom_attributes'] ) && is_array( $args['custom_attributes'] ) ) {
			foreach ( $args['custom_attributes'] as $attribute => $attribute_value ) {
				$custom_attributes[] = esc_attr( $attribute ) . '="' . esc_attr( $attribute_value ) . '"';
			}
		}

		if ( ! empty( $args['validate'] ) && is_array( $args['validate'] ) ) {
			foreach ( $args['validate'] as $validate ) {
				$args['class'][] = 'validate-' . sanitize_html_class( $validate );
			}
		}

		$is_billing  = ( false !== strpos( $key, 'billing_' ) );
		$country_key = $is_billing ? 'billing_country' : 'shipping_country';
		$state_key   = $is_billing ? 'billing_state' : 'shipping_state';

		$current_cc = WC()->checkout() ? WC()->checkout()->get_value( $country_key ) : '';
		if ( '' === $current_cc && WC()->customer ) {
			$current_cc = $is_billing ? WC()->customer->get_billing_country() : WC()->customer->get_shipping_country();
		}
		if ( '' === $current_cc ) {
			$current_cc = WC()->countries->get_base_country();
		}

		$current_sc = WC()->checkout() ? WC()->checkout()->get_value( $state_key ) : '';
		if ( '' === $current_sc && WC()->customer ) {
			$current_sc = $is_billing ? WC()->customer->get_billing_state() : WC()->customer->get_shipping_state();
		}

		$cities_map = ( 'BD' === $current_cc ) ? $this->data->get_all_active_cities() : array();

		$output  = '<p class="form-row ' . esc_attr( implode( ' ', (array) $args['class'] ) ) . '" id="' . esc_attr( $args['id'] ) . '_field" data-priority="' . esc_attr( $args['priority'] ?? '' ) . '">';
		if ( ! empty( $args['label'] ) ) {
			$output .= '<label for="' . esc_attr( $args['id'] ) . '" class="' . esc_attr( implode( ' ', (array) $args['label_class'] ) ) . '">' . esc_html( $args['label'] ) . $required . '</label>';
		}
		$output .= '<span class="woocommerce-input-wrapper">';

		if ( 'BD' === $current_cc && ! empty( $cities_map ) ) {
			$dropdown_cities = array();
			if ( $current_sc && isset( $cities_map[ $current_sc ] ) ) {
				$dropdown_cities = $cities_map[ $current_sc ];
			}

			$input_classes = array_merge( array( 'city_select', 'bd-city-select' ), (array) $args['input_class'] );
			$placeholder   = ! empty( $args['placeholder'] ) ? $args['placeholder'] : __( 'Select City / Area...', 'bd-cities-for-woocommerce' );

			$output .= '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" class="' . esc_attr( implode( ' ', $input_classes ) ) . '" ' . implode( ' ', $custom_attributes ) . ' data-placeholder="' . esc_attr( $placeholder ) . '">';
			$output .= '<option value="">' . esc_html__( 'Select City / Area...', 'bd-cities-for-woocommerce' ) . '</option>';

			$has_current_value = false;
			foreach ( $dropdown_cities as $city_name ) {
				if ( (string) $value === (string) $city_name ) {
					$has_current_value = true;
				}
				$output .= '<option value="' . esc_attr( $city_name ) . '" ' . selected( $value, $city_name, false ) . '>' . esc_html( $city_name ) . '</option>';
			}

			// Preserve an existing saved city value even if removed/renamed later.
			if ( '' !== (string) $value && ! $has_current_value && ! empty( $current_sc ) ) {
				$output .= '<option value="' . esc_attr( $value ) . '" selected="selected">' . esc_html( $value ) . '</option>';
			}

			$output .= '</select>';
		} else {
			$output .= '<input type="text" class="input-text ' . esc_attr( implode( ' ', (array) $args['input_class'] ) ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $args['placeholder'] ?? '' ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" ' . implode( ' ', $custom_attributes ) . ' />';
		}

		if ( ! empty( $args['description'] ) ) {
			$output .= '<span class="description">' . esc_html( $args['description'] ) . '</span>';
		}

		$output .= '</span></p>' . $after;

		return $output;
	}

	/**
	 * Pre-select or lock checkout country to BD when configured.
	 *
	 * @param string $country Current default country.
	 * @return string
	 */
	public function filter_default_country( $country ) {
		$settings = $this->data->get_settings();

		if ( 'lock_bd' === $settings['country_behavior'] ) {
			return 'BD';
		}

		if ( 'preselect_bd' === $settings['country_behavior'] && '' === (string) $country ) {
			return 'BD';
		}

		return $country;
	}

	/**
	 * Auto-populate posted city from 3-level state selection on Classic Checkout if needed.
	 *
	 * @param array $data Posted checkout data.
	 * @return array
	 */
	public function sync_three_level_posted_city( $data ) {
		$settings = $this->data->get_settings();
		if ( 'three_level' !== $settings['mode'] || 'keep_editable' === $settings['three_level_city_behavior'] ) {
			return $data;
		}

		$three_level = $this->data->get_three_level_states_data();
		$meta        = $three_level['meta'];

		foreach ( array( 'billing', 'shipping' ) as $prefix ) {
			$country = $data[ $prefix . '_country' ] ?? '';
			$state   = $data[ $prefix . '_state' ] ?? '';
			if ( 'BD' === $country && '' !== $state && isset( $meta[ $state ] ) ) {
				$resolved_city = '' !== $meta[ $state ]['city'] ? $meta[ $state ]['city'] : $meta[ $state ]['district_name'];
				if ( 'hide_city' === $settings['three_level_city_behavior'] || empty( $data[ $prefix . '_city' ] ) ) {
					$data[ $prefix . '_city' ] = $resolved_city;
				}
			}
		}

		return $data;
	}

	/**
	 * Sync 3-level state city into order created via WooCommerce Block Checkout Store API.
	 *
	 * @param WC_Order        $order   Order object.
	 * @param WP_REST_Request $request REST request.
	 */
	public function sync_three_level_block_order_city( $order, $request ) {
		$settings = $this->data->get_settings();
		if ( 'three_level' !== $settings['mode'] || 'keep_editable' === $settings['three_level_city_behavior'] ) {
			return;
		}

		$three_level = $this->data->get_three_level_states_data();
		$meta        = $three_level['meta'];

		if ( 'BD' === $order->get_billing_country() ) {
			$b_state = $order->get_billing_state();
			if ( isset( $meta[ $b_state ] ) && ( 'hide_city' === $settings['three_level_city_behavior'] || '' === $order->get_billing_city() ) ) {
				$city_val = '' !== $meta[ $b_state ]['city'] ? $meta[ $b_state ]['city'] : $meta[ $b_state ]['district_name'];
				$order->set_billing_city( $city_val );
			}
		}

		if ( 'BD' === $order->get_shipping_country() ) {
			$s_state = $order->get_shipping_state();
			if ( isset( $meta[ $s_state ] ) && ( 'hide_city' === $settings['three_level_city_behavior'] || '' === $order->get_shipping_city() ) ) {
				$city_val = '' !== $meta[ $s_state ]['city'] ? $meta[ $s_state ]['city'] : $meta[ $s_state ]['district_name'];
				$order->set_shipping_city( $city_val );
			}
		}
	}

	/**
	 * Enqueue frontend checkout/cart/my-account CSS & JS.
	 */
	public function enqueue_frontend_assets() {
		if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) || ! function_exists( 'is_wc_endpoint_url' ) ) {
			return;
		}

		if ( ! is_cart() && ! is_checkout() && ! is_wc_endpoint_url( 'edit-address' ) ) {
			return;
		}

		if ( ! $this->is_bd_allowed() ) {
			return;
		}

		$settings = $this->data->get_settings();

		wp_enqueue_style(
			'bd-cities-checkout',
			BD_CITIES_URL . 'assets/css/checkout.css',
			array(),
			BD_CITIES_VERSION
		);

		$deps = array( 'jquery', 'woocommerce' );
		if ( 'yes' === $settings['enable_select2'] ) {
			if ( wp_style_is( 'select2', 'registered' ) ) {
				wp_enqueue_style( 'select2' );
			}
			if ( wp_script_is( 'selectWoo', 'registered' ) ) {
				$deps[] = 'selectWoo';
			} elseif ( wp_script_is( 'select2', 'registered' ) ) {
				$deps[] = 'select2';
			}
		}

		wp_enqueue_script(
			'bd-cities-checkout',
			BD_CITIES_URL . 'assets/js/checkout.js',
			$deps,
			BD_CITIES_VERSION,
			true
		);

		$three_level_city_map     = array();
		$three_level_district_map = array();
		if ( 'three_level' === $settings['mode'] ) {
			$three_level = $this->data->get_three_level_states_data();
			foreach ( $three_level['meta'] as $code => $info ) {
				$three_level_district_map[ $code ] = $info['district_code'];
				$three_level_city_map[ $code ]     = ! empty( $info['is_expanded'] ) ? $info['city'] : '';
			}
		}

		$cities_for_js = array();
		if ( 'districts_only' !== $settings['preset'] && ! ( 'three_level' === $settings['mode'] && 'hide_city' === $settings['three_level_city_behavior'] ) ) {
			$cities_for_js = $this->data->get_all_active_cities();
		}

		wp_localize_script(
			'bd-cities-checkout',
			'bdCitiesParams',
			array(
				'mode'                      => $settings['mode'],
				'preset'                    => $settings['preset'],
				'cities'                    => $cities_for_js,
				'threeLevelCities'          => $three_level_city_map,
				'threeLevelDistricts'       => $three_level_district_map,
				'threeLevelCityBehavior'    => $settings['three_level_city_behavior'],
				'enableSelect2'             => ( 'yes' === $settings['enable_select2'] ),
				'countryBehavior'           => $settings['country_behavior'],
				'postcodeBehavior'          => $settings['postcode_behavior'],
				'i18n'                      => array(
					'selectCity'        => __( 'Select City / Area...', 'bd-cities-for-woocommerce' ),
					'selectStateFirst'  => __( 'Select District first...', 'bd-cities-for-woocommerce' ),
					'searchPlaceholder' => __( 'Search or select city / area...', 'bd-cities-for-woocommerce' ),
					'noMatches'         => __( 'No matching city or area found.', 'bd-cities-for-woocommerce' ),
					'customEntry'       => __( 'Type custom area...', 'bd-cities-for-woocommerce' ),
					'searchDistrict'    => __( 'Search or select district...', 'bd-cities-for-woocommerce' ),
					'noDistrictMatches' => __( 'No matching district found.', 'bd-cities-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Enqueue admin order screen autocomplete helper (Legacy & HPOS).
	 *
	 * @param string $hook_suffix Current admin page suffix.
	 */
	public function enqueue_admin_order_assets( $hook_suffix ) {
		if ( ! $this->is_city_dropdown_enabled() ) {
			return;
		}

		$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$screen_id = $screen ? $screen->id : '';

		$is_order_screen = in_array( $screen_id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true )
			|| ( 'post.php' === $hook_suffix && 'shop_order' === $screen_id );

		if ( ! $is_order_screen ) {
			return;
		}

		wp_enqueue_script(
			'bd-cities-admin-order',
			BD_CITIES_URL . 'assets/js/admin-order.js',
			array( 'jquery' ),
			BD_CITIES_VERSION,
			true
		);

		wp_localize_script(
			'bd-cities-admin-order',
			'bdCitiesAdminOrder',
			array(
				'cities' => $this->data->get_all_active_cities(),
			)
		);
	}
}
