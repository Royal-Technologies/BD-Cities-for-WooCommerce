<?php
/**
 * Bangladesh Districts & Cities Data Manager
 *
 * Handles built-in Bangladesh presets, custom user cities/districts,
 * 3-level state key generation, and import/export operations.
 *
 * @package BD_Cities_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class BD_Cities_Data {

	/**
	 * Option key for plugin settings.
	 */
	const OPTION_SETTINGS = 'bd_cities_settings';

	/**
	 * Option key for custom locations and overrides.
	 */
	const OPTION_CUSTOM_DATA = 'bd_cities_custom_data';

	/**
	 * Singleton instance.
	 *
	 * @var BD_Cities_Data|null
	 */
	private static $instance = null;

	/**
	 * Request-level cache of active cities grouped by district code.
	 *
	 * @var array|null
	 */
	private $cached_active_cities = null;

	/**
	 * Request-level cache of 3-level states metadata.
	 *
	 * @var array|null
	 */
	private $cached_three_level = null;

	/**
	 * Get singleton instance.
	 *
	 * @return BD_Cities_Data
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Clear internal request caches.
	 */
	public function flush_cache() {
		$this->cached_active_cities = null;
		$this->cached_three_level   = null;
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	public function get_default_settings() {
		return array(
			'mode'                      => 'two_level',
			'preset'                    => 'dhaka_split_detailed',
			'three_level_scope'         => 'selected',
			'three_level_districts'     => array( 'BD-13', 'DhakaOutside' ),
			'three_level_format'        => 'city_district',
			'three_level_city_behavior' => 'autofill_text',
			'sort_cities'               => 'yes',
			'enable_select2'            => 'yes',
			'country_behavior'          => 'default',
			'postcode_behavior'         => 'default',
			'state_label'               => 'District',
			'city_label'                => 'City / Area',
			'state_priority'            => 70,
			'city_priority'             => 80,
			'delete_on_uninstall'       => 'no',
		);
	}

	/**
	 * Get current settings merged with defaults.
	 *
	 * @return array
	 */
	public function get_settings() {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings = wp_parse_args( $saved, $this->get_default_settings() );
		if ( ! is_array( $settings['three_level_districts'] ) ) {
			$settings['three_level_districts'] = array( 'BD-13', 'DhakaOutside' );
		}

		return $settings;
	}

	/**
	 * Sanitize and save settings.
	 *
	 * @param array $raw Raw input settings.
	 * @return array Sanitized settings.
	 */
	public function save_settings( array $raw ) {
		$defaults = $this->get_default_settings();

		$allowed_modes = array( 'two_level', 'three_level' );
		$mode          = isset( $raw['mode'] ) && in_array( $raw['mode'], $allowed_modes, true ) ? $raw['mode'] : $defaults['mode'];

		$allowed_presets = array_keys( $this->get_presets() );
		$preset          = isset( $raw['preset'] ) && in_array( $raw['preset'], $allowed_presets, true ) ? $raw['preset'] : $defaults['preset'];

		$allowed_scopes    = array( 'selected', 'all' );
		$three_level_scope = isset( $raw['three_level_scope'] ) && in_array( $raw['three_level_scope'], $allowed_scopes, true ) ? $raw['three_level_scope'] : $defaults['three_level_scope'];

		$three_level_districts = array();
		if ( ! empty( $raw['three_level_districts'] ) && is_array( $raw['three_level_districts'] ) ) {
			foreach ( $raw['three_level_districts'] as $dist_code ) {
				$clean_code = $this->sanitize_district_code( $dist_code );
				if ( '' !== $clean_code ) {
					$three_level_districts[] = $clean_code;
				}
			}
			$three_level_districts = array_values( array_unique( $three_level_districts ) );
		}

		$allowed_formats    = array( 'city_district', 'district_city' );
		$three_level_format = isset( $raw['three_level_format'] ) && in_array( $raw['three_level_format'], $allowed_formats, true ) ? $raw['three_level_format'] : $defaults['three_level_format'];

		$allowed_city_behaviors    = array( 'autofill_text', 'keep_editable', 'hide_city' );
		$three_level_city_behavior = isset( $raw['three_level_city_behavior'] ) && in_array( $raw['three_level_city_behavior'], $allowed_city_behaviors, true ) ? $raw['three_level_city_behavior'] : $defaults['three_level_city_behavior'];

		$allowed_country_behaviors = array( 'default', 'preselect_bd', 'lock_bd' );
		$country_behavior          = isset( $raw['country_behavior'] ) && in_array( $raw['country_behavior'], $allowed_country_behaviors, true ) ? $raw['country_behavior'] : $defaults['country_behavior'];

		$allowed_postcode_behaviors = array( 'default', 'optional', 'hide_bd' );
		$postcode_behavior          = isset( $raw['postcode_behavior'] ) && in_array( $raw['postcode_behavior'], $allowed_postcode_behaviors, true ) ? $raw['postcode_behavior'] : $defaults['postcode_behavior'];

		$state_label = isset( $raw['state_label'] ) ? $this->clean_text( $raw['state_label'] ) : $defaults['state_label'];
		if ( '' === $state_label ) {
			$state_label = $defaults['state_label'];
		}

		$city_label = isset( $raw['city_label'] ) ? $this->clean_text( $raw['city_label'] ) : $defaults['city_label'];
		if ( '' === $city_label ) {
			$city_label = $defaults['city_label'];
		}

		$state_priority = isset( $raw['state_priority'] ) ? absint( $raw['state_priority'] ) : $defaults['state_priority'];
		$city_priority  = isset( $raw['city_priority'] ) ? absint( $raw['city_priority'] ) : $defaults['city_priority'];

		$sanitized = array(
			'mode'                      => $mode,
			'preset'                    => $preset,
			'three_level_scope'         => $three_level_scope,
			'three_level_districts'     => $three_level_districts,
			'three_level_format'        => $three_level_format,
			'three_level_city_behavior' => $three_level_city_behavior,
			'sort_cities'               => ( ! empty( $raw['sort_cities'] ) && 'no' !== $raw['sort_cities'] ) ? 'yes' : 'no',
			'enable_select2'            => ( ! empty( $raw['enable_select2'] ) && 'no' !== $raw['enable_select2'] ) ? 'yes' : 'no',
			'country_behavior'          => $country_behavior,
			'postcode_behavior'         => $postcode_behavior,
			'state_label'               => $state_label,
			'city_label'                => $city_label,
			'state_priority'            => $state_priority > 0 ? $state_priority : $defaults['state_priority'],
			'city_priority'             => $city_priority > 0 ? $city_priority : $defaults['city_priority'],
			'delete_on_uninstall'       => ( ! empty( $raw['delete_on_uninstall'] ) && 'yes' === $raw['delete_on_uninstall'] ) ? 'yes' : 'no',
		);

		update_option( self::OPTION_SETTINGS, $sanitized );
		$this->flush_cache();

		return $sanitized;
	}

	/**
	 * Get available built-in dataset presets.
	 *
	 * @return array
	 */
	public function get_presets() {
		return array(
			'dhaka_split_detailed' => array(
				'label'       => __( '65 Zones: Dhaka City + Dhaka Outside (Detailed Areas)', 'bd-cities-for-woocommerce' ),
				'description' => __( 'Splits Dhaka into Dhaka City and Dhaka Outside (Savar, Ashulia, Dhamrai, Keraniganj, Dohar, Nawabganj) with courier-friendly areas.', 'bd-cities-for-woocommerce' ),
			),
			'dhaka_mixt_combined'  => array(
				'label'       => __( '64 Districts: Dhaka Combined Detailed Areas', 'bd-cities-for-woocommerce' ),
				'description' => __( 'Standard 64 districts with all Dhaka city and suburban areas combined under Dhaka.', 'bd-cities-for-woocommerce' ),
			),
			'dhaka_local'          => array(
				'label'       => __( '64 Districts: Dhaka Local Areas', 'bd-cities-for-woocommerce' ),
				'description' => __( 'Standard 64 districts with compact Dhaka local area coverage.', 'bd-cities-for-woocommerce' ),
			),
			'dhaka_thanas_only'    => array(
				'label'       => __( '64 Districts: Dhaka Metropolitan Thanas Only', 'bd-cities-for-woocommerce' ),
				'description' => __( 'Standard 64 districts with 41 Dhaka metropolitan thanas and upazilas for other districts.', 'bd-cities-for-woocommerce' ),
			),
			'districts_only'       => array(
				'label'       => __( '64 Districts Only (Standard City Text Input)', 'bd-cities-for-woocommerce' ),
				'description' => __( 'Shows Bangladesh 64 districts in the State dropdown while keeping the City field as a standard text box.', 'bd-cities-for-woocommerce' ),
			),
		);
	}

	/**
	 * Default custom data structure.
	 *
	 * @return array
	 */
	public function get_default_custom_data() {
		return array(
			'custom_districts'   => array(),
			'district_overrides' => array(),
			'disabled_districts' => array(),
			'added_cities'       => array(),
			'disabled_cities'    => array(),
			'renamed_cities'     => array(),
		);
	}

	/**
	 * Get stored custom locations data.
	 *
	 * @return array
	 */
	public function get_custom_data() {
		$saved = get_option( self::OPTION_CUSTOM_DATA, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$data = wp_parse_args( $saved, $this->get_default_custom_data() );
		foreach ( array_keys( $this->get_default_custom_data() ) as $key ) {
			if ( ! is_array( $data[ $key ] ) ) {
				$data[ $key ] = array();
			}
		}

		return $data;
	}

	/**
	 * Save custom data option.
	 *
	 * @param array $data Custom data array.
	 * @return bool
	 */
	private function save_custom_data( array $data ) {
		update_option( self::OPTION_CUSTOM_DATA, $data );
		$this->flush_cache();
		return true;
	}

	/**
	 * Load raw built-in districts for a preset.
	 *
	 * @param string|null $preset Preset key.
	 * @return array
	 */
	public function get_builtin_districts( $preset = null ) {
		if ( null === $preset ) {
			$settings = $this->get_settings();
			$preset   = $settings['preset'];
		}

		$all = include BD_CITIES_PATH . 'includes/data/districts.php';
		if ( 'dhaka_split_detailed' === $preset && isset( $all['districts_65'] ) ) {
			return $all['districts_65'];
		}

		return isset( $all['districts_64'] ) ? $all['districts_64'] : array();
	}

	/**
	 * Load raw built-in cities for a preset.
	 *
	 * @param string|null $preset Preset key.
	 * @return array
	 */
	public function get_builtin_cities( $preset = null ) {
		if ( null === $preset ) {
			$settings = $this->get_settings();
			$preset   = $settings['preset'];
		}

		if ( 'districts_only' === $preset ) {
			return array();
		}

		$base          = include BD_CITIES_PATH . 'includes/data/places-base.php';
		$dhaka_presets = include BD_CITIES_PATH . 'includes/data/dhaka-presets.php';

		if ( isset( $dhaka_presets[ $preset ] ) && is_array( $dhaka_presets[ $preset ] ) ) {
			foreach ( $dhaka_presets[ $preset ] as $dist_code => $cities ) {
				$base[ $dist_code ] = $cities;
			}
		}

		return $base;
	}

	/**
	 * Get merged districts map.
	 *
	 * @param bool $include_disabled Whether to include disabled districts.
	 * @return array
	 */
	public function get_districts( $include_disabled = false ) {
		$settings    = $this->get_settings();
		$builtin     = $this->get_builtin_districts( $settings['preset'] );
		$custom_data = $this->get_custom_data();

		$districts = array();

		foreach ( $builtin as $code => $name ) {
			if ( ! $include_disabled && ! empty( $custom_data['disabled_districts'][ $code ] ) ) {
				continue;
			}
			$districts[ $code ] = isset( $custom_data['district_overrides'][ $code ] ) && '' !== $custom_data['district_overrides'][ $code ]
				? $custom_data['district_overrides'][ $code ]
				: $name;
		}

		foreach ( $custom_data['custom_districts'] as $code => $name ) {
			if ( ! $include_disabled && ! empty( $custom_data['disabled_districts'][ $code ] ) ) {
				continue;
			}
			$districts[ $code ] = $name;
		}

		return apply_filters( 'bd_cities_districts', $districts, $include_disabled );
	}

	/**
	 * Get structured district rows for admin UI.
	 *
	 * @return array
	 */
	public function get_admin_districts() {
		$settings    = $this->get_settings();
		$builtin     = $this->get_builtin_districts( $settings['preset'] );
		$custom_data = $this->get_custom_data();
		$rows        = array();

		foreach ( $builtin as $code => $name ) {
			$override = $custom_data['district_overrides'][ $code ] ?? '';
			$rows[]   = array(
				'code'          => $code,
				'name'          => '' !== $override ? $override : $name,
				'original_name' => $name,
				'source'        => 'builtin',
				'renamed'       => '' !== $override && $override !== $name,
				'hidden'        => ! empty( $custom_data['disabled_districts'][ $code ] ),
			);
		}

		foreach ( $custom_data['custom_districts'] as $code => $name ) {
			$rows[] = array(
				'code'          => $code,
				'name'          => $name,
				'original_name' => $name,
				'source'        => 'custom',
				'renamed'       => false,
				'hidden'        => ! empty( $custom_data['disabled_districts'][ $code ] ),
			);
		}

		return $rows;
	}

	/**
	 * Get structured city items for a district (for Admin UI).
	 *
	 * @param string $district_code District code.
	 * @return array
	 */
	public function get_admin_cities( $district_code ) {
		$district_code = $this->sanitize_district_code( $district_code );
		$settings      = $this->get_settings();
		$builtin       = $this->get_builtin_cities( $settings['preset'] );
		$custom_data   = $this->get_custom_data();

		$builtin_list = isset( $builtin[ $district_code ] ) && is_array( $builtin[ $district_code ] ) ? $builtin[ $district_code ] : array();
		$added_list   = isset( $custom_data['added_cities'][ $district_code ] ) && is_array( $custom_data['added_cities'][ $district_code ] ) ? $custom_data['added_cities'][ $district_code ] : array();
		$disabled_map = isset( $custom_data['disabled_cities'][ $district_code ] ) && is_array( $custom_data['disabled_cities'][ $district_code ] ) ? $custom_data['disabled_cities'][ $district_code ] : array();
		$renamed_map  = isset( $custom_data['renamed_cities'][ $district_code ] ) && is_array( $custom_data['renamed_cities'][ $district_code ] ) ? $custom_data['renamed_cities'][ $district_code ] : array();

		$items = array();
		$seen  = array();

		foreach ( $builtin_list as $orig_name ) {
			$display = isset( $renamed_map[ $orig_name ] ) && '' !== $renamed_map[ $orig_name ] ? $renamed_map[ $orig_name ] : $orig_name;
			$hidden  = ! empty( $disabled_map[ $orig_name ] );
			$key     = mb_strtolower( $display );

			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;

			$items[] = array(
				'name'          => $display,
				'original_name' => $orig_name,
				'source'        => 'builtin',
				'renamed'       => $display !== $orig_name,
				'hidden'        => $hidden,
			);
		}

		foreach ( $added_list as $custom_name ) {
			$clean = $this->clean_text( $custom_name );
			if ( '' === $clean ) {
				continue;
			}
			$key = mb_strtolower( $clean );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;

			$items[] = array(
				'name'          => $clean,
				'original_name' => $clean,
				'source'        => 'custom',
				'renamed'       => false,
				'hidden'        => ! empty( $disabled_map[ $clean ] ),
			);
		}

		if ( 'yes' === $settings['sort_cities'] ) {
			usort(
				$items,
				static function ( $a, $b ) {
					return strnatcasecmp( $a['name'], $b['name'] );
				}
			);
		}

		return $items;
	}

	/**
	 * Get all active cities grouped by active district code (for frontend checkout).
	 *
	 * @return array
	 */
	public function get_all_active_cities() {
		if ( null !== $this->cached_active_cities ) {
			return $this->cached_active_cities;
		}

		$settings = $this->get_settings();
		if ( 'districts_only' === $settings['preset'] && 'two_level' === $settings['mode'] ) {
			$this->cached_active_cities = array();
			return $this->cached_active_cities;
		}

		$districts = $this->get_districts( false );
		$builtin   = $this->get_builtin_cities( $settings['preset'] );
		$custom    = $this->get_custom_data();
		$result    = array();

		foreach ( array_keys( $districts ) as $dist_code ) {
			$builtin_list = isset( $builtin[ $dist_code ] ) && is_array( $builtin[ $dist_code ] ) ? $builtin[ $dist_code ] : array();
			$added_list   = isset( $custom['added_cities'][ $dist_code ] ) && is_array( $custom['added_cities'][ $dist_code ] ) ? $custom['added_cities'][ $dist_code ] : array();
			$disabled_map = isset( $custom['disabled_cities'][ $dist_code ] ) && is_array( $custom['disabled_cities'][ $dist_code ] ) ? $custom['disabled_cities'][ $dist_code ] : array();
			$renamed_map  = isset( $custom['renamed_cities'][ $dist_code ] ) && is_array( $custom['renamed_cities'][ $dist_code ] ) ? $custom['renamed_cities'][ $dist_code ] : array();

			$cities = array();
			$seen   = array();

			foreach ( $builtin_list as $orig_name ) {
				if ( ! empty( $disabled_map[ $orig_name ] ) ) {
					continue;
				}
				$display = isset( $renamed_map[ $orig_name ] ) && '' !== $renamed_map[ $orig_name ] ? $renamed_map[ $orig_name ] : $orig_name;
				$key     = mb_strtolower( $display );
				if ( '' === $display || isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ] = true;
				$cities[]     = $display;
			}

			foreach ( $added_list as $custom_name ) {
				if ( ! empty( $disabled_map[ $custom_name ] ) ) {
					continue;
				}
				$clean = $this->clean_text( $custom_name );
				$key   = mb_strtolower( $clean );
				if ( '' === $clean || isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ] = true;
				$cities[]     = $clean;
			}

			if ( 'yes' === $settings['sort_cities'] ) {
				natcasesort( $cities );
				$cities = array_values( $cities );
			}

			if ( ! empty( $cities ) ) {
				$result[ $dist_code ] = $cities;
			}
		}

		$this->cached_active_cities = apply_filters( 'bd_cities_places', $result );
		return $this->cached_active_cities;
	}

	/**
	 * Build deterministic, WooCommerce-Shipping-Zone-safe 3-level state key (without colons).
	 *
	 * @param string $district_code District code.
	 * @param string $city_name     City name.
	 * @param array  $used_keys     Reference map of already used keys.
	 * @return string
	 */
	private function generate_three_level_key( $district_code, $city_name, array &$used_keys ) {
		$dist_part = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $district_code ) );
		if ( '' === $dist_part ) {
			$dist_part = 'BD';
		}

		$ascii_city = remove_accents( $city_name );
		$city_slug  = strtoupper( trim( preg_replace( '/[^A-Za-z0-9]+/', '_', $ascii_city ), '_' ) );
		$city_slug  = substr( $city_slug, 0, 28 );

		if ( '' === $city_slug ) {
			$city_slug = strtoupper( substr( md5( mb_strtolower( $city_name ) ), 0, 8 ) );
		}

		$candidate = $dist_part . '_' . $city_slug;
		if ( isset( $used_keys[ $candidate ] ) ) {
			$candidate .= '_' . strtoupper( substr( md5( mb_strtolower( $district_code . '|' . $city_name ) ), 0, 4 ) );
		}

		$counter = 2;
		$base    = $candidate;
		while ( isset( $used_keys[ $candidate ] ) ) {
			$candidate = $base . '_' . $counter;
			++$counter;
		}

		$used_keys[ $candidate ] = true;
		return $candidate;
	}

	/**
	 * Get 3-level states map and metadata for Shipping Zones & checkout.
	 *
	 * @return array{states: array, meta: array}
	 */
	public function get_three_level_states_data() {
		if ( null !== $this->cached_three_level ) {
			return $this->cached_three_level;
		}

		$settings  = $this->get_settings();
		$districts = $this->get_districts( false );
		$cities    = $this->get_all_active_cities();

		$scope        = $settings['three_level_scope'];
		$selected_map = array_flip( $settings['three_level_districts'] );
		$format       = $settings['three_level_format'];

		$states    = array();
		$meta      = array();
		$used_keys = array();

		foreach ( $districts as $dist_code => $dist_name ) {
			$should_expand = ( 'all' === $scope ) || isset( $selected_map[ $dist_code ] );
			$dist_cities   = isset( $cities[ $dist_code ] ) ? $cities[ $dist_code ] : array();

			if ( ! $should_expand || empty( $dist_cities ) ) {
				$used_keys[ $dist_code ] = true;
				$states[ $dist_code ]    = $dist_name;
				$meta[ $dist_code ]      = array(
					'district_code' => $dist_code,
					'district_name' => $dist_name,
					'city'          => '',
					'is_expanded'   => false,
				);
				continue;
			}

			foreach ( $dist_cities as $city_name ) {
				$key = $this->generate_three_level_key( $dist_code, $city_name, $used_keys );
				if ( 'district_city' === $format ) {
					$label = $dist_name . ' - ' . $city_name;
				} else {
					$label = $city_name . ', ' . $dist_name;
				}

				$states[ $key ] = $label;
				$meta[ $key ]   = array(
					'district_code' => $dist_code,
					'district_name' => $dist_name,
					'city'          => $city_name,
					'is_expanded'   => true,
				);
			}
		}

		$states = apply_filters( 'bd_cities_three_level_states', $states, $meta );

		$this->cached_three_level = array(
			'states' => $states,
			'meta'   => $meta,
		);

		return $this->cached_three_level;
	}

	/**
	 * Add a single city to a district.
	 *
	 * @param string $district_code District code.
	 * @param string $city_name     City name.
	 * @return array|WP_Error
	 */
	public function add_city( $district_code, $city_name ) {
		$district_code = $this->sanitize_district_code( $district_code );
		$city_name     = $this->clean_text( $city_name );

		$districts = $this->get_districts( true );
		if ( '' === $district_code || ! isset( $districts[ $district_code ] ) ) {
			return new WP_Error( 'invalid_district', __( 'Please select a valid district.', 'bd-cities-for-woocommerce' ) );
		}

		if ( '' === $city_name ) {
			return new WP_Error( 'empty_city', __( 'City or area name cannot be empty.', 'bd-cities-for-woocommerce' ) );
		}

		$custom_data = $this->get_custom_data();
		$existing    = $this->get_admin_cities( $district_code );
		$target_low  = mb_strtolower( $city_name );

		foreach ( $existing as $item ) {
			if ( mb_strtolower( $item['name'] ) === $target_low ) {
				if ( ! empty( $item['hidden'] ) ) {
					unset( $custom_data['disabled_cities'][ $district_code ][ $item['original_name'] ] );
					$this->save_custom_data( $custom_data );
					return array(
						'status' => 'restored',
						'city'   => $item['name'],
					);
				}

				return new WP_Error(
					'duplicate_city',
					sprintf(
						/* translators: %s: City name. */
						__( '"%s" already exists in this district.', 'bd-cities-for-woocommerce' ),
						$city_name
					)
				);
			}
		}

		if ( ! isset( $custom_data['added_cities'][ $district_code ] ) ) {
			$custom_data['added_cities'][ $district_code ] = array();
		}

		$custom_data['added_cities'][ $district_code ][] = $city_name;
		$this->save_custom_data( $custom_data );

		return array(
			'status' => 'added',
			'city'   => $city_name,
		);
	}

	/**
	 * Bulk add multiple cities (separated by newline or comma).
	 *
	 * @param string $district_code District code.
	 * @param string $raw_input     Newline/comma separated city list.
	 * @return array|WP_Error
	 */
	public function bulk_add_cities( $district_code, $raw_input ) {
		$district_code = $this->sanitize_district_code( $district_code );
		$districts     = $this->get_districts( true );

		if ( '' === $district_code || ! isset( $districts[ $district_code ] ) ) {
			return new WP_Error( 'invalid_district', __( 'Please select a valid district.', 'bd-cities-for-woocommerce' ) );
		}

		$tokens = preg_split( '/[\r\n,]+/', (string) $raw_input );
		if ( ! is_array( $tokens ) ) {
			$tokens = array();
		}

		$added    = 0;
		$restored = 0;
		$skipped  = 0;

		foreach ( $tokens as $token ) {
			$clean = $this->clean_text( $token );
			if ( '' === $clean ) {
				continue;
			}
			$res = $this->add_city( $district_code, $clean );
			if ( is_wp_error( $res ) ) {
				++$skipped;
			} elseif ( 'restored' === $res['status'] ) {
				++$restored;
			} else {
				++$added;
			}
		}

		return array(
			'added'    => $added,
			'restored' => $restored,
			'skipped'  => $skipped,
		);
	}

	/**
	 * Rename a built-in or custom city.
	 *
	 * @param string $district_code District code.
	 * @param string $original_name Original city name.
	 * @param string $new_name      New city name.
	 * @return true|WP_Error
	 */
	public function rename_city( $district_code, $original_name, $new_name ) {
		$district_code = $this->sanitize_district_code( $district_code );
		$original_name = $this->clean_text( $original_name );
		$new_name      = $this->clean_text( $new_name );

		if ( '' === $district_code || '' === $original_name || '' === $new_name ) {
			return new WP_Error( 'invalid_input', __( 'District, original name, and new name are required.', 'bd-cities-for-woocommerce' ) );
		}

		$custom_data = $this->get_custom_data();

		// Prevent collision with another active city in the same district.
		$existing = $this->get_admin_cities( $district_code );
		$new_low  = mb_strtolower( $new_name );
		foreach ( $existing as $item ) {
			if ( $item['original_name'] !== $original_name && mb_strtolower( $item['name'] ) === $new_low ) {
				return new WP_Error( 'duplicate_city', __( 'Another city with this name already exists in this district.', 'bd-cities-for-woocommerce' ) );
			}
		}

		$settings     = $this->get_settings();
		$builtin      = $this->get_builtin_cities( $settings['preset'] );
		$builtin_list = isset( $builtin[ $district_code ] ) ? $builtin[ $district_code ] : array();

		if ( in_array( $original_name, $builtin_list, true ) ) {
			if ( $new_name === $original_name ) {
				unset( $custom_data['renamed_cities'][ $district_code ][ $original_name ] );
			} else {
				$custom_data['renamed_cities'][ $district_code ][ $original_name ] = $new_name;
			}
			$this->save_custom_data( $custom_data );
			return true;
		}

		if ( ! empty( $custom_data['added_cities'][ $district_code ] ) ) {
			foreach ( $custom_data['added_cities'][ $district_code ] as $idx => $val ) {
				if ( $val === $original_name ) {
					$custom_data['added_cities'][ $district_code ][ $idx ] = $new_name;
					if ( isset( $custom_data['disabled_cities'][ $district_code ][ $original_name ] ) ) {
						unset( $custom_data['disabled_cities'][ $district_code ][ $original_name ] );
						$custom_data['disabled_cities'][ $district_code ][ $new_name ] = true;
					}
					$this->save_custom_data( $custom_data );
					return true;
				}
			}
		}

		return new WP_Error( 'not_found', __( 'City could not be found.', 'bd-cities-for-woocommerce' ) );
	}

	/**
	 * Hide or restore a city.
	 *
	 * @param string $district_code District code.
	 * @param string $original_name Original city name.
	 * @param bool   $hide          True to hide, false to show.
	 * @return true|WP_Error
	 */
	public function toggle_city_visibility( $district_code, $original_name, $hide ) {
		$district_code = $this->sanitize_district_code( $district_code );
		$original_name = $this->clean_text( $original_name );

		if ( '' === $district_code || '' === $original_name ) {
			return new WP_Error( 'invalid_input', __( 'Invalid district or city.', 'bd-cities-for-woocommerce' ) );
		}

		$custom_data = $this->get_custom_data();
		if ( $hide ) {
			$custom_data['disabled_cities'][ $district_code ][ $original_name ] = true;
		} else {
			unset( $custom_data['disabled_cities'][ $district_code ][ $original_name ] );
		}

		$this->save_custom_data( $custom_data );
		return true;
	}

	/**
	 * Permanently delete a user-added custom city.
	 *
	 * @param string $district_code District code.
	 * @param string $city_name     Custom city name.
	 * @return true|WP_Error
	 */
	public function delete_custom_city( $district_code, $city_name ) {
		$district_code = $this->sanitize_district_code( $district_code );
		$city_name     = $this->clean_text( $city_name );
		$custom_data   = $this->get_custom_data();

		if ( empty( $custom_data['added_cities'][ $district_code ] ) ) {
			return new WP_Error( 'not_found', __( 'Custom city not found.', 'bd-cities-for-woocommerce' ) );
		}

		$found = false;
		$next  = array();
		foreach ( $custom_data['added_cities'][ $district_code ] as $item ) {
			if ( $item === $city_name ) {
				$found = true;
				continue;
			}
			$next[] = $item;
		}

		if ( ! $found ) {
			return new WP_Error( 'not_found', __( 'Only custom-added cities can be deleted. Built-in cities can be hidden instead.', 'bd-cities-for-woocommerce' ) );
		}

		$custom_data['added_cities'][ $district_code ] = $next;
		unset( $custom_data['disabled_cities'][ $district_code ][ $city_name ] );
		$this->save_custom_data( $custom_data );

		return true;
	}

	/**
	 * Add or rename a district / sub-zone.
	 *
	 * @param string $code District code (empty to auto-generate for custom).
	 * @param string $name District display name.
	 * @return array|WP_Error
	 */
	public function save_district( $code, $name ) {
		$name = $this->clean_text( $name );
		if ( '' === $name ) {
			return new WP_Error( 'empty_name', __( 'District name cannot be empty.', 'bd-cities-for-woocommerce' ) );
		}

		$custom_data = $this->get_custom_data();
		$builtin     = $this->get_builtin_districts();
		$code        = $this->sanitize_district_code( $code );

		if ( '' === $code ) {
			$slug = strtoupper( trim( preg_replace( '/[^A-Za-z0-9]+/', '-', remove_accents( $name ) ), '-' ) );
			if ( '' === $slug ) {
				$slug = strtoupper( substr( md5( $name . microtime( true ) ), 0, 6 ) );
			}
			$code = 'BD-C-' . substr( $slug, 0, 20 );
			$i    = 2;
			$base = $code;
			while ( isset( $builtin[ $code ] ) || isset( $custom_data['custom_districts'][ $code ] ) ) {
				$code = $base . '-' . $i;
				++$i;
			}
		}

		if ( isset( $builtin[ $code ] ) ) {
			if ( $builtin[ $code ] === $name ) {
				unset( $custom_data['district_overrides'][ $code ] );
			} else {
				$custom_data['district_overrides'][ $code ] = $name;
			}
		} else {
			$custom_data['custom_districts'][ $code ] = $name;
		}

		$this->save_custom_data( $custom_data );

		return array(
			'code' => $code,
			'name' => $name,
		);
	}

	/**
	 * Hide or restore a district.
	 *
	 * @param string $code District code.
	 * @param bool   $hide True to hide.
	 * @return true|WP_Error
	 */
	public function toggle_district_visibility( $code, $hide ) {
		$code = $this->sanitize_district_code( $code );
		if ( '' === $code ) {
			return new WP_Error( 'invalid_code', __( 'Invalid district code.', 'bd-cities-for-woocommerce' ) );
		}

		$custom_data = $this->get_custom_data();
		if ( $hide ) {
			$custom_data['disabled_districts'][ $code ] = true;
		} else {
			unset( $custom_data['disabled_districts'][ $code ] );
		}

		$this->save_custom_data( $custom_data );
		return true;
	}

	/**
	 * Delete a user-created custom district and its cities.
	 *
	 * @param string $code District code.
	 * @return true|WP_Error
	 */
	public function delete_custom_district( $code ) {
		$code        = $this->sanitize_district_code( $code );
		$custom_data = $this->get_custom_data();

		if ( ! isset( $custom_data['custom_districts'][ $code ] ) ) {
			return new WP_Error( 'not_found', __( 'Custom district not found.', 'bd-cities-for-woocommerce' ) );
		}

		unset(
			$custom_data['custom_districts'][ $code ],
			$custom_data['disabled_districts'][ $code ],
			$custom_data['added_cities'][ $code ],
			$custom_data['disabled_cities'][ $code ],
			$custom_data['renamed_cities'][ $code ]
		);

		$this->save_custom_data( $custom_data );
		return true;
	}

	/**
	 * Reset all user customizations while keeping settings (or full reset).
	 *
	 * @param bool $reset_settings Whether to also reset settings.
	 */
	public function reset_all( $reset_settings = false ) {
		update_option( self::OPTION_CUSTOM_DATA, $this->get_default_custom_data() );
		if ( $reset_settings ) {
			update_option( self::OPTION_SETTINGS, $this->get_default_settings() );
		}
		$this->flush_cache();
	}

	/**
	 * Export plugin settings and custom locations as an array.
	 *
	 * @return array
	 */
	public function export_payload() {
		return array(
			'plugin'      => 'bd-cities-for-woocommerce',
			'version'     => defined( 'BD_CITIES_VERSION' ) ? BD_CITIES_VERSION : '26.12.18.3',
			'exported_at' => gmdate( 'c' ),
			'settings'    => $this->get_settings(),
			'custom_data' => $this->get_custom_data(),
		);
	}

	/**
	 * Import settings and custom locations from JSON string.
	 *
	 * @param string $json_string Raw JSON payload.
	 * @return true|WP_Error
	 */
	public function import_payload( $json_string ) {
		$clean_json = preg_replace( '/^\xEF\xBB\xBF/', '', trim( (string) $json_string ) );
		$decoded    = json_decode( $clean_json, true );

		if ( ! is_array( $decoded ) || empty( $decoded['plugin'] ) || 'bd-cities-for-woocommerce' !== $decoded['plugin'] ) {
			return new WP_Error( 'invalid_file', __( 'Invalid BD Cities export file.', 'bd-cities-for-woocommerce' ) );
		}

		if ( ! empty( $decoded['settings'] ) && is_array( $decoded['settings'] ) ) {
			$this->save_settings( $decoded['settings'] );
		}

		if ( ! empty( $decoded['custom_data'] ) && is_array( $decoded['custom_data'] ) ) {
			$raw_custom = $decoded['custom_data'];
			$clean      = $this->get_default_custom_data();

			if ( ! empty( $raw_custom['custom_districts'] ) && is_array( $raw_custom['custom_districts'] ) ) {
				foreach ( $raw_custom['custom_districts'] as $k => $v ) {
					$ck = $this->sanitize_district_code( $k );
					$cv = $this->clean_text( $v );
					if ( '' !== $ck && '' !== $cv ) {
						$clean['custom_districts'][ $ck ] = $cv;
					}
				}
			}

			if ( ! empty( $raw_custom['district_overrides'] ) && is_array( $raw_custom['district_overrides'] ) ) {
				foreach ( $raw_custom['district_overrides'] as $k => $v ) {
					$ck = $this->sanitize_district_code( $k );
					$cv = $this->clean_text( $v );
					if ( '' !== $ck && '' !== $cv ) {
						$clean['district_overrides'][ $ck ] = $cv;
					}
				}
			}

			if ( ! empty( $raw_custom['disabled_districts'] ) && is_array( $raw_custom['disabled_districts'] ) ) {
				foreach ( $raw_custom['disabled_districts'] as $k => $v ) {
					$ck = $this->sanitize_district_code( $k );
					if ( '' !== $ck && $v ) {
						$clean['disabled_districts'][ $ck ] = true;
					}
				}
			}

			if ( ! empty( $raw_custom['added_cities'] ) && is_array( $raw_custom['added_cities'] ) ) {
				foreach ( $raw_custom['added_cities'] as $dist => $list ) {
					$cdist = $this->sanitize_district_code( $dist );
					if ( '' === $cdist || ! is_array( $list ) ) {
						continue;
					}
					foreach ( $list as $city ) {
						$ccity = $this->clean_text( $city );
						if ( '' !== $ccity ) {
							$clean['added_cities'][ $cdist ][] = $ccity;
						}
					}
					if ( ! empty( $clean['added_cities'][ $cdist ] ) ) {
						$clean['added_cities'][ $cdist ] = array_values( array_unique( $clean['added_cities'][ $cdist ] ) );
					}
				}
			}

			if ( ! empty( $raw_custom['disabled_cities'] ) && is_array( $raw_custom['disabled_cities'] ) ) {
				foreach ( $raw_custom['disabled_cities'] as $dist => $map ) {
					$cdist = $this->sanitize_district_code( $dist );
					if ( '' === $cdist || ! is_array( $map ) ) {
						continue;
					}
					foreach ( $map as $city => $flag ) {
						$ccity = $this->clean_text( $city );
						if ( '' !== $ccity && $flag ) {
							$clean['disabled_cities'][ $cdist ][ $ccity ] = true;
						}
					}
				}
			}

			if ( ! empty( $raw_custom['renamed_cities'] ) && is_array( $raw_custom['renamed_cities'] ) ) {
				foreach ( $raw_custom['renamed_cities'] as $dist => $map ) {
					$cdist = $this->sanitize_district_code( $dist );
					if ( '' === $cdist || ! is_array( $map ) ) {
						continue;
					}
					foreach ( $map as $orig => $new_name ) {
						$corig = $this->clean_text( $orig );
						$cnew  = $this->clean_text( $new_name );
						if ( '' !== $corig && '' !== $cnew ) {
							$clean['renamed_cities'][ $cdist ][ $corig ] = $cnew;
						}
					}
				}
			}

			$this->save_custom_data( $clean );
		}

		return true;
	}

	/**
	 * Summary statistics for dashboard display.
	 *
	 * @return array
	 */
	public function get_stats() {
		$districts   = $this->get_districts( false );
		$cities      = $this->get_all_active_cities();
		$custom_data = $this->get_custom_data();

		$total_cities = 0;
		foreach ( $cities as $list ) {
			$total_cities += count( $list );
		}

		$custom_city_count = 0;
		foreach ( $custom_data['added_cities'] as $list ) {
			$custom_city_count += count( $list );
		}

		$hidden_city_count = 0;
		foreach ( $custom_data['disabled_cities'] as $map ) {
			$hidden_city_count += count( $map );
		}

		return array(
			'districts'        => count( $districts ),
			'cities'           => $total_cities,
			'custom_cities'    => $custom_city_count,
			'hidden_cities'    => $hidden_city_count,
			'custom_districts' => count( $custom_data['custom_districts'] ),
		);
	}

	/**
	 * Sanitize district code (alphanumeric, dashes, underscores — no colons).
	 *
	 * @param mixed $code Raw code.
	 * @return string
	 */
	public function sanitize_district_code( $code ) {
		$code = sanitize_text_field( (string) $code );
		return preg_replace( '/[^A-Za-z0-9_-]/', '', $code );
	}

	/**
	 * Normalize single-line text input.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public function clean_text( $value ) {
		$clean = sanitize_text_field( (string) $value );
		return trim( preg_replace( '/\s+/', ' ', $clean ) );
	}
}
