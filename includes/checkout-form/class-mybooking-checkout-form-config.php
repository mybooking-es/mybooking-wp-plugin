<?php
if ( ! defined( 'ABSPATH' ) ) exit;

require_once __DIR__ . '/mybooking-checkout-form-fields.php';
require_once __DIR__ . '/mybooking-checkout-form-section-title-presets.php';
require_once __DIR__ . '/mybooking-checkout-form-section-templates.php';

/**
 * Reads, writes, and validates the checkout form configuration stored in wp_options.
 *
 * Storage key: mybooking_checkout_form_config
 * Format: serialized PHP array (WordPress default via update_option)
 *
 * Config structure:
 *   [
 *     'sections' => [
 *       [
 *         'id'       => string (UUID v4),
 *         'title'    => [
 *           'preset'   => string,  // known preset key or 'custom'
 *           'fallback' => string,  // used when preset='custom' and no by_lang override
 *           'by_lang'  => [],      // locale => override string
 *         ],
 *         'separator_before' => true, // optional, only between visible sections
 *         'subtitle' => [
 *           'fallback' => string,  // default subtitle; no preset, no gettext
 *           'by_lang'  => [],      // locale => override string
 *         ],
 *         'rows'     => [
 *           [
 *             'id'     => string (UUID v4),
 *             'layout' => '1col' | '2col' | '3col' | '4col',
 *             'fields' => string[]   // catalog keys or configured meta keys; null = empty slot
 *           ],
 *           ...
 *         ],
 *       ],
 *       ...
 *     ],
 *     'custom_fields' => [ // Optional, keyed by meta_<key>
 *       'meta_example' => [ 'type' => 'text' | 'select', 'label' => string, 'options' => [] ],
 *     ],
 *     'field_overrides' => [
 *       field_key => [
 *         'required' => bool,
 *         'by_lang'  => [
 *           locale => [ 'label' => string, 'placeholder' => string ],
 *           ...
 *         ],
 *       ],
 *       ...
 *     ],
 *   ]
 */
class MyBookingCheckoutFormConfig {

  const OPTION_KEY = 'mybooking_checkout_form_config';
  const ROW_COLUMNS = [ '1col' => 1, '2col' => 2, '3col' => 3, '4col' => 4 ];

  /**
   * Returns the stored config normalized, or the default if none is saved yet.
   * READ-ONLY: never writes to the database.
   *
   * - No stored option       → get_default()
   * - Valid stored option    → normalize()
   * - Corrupt/core-violating → get_default()
   */
  public static function get() {
    $stored = get_option( self::OPTION_KEY, null );
    if ( $stored === null ) {
      return self::get_default();
    }
    $normalized = self::normalize( $stored );
    if ( $normalized === null ) {
      return self::get_default();
    }
    return $normalized;
  }

  /**
   * Normalizes and persists $config.
   * Returns true on success, WP_Error on failure.
   */
  public static function save( $config ) {
    $normalized = self::normalize( $config );
    if ( $normalized === null ) {
      return new WP_Error( 'invalid_config', __( 'Invalid checkout form configuration.', 'mybooking-reservation-engine' ) );
    }

    // Apply the same atomic-mutation boundary used by the real WordPress
    // Settings sanitize callback. This method can also be used by internal
    // callers without weakening the production save path.
    $atomic_validation = self::validate_atomic_mutation(
      $normalized,
      get_option( self::OPTION_KEY, null )
    );
    if ( is_wp_error( $atomic_validation ) ) {
      return $atomic_validation;
    }

    update_option( self::OPTION_KEY, $normalized, false );
    return true;
  }

  /**
   * Resets the stored config to the default and persists it.
   */
  public static function reset() {
    update_option( self::OPTION_KEY, self::get_default(), false );
  }

  /**
   * Returns the four fixed fields in two rows for new and reset configurations.
   * A saved layout may also contain the optional email confirmation and mobile phone.
   */
  public static function get_default() {
    return [
      'sections' => [
        [
          'id'       => self::uuid(),
          'title'    => [
            'preset'   => 'customer_details',
            'fallback' => '',
            'by_lang'  => [],
          ],
          'subtitle' => [ 'fallback' => '', 'by_lang' => [] ],
          'rows'     => [
            [
              'id'     => self::uuid(),
              'layout' => '2col',
              'fields' => [ 'customer_name', 'customer_surname' ],
            ],
            [
              'id'     => self::uuid(),
              'layout' => '2col',
              'fields' => [ 'customer_email', 'customer_phone' ],
            ],
          ],
        ],
      ],
      'field_overrides' => [],
    ];
  }

  /**
   * Normalizes a config array into a clean, safe, contract-compliant structure.
   *
   * Guarantees:
   *  - Only known top-level keys: sections, field_overrides, optional custom_fields.
   *  - Four core fields always present (added if missing).
   *  - Core fields required=true enforced in overrides.
   *  - Unknown fields rejected (slot becomes null).
   *  - Duplicate field keys deduplicated (first occurrence wins).
   *  - Each row has exactly the number of slots specified by its layout.
   *  - null is the only valid empty-slot value.
   *  - Overrides: only known types (required, by_lang); strings sanitized.
   *  - Section and row IDs: alphanumeric+dashes, max 100 chars; regenerated if invalid.
   *  - No arbitrary extra data.
   *
   * Returns null for fundamentally broken input (not an array, missing sections key).
   *
   * @param  mixed $config  Raw config from DB or form submission.
   * @return array|null     Normalized config, or null on fatal error.
   */
  public static function normalize( $config ) {
    if ( ! is_array( $config ) ) {
      return null;
    }
    if ( ! array_key_exists( 'sections', $config ) || ! is_array( $config['sections'] ) ) {
      return null;
    }

    $custom_fields = self::normalize_custom_fields( $config );
    $known_keys  = array_merge( array_keys( mybooking_checkout_form_fields() ), array_keys( $custom_fields ) );
    $core_fields = self::get_locked_fields();

    $seen_keys    = [];
    $sections_out = [];

    foreach ( $config['sections'] as $section ) {
      if ( ! is_array( $section ) ) {
        continue;
      }

      $rows_out = [];
      $raw_rows = isset( $section['rows'] ) && is_array( $section['rows'] ) ? $section['rows'] : [];

      foreach ( $raw_rows as $row ) {
        if ( ! is_array( $row ) ) {
          continue;
        }

        $layout = isset( $row['layout'] ) && is_string( $row['layout'] ) && isset( self::ROW_COLUMNS[ $row['layout'] ] )
          ? $row['layout'] : null;
        if ( $layout === null ) {
          continue;
        }

        $slot_count = self::ROW_COLUMNS[ $layout ];
        $raw_fields = isset( $row['fields'] ) && is_array( $row['fields'] )
          ? array_values( $row['fields'] ) : [];

        $slots = [];
        for ( $i = 0; $i < $slot_count; $i++ ) {
          $key = isset( $raw_fields[ $i ] ) ? $raw_fields[ $i ] : null;

          if ( $key === null ) {
            $slots[] = null;
            continue;
          }

          if ( ! is_string( $key ) || ! in_array( $key, $known_keys, true ) ) {
            $slots[] = null;
            continue;
          }

          if ( in_array( $key, $seen_keys, true ) ) {
            $slots[] = null;
            continue;
          }

          $seen_keys[] = $key;
          $slots[]     = $key;
        }

        $row_id = isset( $row['id'] ) && is_string( $row['id'] )
          && preg_match( '/^[a-zA-Z0-9_\-]{1,100}$/', $row['id'] )
          ? $row['id'] : self::uuid();

        $rows_out[] = [
          'id'     => $row_id,
          'layout' => $layout,
          'fields' => $slots,
        ];
      }

      $sec_id   = isset( $section['id'] ) && is_string( $section['id'] )
        && preg_match( '/^[a-zA-Z0-9_\-]{1,100}$/', $section['id'] )
        ? $section['id'] : self::uuid();
      $title    = self::normalize_section_title( isset( $section['title'] ) ? $section['title'] : '' );
      $subtitle = self::normalize_section_subtitle( isset( $section['subtitle'] ) ? $section['subtitle'] : '' );

      $normalized_section = [
        'id'       => $sec_id,
        'title'    => $title,
        'subtitle' => $subtitle,
        'rows'     => $rows_out,
      ];
      if ( isset( $section['separator_before'] ) && $section['separator_before'] === true ) {
        $normalized_section['separator_before'] = true;
      }
      $sections_out[] = $normalized_section;
    }

    // Ensure all core fields are present in the form.
    $missing_core = [];
    foreach ( $core_fields as $cf ) {
      if ( ! in_array( $cf, $seen_keys, true ) ) {
        $missing_core[] = $cf;
      }
    }

    if ( ! empty( $missing_core ) ) {
      if ( empty( $sections_out ) ) {
        $sections_out[] = [
          'id'       => self::uuid(),
          'title'    => self::normalize_section_title( '' ),
          'subtitle' => self::normalize_section_subtitle( '' ),
          'rows'     => [],
        ];
      }

      foreach ( $missing_core as $cf ) {
        $placed = false;

        // First pass: fill an empty slot in an existing row.
        foreach ( $sections_out as &$sec ) {
          foreach ( $sec['rows'] as &$row ) {
            foreach ( $row['fields'] as &$slot ) {
              if ( $slot === null ) {
                $slot   = $cf;
                $placed = true;
                break 3;
              }
            }
          }
        }
        unset( $sec, $row, $slot );

        if ( ! $placed ) {
          $sections_out[0]['rows'][] = [
            'id'     => self::uuid(),
            'layout' => '1col',
            'fields' => [ $cf ],
          ];
        }
      }
    }

    // Definitions travel with their placed fields. Empty legacy sections keep their structure.
    $custom_fields = array_intersect_key( $custom_fields, array_fill_keys( $seen_keys, true ) );
    $known_keys = array_merge( array_keys( mybooking_checkout_form_fields() ), array_keys( $custom_fields ) );

    // Normalize field_overrides.
    $raw_overrides = isset( $config['field_overrides'] ) && is_array( $config['field_overrides'] )
      ? $config['field_overrides'] : [];
    $overrides_out = [];

    foreach ( $raw_overrides as $key => $override ) {
      if ( ! is_string( $key ) || ! in_array( $key, $known_keys, true ) ) {
        continue;
      }
      if ( ! is_array( $override ) ) {
        continue;
      }

      $ov_out = [];

      if ( array_key_exists( 'required', $override ) ) {
        $req_val = (bool) $override['required'];
        if ( in_array( $key, $core_fields, true ) ) {
          $req_val = true;
        }
        $ov_out['required'] = $req_val;
      }

      if ( isset( $override['by_lang'] ) && is_array( $override['by_lang'] ) ) {
        $by_lang_out = [];
        foreach ( $override['by_lang'] as $lang => $lang_data ) {
          if ( ! is_string( $lang ) || $lang === '' ) {
            continue;
          }
          if ( ! is_array( $lang_data ) ) {
            continue;
          }
          $entry = [];
          if ( isset( $lang_data['label'] ) && is_string( $lang_data['label'] ) ) {
            $entry['label'] = sanitize_text_field( $lang_data['label'] );
          }
          if ( isset( $lang_data['placeholder'] ) && is_string( $lang_data['placeholder'] ) ) {
            $entry['placeholder'] = sanitize_text_field( $lang_data['placeholder'] );
          }
          if ( ! empty( $entry ) ) {
            $by_lang_out[ $lang ] = $entry;
          }
        }
        $ov_out['by_lang'] = $by_lang_out;
      }

      if ( ! empty( $ov_out ) ) {
        $overrides_out[ $key ] = $ov_out;
      }
    }

    $normalized = [
      'sections'        => $sections_out,
      'field_overrides' => $overrides_out,
    ];
    if ( $custom_fields ) {
      $normalized['custom_fields'] = $custom_fields;
    }
    return $normalized;
  }

  private static function normalize_custom_fields( $config ) {
    $raw_fields = $config['custom_fields'] ?? [];
    if ( ! is_array( $raw_fields ) ) {
      return [];
    }

    $fields = [];
    foreach ( $raw_fields as $key => $raw ) {
      if ( ! is_string( $key ) || ! preg_match( '/\Ameta_[a-z][a-z0-9_]{0,47}\z/', $key )
        || in_array( substr( $key, 5 ), [ 'constructor', 'prototype' ], true ) || ! is_array( $raw ) ) {
        continue;
      }

      $type  = $raw['type'] ?? '';
      $label = isset( $raw['label'] ) && is_string( $raw['label'] ) ? sanitize_text_field( $raw['label'] ) : '';
      if ( $label === '' || ! in_array( $type, [ 'text', 'select' ], true ) ) {
        continue;
      }

      $field = [ 'type' => $type, 'label' => $label ];
      if ( $type === 'select' ) {
        $options = [];
        $seen = [];
        $raw_options = $raw['options'] ?? [];
        foreach ( is_array( $raw_options ) ? array_slice( $raw_options, 0, 100 ) : [] as $option ) {
          if ( ! is_array( $option ) || ! isset( $option['value'], $option['label'] )
            || ! is_string( $option['value'] ) || ! is_string( $option['label'] ) ) {
            continue;
          }
          $value = sanitize_text_field( $option['value'] );
          $option_label = sanitize_text_field( $option['label'] );
          if ( $value !== '' && strpos( $value, '|' ) === false && $option_label !== '' && ! isset( $seen[ $value ] ) ) {
            $options[] = [ 'value' => $value, 'label' => $option_label ];
            $seen[ $value ] = true;
          }
        }
        if ( ! $options ) {
          continue;
        }
        $field['options'] = $options;
      }
      $fields[ $key ] = $field;
    }
    return $fields;
  }

  /** Add stored meta definitions to the Renting renderer catalog. */
  public static function get_custom_field_catalog( $config ) {
    $fields = self::normalize_custom_fields( $config );
    foreach ( $fields as $key => &$field ) {
      $field['runtime_name'] = 'meta[' . substr( $key, 5 ) . ']';
      $field['engine_targets'] = [ 'renting' ];
    }
    unset( $field );
    return $fields;
  }

  /**
   * Validates a config array.
   * Returns null on success, WP_Error on failure.
   *
   * @deprecated Use normalize() which both validates and sanitizes.
   */
  public static function validate( $config ) {
    if ( ! is_array( $config ) ) {
      return new WP_Error( 'invalid_config', __( 'Config must be an array.', 'mybooking-reservation-engine' ) );
    }

    if ( ! isset( $config['sections'] ) || ! is_array( $config['sections'] ) ) {
      return new WP_Error( 'missing_sections', __( 'Config must contain a sections array.', 'mybooking-reservation-engine' ) );
    }

    $known_fields   = array_merge( array_keys( mybooking_checkout_form_fields() ), array_keys( self::normalize_custom_fields( $config ) ) );
    $locked_fields  = self::get_locked_fields();
    $fields_in_form = [];

    foreach ( $config['sections'] as $si => $section ) {
      if ( ! is_array( $section ) ) {
        return new WP_Error( 'invalid_section', sprintf( __( 'Section %d is not an array.', 'mybooking-reservation-engine' ), $si ) );
      }
      if ( empty( $section['rows'] ) || ! is_array( $section['rows'] ) ) {
        continue;
      }
      foreach ( $section['rows'] as $ri => $row ) {
        if ( ! is_array( $row ) ) {
          return new WP_Error( 'invalid_row', sprintf( __( 'Row %d in section %d is not an array.', 'mybooking-reservation-engine' ), $ri, $si ) );
        }
        if ( ! isset( $row['layout'] ) || ! is_string( $row['layout'] ) || ! isset( self::ROW_COLUMNS[ $row['layout'] ] ) ) {
          return new WP_Error( 'invalid_layout', sprintf( __( 'Row %d in section %d has an invalid layout.', 'mybooking-reservation-engine' ), $ri, $si ) );
        }
        if ( ! isset( $row['fields'] ) || ! is_array( $row['fields'] ) ) {
          return new WP_Error( 'missing_fields', sprintf( __( 'Row %d in section %d has no fields array.', 'mybooking-reservation-engine' ), $ri, $si ) );
        }
        foreach ( $row['fields'] as $field_key ) {
          if ( $field_key === null ) {
            continue;
          }
          if ( ! in_array( $field_key, $known_fields, true ) ) {
            return new WP_Error( 'unknown_field', sprintf( __( 'Unknown field: %s', 'mybooking-reservation-engine' ), $field_key ) );
          }
          $fields_in_form[] = $field_key;
        }
      }
    }

    foreach ( $locked_fields as $locked ) {
      if ( ! in_array( $locked, $fields_in_form, true ) ) {
        return new WP_Error(
          'missing_required_field',
          sprintf( __( 'Required field "%s" must be present in the form.', 'mybooking-reservation-engine' ), $locked )
        );
      }
    }

    if ( isset( $config['field_overrides'] ) ) {
      if ( ! is_array( $config['field_overrides'] ) ) {
        return new WP_Error( 'invalid_overrides', __( 'field_overrides must be an array.', 'mybooking-reservation-engine' ) );
      }
      foreach ( $config['field_overrides'] as $key => $override ) {
        if ( ! in_array( $key, $known_fields, true ) ) {
          return new WP_Error( 'unknown_override_field', sprintf( __( 'Unknown field in overrides: %s', 'mybooking-reservation-engine' ), $key ) );
        }
        if ( ! is_array( $override ) ) {
          return new WP_Error( 'invalid_override', sprintf( __( 'Override for field "%s" must be an array.', 'mybooking-reservation-engine' ), $key ) );
        }
        if ( isset( $override['by_lang'] ) && ! is_array( $override['by_lang'] ) ) {
          return new WP_Error( 'invalid_override_by_lang', sprintf( __( 'Override by_lang for field "%s" must be an array.', 'mybooking-reservation-engine' ), $key ) );
        }
      }
    }

    return null;
  }

  /**
   * Returns field keys that are not removable (must stay in the form).
   */
  public static function get_locked_fields() {
    $locked = [];
    foreach ( mybooking_checkout_form_fields() as $key => $field ) {
      if ( isset( $field['removable'] ) && $field['removable'] === false ) {
        $locked[] = $key;
      }
    }
    return $locked;
  }

  /**
   * Returns atomic Builder field groups declared by catalog metadata.
   *
   * Atomic groups are an admin/save invariant for new mutations, not a read-time
   * migration. Legacy partial configs therefore remain readable and are handled
   * safely by the frontend/Engine compatibility gates.
   *
   * @return array<string,array<int,string>>
   */
  public static function get_atomic_field_groups() {
    $groups = [];
    foreach ( mybooking_checkout_form_fields() as $key => $field ) {
      $group = isset( $field['atomic_group'] ) ? (string) $field['atomic_group'] : '';
      if ( $group === '' ) {
        continue;
      }
      if ( ! isset( $groups[ $group ] ) ) {
        $groups[ $group ] = [];
      }
      $groups[ $group ][] = $key;
    }
    return $groups;
  }

  /**
   * Validate an already-normalized config against the atomic-group mutation
   * policy, using the raw currently-stored option as the compatibility baseline.
   *
   * New configs must contain every member of each touched atomic group or none.
   * Existing legacy partial groups may remain only while their presence set is
   * unchanged; they may also be removed completely.
   *
   * @param array $normalized New normalized configuration.
   * @param mixed $stored     Raw currently-stored option, or null when absent.
   * @return true|WP_Error
   */
  public static function validate_atomic_mutation( $normalized, $stored = null ) {
    if ( ! is_array( $normalized ) ) {
      return new WP_Error( 'invalid_config', __( 'Invalid checkout form configuration.', 'mybooking-reservation-engine' ) );
    }

    $stored_normalized = is_array( $stored ) ? self::normalize( $stored ) : null;

    foreach ( self::get_atomic_field_groups() as $group_fields ) {
      $new_present = self::present_fields_from_group( $normalized, $group_fields );
      if ( empty( $new_present ) || count( $new_present ) === count( $group_fields ) ) {
        continue;
      }

      $old_present = is_array( $stored_normalized )
        ? self::present_fields_from_group( $stored_normalized, $group_fields )
        : [];

      if ( $new_present !== $old_present ) {
        return new WP_Error( 'invalid_atomic_group', __( 'Invalid checkout form configuration.', 'mybooking-reservation-engine' ) );
      }
    }

    return true;
  }

  /**
   * Return group members currently present in config, in canonical group order.
   */
  private static function present_fields_from_group( $config, $group_fields ) {
    $present = [];
    $seen = [];
    $sections = isset( $config['sections'] ) && is_array( $config['sections'] ) ? $config['sections'] : [];
    foreach ( $sections as $section ) {
      $rows = isset( $section['rows'] ) && is_array( $section['rows'] ) ? $section['rows'] : [];
      foreach ( $rows as $row ) {
        $fields = isset( $row['fields'] ) && is_array( $row['fields'] ) ? $row['fields'] : [];
        foreach ( $fields as $key ) {
          if ( is_string( $key ) && in_array( $key, $group_fields, true ) ) {
            $seen[ $key ] = true;
          }
        }
      }
    }
    foreach ( $group_fields as $key ) {
      if ( isset( $seen[ $key ] ) ) {
        $present[] = $key;
      }
    }
    return $present;
  }

  /**
   * Returns all field keys that should be shown in the admin constructor.
   * Optionally filters out special fields if account features are not enabled.
   *
   * @param array $account_features  Output from MyBookingAccountSettings::get_features()
   */
  public static function get_available_fields( $account_features = [] ) {
    $available = [];
    foreach ( mybooking_checkout_form_fields() as $key => $field ) {
      if ( $field['special'] === 'delivery_slot' && empty( $account_features['delivery_slots'] ) ) {
        continue;
      }
      if ( $field['special'] === 'external_driver' && empty( $account_features['optional_external_driver'] ) ) {
        continue;
      }
      $available[ $key ] = $field;
    }
    return $available;
  }

  /**
   * Normalizes a section subtitle to the canonical localized text schema.
   *
   * No preset, no gettext fallback. Resolution order: by_lang → fallback → empty.
   * Legacy plain string → { fallback: sanitized_string, by_lang: [] }.
   *
   * @param  mixed $raw  Raw subtitle value (string or array).
   * @return array       Normalized subtitle: { fallback, by_lang }
   */
  private static function normalize_section_subtitle( $raw ) {
    if ( is_string( $raw ) ) {
      return [ 'fallback' => sanitize_text_field( $raw ), 'by_lang' => [] ];
    }
    if ( ! is_array( $raw ) ) {
      return [ 'fallback' => '', 'by_lang' => [] ];
    }
    $fallback = ( isset( $raw['fallback'] ) && is_string( $raw['fallback'] ) )
      ? sanitize_text_field( $raw['fallback'] ) : '';
    $by_lang = [];
    if ( isset( $raw['by_lang'] ) && is_array( $raw['by_lang'] ) ) {
      foreach ( $raw['by_lang'] as $lang => $val ) {
        if ( ! is_string( $lang ) || $lang === '' ) {
          continue;
        }
        $by_lang[ $lang ] = is_string( $val ) ? sanitize_text_field( $val ) : '';
      }
    }
    return [ 'fallback' => $fallback, 'by_lang' => $by_lang ];
  }

  /**
   * Resolves a localized text object to a string for a given locale.
   *
   * Resolution: by_lang[locale] (non-empty) → fallback → empty string.
   * Shared by title custom-fallback resolution and subtitle resolution.
   * P4 frontend can call this to render the subtitle in the current locale.
   *
   * @param  mixed  $text    Localized text: { fallback, by_lang } or legacy string.
   * @param  string $locale  WordPress locale code, e.g. 'es_ES'.
   * @return string
   */
  public static function resolve_localized_text( $text, $locale ) {
    if ( ! is_array( $text ) ) {
      return is_string( $text ) ? $text : '';
    }
    $by_lang = isset( $text['by_lang'] ) && is_array( $text['by_lang'] ) ? $text['by_lang'] : [];
    if ( $locale && isset( $by_lang[ $locale ] ) && $by_lang[ $locale ] !== '' ) {
      return $by_lang[ $locale ];
    }
    return isset( $text['fallback'] ) ? (string) $text['fallback'] : '';
  }

  /**
   * Normalizes a section title to the canonical array schema.
   *
   * Legacy string → migrated: known customer_details strings → preset key;
   *                            any other string → preset 'custom', fallback = sanitized string.
   * Array → validated: preset checked against whitelist, fallback sanitized, by_lang sanitized.
   *
   * @param  mixed $raw  Raw title value.
   * @return array       Normalized title: { preset, fallback, by_lang }
   */
  private static function normalize_section_title( $raw ) {
    $valid_presets = mybooking_checkout_form_section_title_preset_keys();

    if ( is_string( $raw ) ) {
      if ( in_array( $raw, mybooking_checkout_form_customer_details_strings(), true ) ) {
        return [ 'preset' => 'customer_details', 'fallback' => '', 'by_lang' => [] ];
      }
      $sanitized = sanitize_text_field( $raw );
      return [ 'preset' => 'custom', 'fallback' => $sanitized, 'by_lang' => [] ];
    }

    if ( ! is_array( $raw ) ) {
      return [ 'preset' => 'custom', 'fallback' => '', 'by_lang' => [] ];
    }

    $preset = ( isset( $raw['preset'] ) && is_string( $raw['preset'] )
      && ( in_array( $raw['preset'], $valid_presets, true ) || $raw['preset'] === 'custom' ) )
      ? $raw['preset'] : 'custom';

    $fallback = ( isset( $raw['fallback'] ) && is_string( $raw['fallback'] ) )
      ? sanitize_text_field( $raw['fallback'] ) : '';

    $by_lang = [];
    if ( isset( $raw['by_lang'] ) && is_array( $raw['by_lang'] ) ) {
      foreach ( $raw['by_lang'] as $lang => $val ) {
        if ( ! is_string( $lang ) || $lang === '' ) {
          continue;
        }
        $by_lang[ $lang ] = is_string( $val ) ? sanitize_text_field( $val ) : '';
      }
    }

    return [ 'preset' => $preset, 'fallback' => $fallback, 'by_lang' => $by_lang ];
  }

  /**
   * Generates a UUID v4.
   * Uses openssl_random_pseudo_bytes when available, otherwise mt_rand fallback.
   */
  public static function uuid() {
    if ( function_exists( 'com_create_guid' ) ) {
      return strtolower( trim( com_create_guid(), '{}' ) );
    }
    if ( function_exists( 'openssl_random_pseudo_bytes' ) ) {
      $data    = openssl_random_pseudo_bytes( 16 );
      $data[6] = chr( ord( $data[6] ) & 0x0f | 0x40 );
      $data[8] = chr( ord( $data[8] ) & 0x3f | 0x80 );
      return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $data ), 4 ) );
    }
    // Fallback (not cryptographically secure, fine for non-sensitive identifiers)
    return sprintf(
      '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
      mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff ),
      mt_rand( 0, 0xffff ),
      mt_rand( 0, 0x0fff ) | 0x4000,
      mt_rand( 0, 0x3fff ) | 0x8000,
      mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff ), mt_rand( 0, 0xffff )
    );
  }

}
