<?php
if ( ! defined( 'ABSPATH' ) ) exit;
  /**
   * Enqueue css and js resources
   */
  class MybookingEngineEnqueue {

    private $version = null;

    public function __construct($version) {
      $this->version = $version;
      $this->wp_init();
    }

    /**
     * Initialize hooks
     */
    private function wp_init() {

      // Enqueue CSS
      add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_css' ) ); 
      add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_css' ) );   

      // Enqueue JS
      add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_js') );
      add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_public_js' ) );

    }
    
    /**
     * Enqueue admin CSS
     */
    public function enqueue_admin_css() {
      
      $screen = get_current_screen();
    
      // Make sure they are only loaded on onboard process
      if ( in_array( $screen->id, array( "mybooking_page_mybooking-onboarding",
                                         "admin_page_mybooking-onboarding-login",
                                         "admin_page_mybooking-onboarding-generate",
                                         "admin_page_mybooking-onboarding-resume",
                                         "admin_page_mybooking-onboarding-error",
                                         "mybooking_page_mybooking-onboarding-pages",
                                         "mybooking_page_mybooking-onboarding-components"  ) ) ) {      
        // Admin CSS Styles
        wp_enqueue_style( 'mybooking_wp_admin_css',
                          plugins_url('/admin-assets/styles/mybooking-plugin-onboarding.css', dirname( __DIR__ ) ) );
      }

      if ( $screen->id == "toplevel_page_mybooking-plugin-configuration") {
        $settings_style_dependencies = array();
        if ( MyBookingPluginSettings::get_active_tab() === 'generated_content' ) {
          wp_enqueue_style( 'mybooking_wp_admin_onboarding_css',
                            plugins_url( '/admin-assets/styles/mybooking-plugin-onboarding.css', dirname( __DIR__ ) ) );
          $settings_style_dependencies[] = 'mybooking_wp_admin_onboarding_css';
        }

        $style_path = '/admin-assets/styles/mybooking-plugin-setting.css';
        $style_file = dirname( __DIR__, 2 ) . $style_path;
        $style_modified_at = is_file( $style_file ) ? filemtime( $style_file ) : false;
        $style_version = $style_modified_at ? (string) $style_modified_at : $this->version;

        wp_enqueue_style( 'mybooking_wp_admin_css',
                          plugins_url( $style_path, dirname( __DIR__ ) ),
                          $settings_style_dependencies,
                          $style_version );

        $checkout_style = '/admin-assets/styles/mybooking-checkout-builder.css';
        $checkout_file = dirname( __DIR__, 2 ) . $checkout_style;
        $checkout_modified_at = is_file( $checkout_file ) ? filemtime( $checkout_file ) : false;

        wp_enqueue_style( 'mybooking_wp_checkout_builder_css',
                          plugins_url( $checkout_style, dirname( __DIR__ ) ),
                          array( 'mybooking_wp_admin_css' ),
                          $checkout_modified_at ? (string) $checkout_modified_at : $this->version );
      }

    }

    /**
     * Enqueue admin JS
     */
    public function enqueue_admin_js() {

      $screen = get_current_screen();

      // Settings
      if ( $screen->id == "toplevel_page_mybooking-plugin-configuration") {
        $settings_script = '/admin-assets/js/mybooking-plugin-settings.js';
        $settings_script_file = dirname( __DIR__, 2 ) . $settings_script;
        $settings_script_mtime = is_file( $settings_script_file ) ? filemtime( $settings_script_file ) : false;
        wp_register_script('mybooking_wp_admin_settings',
                          plugins_url( $settings_script, dirname(__DIR__) ),
                          array( 'jquery', 'wp-i18n' ),
                          $settings_script_mtime ? (string) $settings_script_mtime : $this->version,
                          true);
        wp_enqueue_script('mybooking_wp_admin_settings');
        wp_set_script_translations('mybooking_wp_admin_settings',
                                   'mybooking-reservation-engine',
                                   MYBOOKING_RESERVATION_ENGINE_SCRIPTS_LANGUAGES_FOLDER);

        // Admin modal (reusable confirm dialog)
        wp_register_script('mybooking_wp_admin_modal',
                           plugins_url( 'admin-assets/js/mybooking-admin-modal.js', dirname(__DIR__) ),
                           array( 'jquery' ),
                           $this->version,
                           true);
        wp_enqueue_script('mybooking_wp_admin_modal');
        wp_localize_script('mybooking_wp_admin_modal', 'mybookingAdminModalStrings', array(
          'cancel' => __( 'Cancel' ),
          'close'  => __( 'Close' ),
        ) );

        // Checkout form builder
        $checkout_script = '/admin-assets/js/checkout-form-builder.js';
        $checkout_script_file = dirname( __DIR__, 2 ) . $checkout_script;
        $checkout_script_mtime = is_file( $checkout_script_file ) ? filemtime( $checkout_script_file ) : false;
        wp_register_script('mybooking_wp_admin_checkout_form_builder',
                           plugins_url( $checkout_script, dirname( __DIR__ ) ),
                           array( 'jquery', 'jquery-ui-sortable', 'wp-i18n', 'wp-a11y', 'mybooking_wp_admin_modal' ),
                           $checkout_script_mtime ? (string) $checkout_script_mtime : $this->version,
                           true);
        wp_enqueue_script('mybooking_wp_admin_checkout_form_builder');
        $checkout_form_strings = array_merge(
          array(
            'add_section'           => _x( '+ Add section',                                           'checkout_form_builder', 'mybooking-reservation-engine' ),
            'section_subtitle_ph'   => _x( 'Subtitle (optional)',                                     'checkout_form_builder', 'mybooking-reservation-engine' ),
            'remove_section'        => _x( 'Remove section',                                          'checkout_form_builder', 'mybooking-reservation-engine' ),
            'remove_row'            => _x( 'Remove row',                                              'checkout_form_builder', 'mybooking-reservation-engine' ),
            'remove_field'          => _x( 'Remove field',                                                  'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_required'        => _x( 'Required',                                                'checkout_form_builder', 'mybooking-reservation-engine' ),
            'drag_reorder'          => _x( 'Drag to reorder',                                         'checkout_form_builder', 'mybooking-reservation-engine' ),
            'drop_here'             => _x( 'Drop field here',                                         'checkout_form_builder', 'mybooking-reservation-engine' ),
            'no_data'               => _x( 'Error: builder data not found.',                          'checkout_form_builder', 'mybooking-reservation-engine' ),
            'cannot_remove_row'     => _x( 'This row contains required fields and cannot be removed.',     'checkout_form_builder', 'mybooking-reservation-engine' ),
            'cannot_remove_field'   => _x( 'This field is required and cannot be removed.',                'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_label'           => _x( 'Label',                                                       'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_number_of_people'=> _x( 'Number of people',                                            'renting_complete',      'mybooking-reservation-engine' ),
            'field_placeholder'     => _x( 'Placeholder',                                                 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_required_label'  => _x( 'Required field',                                              'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_settings'        => _x( 'Field settings',                                              'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_settings_done'   => _x( '&#10003; Done',                                               'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tag_label'             => _x( 'Label',                                                       'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tag_placeholder'       => _x( 'PH',                                                          'checkout_form_builder', 'mybooking-reservation-engine' ),
            'badge_date'                => _x( 'date',                'checkout_form_builder', 'mybooking-reservation-engine' ),
            'badge_tel'                 => _x( 'tel',                 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'builder_error'             => _x( 'Builder error:',      'checkout_form_builder', 'mybooking-reservation-engine' ),
            // section title UI
            'edit_section_title'        => _x( 'Edit section title',  'checkout_form_builder', 'mybooking-reservation-engine' ),
            'section_title_label'       => _x( 'Title',               'checkout_form_builder', 'mybooking-reservation-engine' ),
            // reset strings
            'reset_default'  => _x( 'Reset to default',                                                                              'checkout_form_builder', 'mybooking-reservation-engine' ),
            'reset_confirm'  => _x( 'Restore the default checkout form? Unsaved builder changes will be replaced.',                  'checkout_form_builder', 'mybooking-reservation-engine' ),
            'reset_notice'   => _x( 'Default form restored in the editor. Save changes to apply.',                                   'checkout_form_builder', 'mybooking-reservation-engine' ),
            // strings
            'edit_section_subtitle' => _x( 'Edit section subtitle',                                                                                                                                         'checkout_form_builder', 'mybooking-reservation-engine' ),
            'remove_section_confirm' => _x( 'Remove this section? Its fields will become available again in Section templates. Changes will not be saved until you click Save Changes.', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'section_removed'        => _x( 'Section removed.',                                                                                                         'checkout_form_builder', 'mybooking-reservation-engine' ),
            'add_separator'         => _x( 'Add separator', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'remove_separator'      => _x( 'Remove separator', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'translated'             => _x( 'Translated',                                                                                                               'checkout_form_builder', 'mybooking-reservation-engine' ),
            'not_translated'         => _x( 'Not translated',                                                                                                           'checkout_form_builder', 'mybooking-reservation-engine' ),
            'section_templates'      => _x( 'Section templates',                                                                                                        'checkout_form_builder', 'mybooking-reservation-engine' ),
            'unsaved_changes' => _x( 'Unsaved changes', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'template_fields_help' => _x( 'Lock: fixed field. Select a field in use to move it.', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'configure'              => _x( 'Configure',                                                                                                                'checkout_form_builder', 'mybooking-reservation-engine' ),
            'already_in_form'        => _x( 'Already in form',                                                                                                          'checkout_form_builder', 'mybooking-reservation-engine' ),
            'move_selected_fields'   => _x( 'Move selected fields',                                                                                                     'checkout_form_builder', 'mybooking-reservation-engine' ),
            'move_selected_confirm'  => _x( 'Some selected fields are already in the form. They will be moved to the new section. Continue?',                            'checkout_form_builder', 'mybooking-reservation-engine' ),
            'section_added'          => _x( 'Section added.',                                                                                                           'checkout_form_builder', 'mybooking-reservation-engine' ),
            'add_row' => _x( 'Add row', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'row_one_column' => _x( '%d column', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'row_multiple_columns' => _x( '%d columns', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'new_section' => _x( 'New', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'add_template' => _x( 'Add', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'development_only' => _x( 'Development only', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'profile_engines' => _x( 'Engines', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_add' => _x( 'Add field', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'native_field' => _x( 'MyBooking field', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_field' => _x( 'Custom field', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_edit' => _x( 'Edit custom field', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_source' => _x( 'Field source', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_choose' => _x( 'Choose a field', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_renting' => _x( 'Custom fields are sent with Renting reservations.', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_key' => _x( 'Field key', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_key_help' => _x( 'Start with a letter. Use lowercase letters, numbers and underscores.', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_type' => _x( 'Field type', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_text' => _x( 'Text', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_select' => _x( 'Dropdown', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_options' => _x( 'Options, one per line (value | label)', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_cancel' => _x( 'Cancel', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_apply' => _x( 'Apply', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_key_invalid' => _x( 'Enter a valid field key.', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_key_duplicate' => _x( 'This field key is already in use.', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_label_required' => _x( 'Enter a label.', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'meta_invalid_options' => _x( 'Enter 1 to 100 options with unique, nonempty values and labels.', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'badge_fixed' => _x( 'Fixed field', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'badge_required_when_shown' => _x( 'Required if shown', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'field_unavailable' => _x( 'Unavailable', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            // P3.1 — profile toolbar
            'profile_auto'              => _x( 'Automatic (MyBooking API)',     'checkout_form_builder', 'mybooking-reservation-engine' ),
            'profile_manual'            => _x( 'Manual override',               'checkout_form_builder', 'mybooking-reservation-engine' ),
            'profile_show_all'          => _x( 'Show all MyBooking fields',     'checkout_form_builder', 'mybooking-reservation-engine' ),
            'profile_unavailable'       => _x( 'Profile detection unavailable', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'profile_refresh'           => _x( 'Refresh profile',               'checkout_form_builder', 'mybooking-reservation-engine' ),
            'profile_renting_family'    => _x( 'Renting family',                'checkout_form_builder', 'mybooking-reservation-engine' ),
            'profile_business_profile'  => _x( 'Business profile',              'checkout_form_builder', 'mybooking-reservation-engine' ),
            // P3.1 — required badges
            'badge_required_by_account' => _x( 'Required by account', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            // P3.1 — parent group labels
            'group_general'       => _x( 'General',        'checkout_form_builder', 'mybooking-reservation-engine' ),
            'group_accommodation' => _x( 'Accommodation',  'checkout_form_builder', 'mybooking-reservation-engine' ),
            'group_driver'        => _x( 'Driver / renter', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'group_vehicles'      => _x( 'Vehicles',        'checkout_form_builder', 'mybooking-reservation-engine' ),
            'group_boats'         => _x( 'Boats / skipper', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'group_activities'    => _x( 'Activities',      'checkout_form_builder', 'mybooking-reservation-engine' ),

            // P3.1 — engine and renting family labels
            'engine_renting'  => _x( 'Renting',        'checkout_form_builder', 'mybooking-reservation-engine' ),
            'family_generic'  => _x( 'Generic renting', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            // P3.1 — template name labels (section template panel)
            'tmpl_accommodation_details'     => _x( 'Accommodation details',     'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_activity_customer_vehicle' => _x( 'Customer vehicle', 'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_company_details'           => _x( 'Company details',           'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_customer_classification'   => _x( 'Customer classification',   'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_customer_identity'         => _x( 'Customer identity',         'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_driver_address'            => _x( 'Driver address',            'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_driver_identity'           => _x( 'Driver identity',           'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_driver_license'            => _x( 'Driver license',            'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_license_permit_number'     => _x( 'License / permit number',   'checkout_form_builder', 'mybooking-reservation-engine' ),
            'tmpl_skipper_navigation'        => _x( 'Skipper / navigation',      'checkout_form_builder', 'mybooking-reservation-engine' ),


          ),
          mybooking_checkout_form_section_title_preset_strings()
        );
        $checkout_form_strings['_ajax_url'] = admin_url( 'admin-ajax.php' );
        $checkout_form_strings['_nonce_profile_prefs'] = wp_create_nonce( 'mbcf_profile_prefs' );
        wp_localize_script( 'mybooking_wp_admin_checkout_form_builder', 'mybookingCheckoutFormStrings', $checkout_form_strings );
      }
      
      $is_generated_content = $screen->id === 'toplevel_page_mybooking-plugin-configuration'
        && MyBookingPluginSettings::get_active_tab() === 'generated_content';

      // Make sure they are only loaded on onboard process
      if ( $is_generated_content || in_array( $screen->id, array( "mybooking_page_mybooking-onboarding",
                                         "admin_page_mybooking-onboarding-login",
                                         "admin_page_mybooking-onboarding-generate",
                                         "admin_page_mybooking-onboarding-resume",
                                         "admin_page_mybooking-onboarding-error",
                                         "mybooking_page_mybooking-onboarding-pages",
                                         "mybooking_page_mybooking-onboarding-components"  ) ) ) {

        // == External resources                                  

        // JQuery validate
        wp_register_script('mybooking_wp_admin_jquery_validate',
                    plugins_url( '/admin-assets/js/jquery.validate.min.js', dirname(__DIR__) ),
                                  array( 'jquery' ), $this->version, true);
        wp_enqueue_script('mybooking_wp_admin_jquery_validate');

        // Internal resources                                  

        // Onboarding login
        if ( $screen->id == "admin_page_mybooking-onboarding-login") {
          wp_enqueue_script('mybooking_wp_admin_onboarding_login',
                            plugins_url( 'admin-assets/js/mybooking-plugin-onboarding-login.js', dirname(__DIR__) ),
                            array( 'jquery', 'wp-i18n' ), 
                            $this->version, 
                            true);
          wp_set_script_translations('mybooking_wp_admin_onboarding_login', 
                                     'mybooking-reservation-engine',
                                     MYBOOKING_RESERVATION_ENGINE_SCRIPTS_LANGUAGES_FOLDER);
        }

        // Onboarding utils for page permalinks and shortcodes.
        if ( $is_generated_content || in_array( $screen->id, array( 'admin_page_mybooking-onboarding-resume',
                                                                   'mybooking_page_mybooking-onboarding-pages',
                                                                   'mybooking_page_mybooking-onboarding-components' ), true ) ) {
          wp_register_script('mybooking_wp_admin_onboarding_utils',
                            plugins_url( 'admin-assets/js/mybooking-plugin-onboarding-utils.js', dirname(__DIR__) ),
                            array( 'jquery', 'wp-i18n' ), 
                            $this->version, 
                            true);
          wp_enqueue_script('mybooking_wp_admin_onboarding_utils');
          wp_set_script_translations('mybooking_wp_admin_onboarding_utils', 
                                     'mybooking-reservation-engine',
                                     MYBOOKING_RESERVATION_ENGINE_SCRIPTS_LANGUAGES_FOLDER);
        }

        // Onboarding gallery
        wp_register_script('mybooking_wp_admin_onboarding_gallery',
                           plugins_url( 'admin-assets/js/mybooking-plugin-onboarding-gallery.js', dirname(__DIR__) ),
                           array( 'jquery', 'wp-i18n' ), 
                           $this->version, 
                           true);
        wp_enqueue_script('mybooking_wp_admin_onboarding_gallery');
        wp_set_script_translations('mybooking_wp_admin_onboarding_gallery', 
                                   'mybooking-reservation-engine',
                                   MYBOOKING_RESERVATION_ENGINE_SCRIPTS_LANGUAGES_FOLDER);

        // Onboarding video
        wp_register_script('mybooking_wp_admin_onboarding_video',
                           plugins_url( 'admin-assets/js/mybooking-plugin-onboarding-video.js', dirname(__DIR__) ),
                           array( 'wp-i18n' ), $this->version, true);
        wp_enqueue_script('mybooking_wp_admin_onboarding_video');
      }

    }

    /**
     * Enqueue public css
     */
    public function enqueue_public_css() {

      // Get the registry information
      $registry = Mybooking_Registry::getInstance();

      // Add Dashicons in WordPress frontend
      wp_enqueue_style( 'dashicons' );

      // Keep phone sprites embedded in the stylesheet so image optimizers cannot resize them.
      $phone_style = '/assets/styles/intlTelInput.min.css';
      $phone_file  = dirname( __DIR__, 2 ) . $phone_style;
      $phone_mtime = is_file( $phone_file ) ? filemtime( $phone_file ) : false;
      wp_enqueue_style( 'mybooking_wp_css_phone',
                        plugins_url( $phone_style, dirname( __DIR__ ) ),
                        array(),
                        $phone_mtime ? (string) $phone_mtime : $this->version );

      // Enqueue select2 + select2 bootstrap CSS
      wp_enqueue_style( 'mybooking_wp_css_components_select2',
                      plugins_url('/assets/styles/select2-4.0.1.css', dirname( __DIR__ ) ) );

      // Slick JS CSS
      if ( $registry->mybooking_rent_plugin_js_slickjs ) {
        // Load Slick
        wp_enqueue_style( 'mybooking_wp_css_slick',
                        plugins_url('/assets/styles/slick.css', dirname( __DIR__ ) ) );
        wp_enqueue_style( 'mybooking_wp_css_slick-theme',
                        plugins_url('/assets/styles/slick-theme.css', dirname( __DIR__ ) ) );
      }

      // CSS Components

      // Load JQUERY UI Boostrap like Style
      wp_enqueue_style( 'mybooking_wp_css_components_jqueryui',
                      plugins_url('/assets/styles/jquery-ui-1.10.0.custom.css', dirname( __DIR__ ) ) );
      // Load JQUERY Date Range
      wp_enqueue_style( 'mybooking_wp_css_components_jquery_date_range',
                      plugins_url('/assets/styles/daterangepicker-0.20.0.min.css', dirname( __DIR__ ) ) );
      // Mybooking styles
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine',
                      plugins_url('/assets/styles/mybooking-engine.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Helpers
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-helpers',
                      plugins_url('/assets/styles/mybooking-engine-helpers.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Selector
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-selector',
                      plugins_url('/assets/styles/mybooking-engine-selector.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Wizard Selector
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-selector-wizard',
                      plugins_url('/assets/styles/mybooking-engine-selector-wizard.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Transfer Selector
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-selector-trasfer',
                      plugins_url('/assets/styles/mybooking-engine-selector-transfer.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Components
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-components',
                      plugins_url('/assets/styles/mybooking-engine-components.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Filter
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-choose-product-filter',
                      plugins_url('/assets/styles/mybooking-engine-choose-product-filter.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Product
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-product',
                      plugins_url('/assets/styles/mybooking-engine-product.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Product List
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-product-list',
                      plugins_url('/assets/styles/mybooking-engine-product-list.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Product Reduce List
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-product-reduce-list',
                      plugins_url('/assets/styles/mybooking-engine-product-reduce-list.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Product Multiple rate list
      wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-product-multiple-rate-list',
                      plugins_url('/assets/styles/mybooking-engine-product-multiple-rate-list.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // Mybooking Modals
      wp_enqueue_style( 'mybooking_wp_css_components_jquerymodal',
                      plugins_url('/assets/styles/mybooking-engine-modals.css', dirname( __DIR__ ) ),
                      array(), $this->version );
      // == Load Customizer front-end
      $customizer_css = MyBookingPluginCustomizer::getInstance()->customize_enqueue( 'front-end' );
      if ( !empty($customizer_css) ) {
          wp_register_style( 'mybooking_wp_engine_customizer', false );
          wp_enqueue_style( 'mybooking_wp_engine_customizer' );
          wp_add_inline_style( 'mybooking_wp_engine_customizer', $customizer_css );
      }


      $content = mybooking_engine_page_current_page_content();
      
      if ( has_shortcode( $content, 'mybooking_rent_engine_planning') ||
           has_shortcode( $content, 'mybooking_rent_engine_product_week_planning') ) {
        // Mybooking Planning
        wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-planning',
                          plugins_url('/assets/styles/mybooking-engine-planning.css', dirname( __DIR__ ) ),
                          array(), $this->version );
        
        // Mybooking Product Week Planning
        wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-product-week-planning',
                          plugins_url('/assets/styles/mybooking-engine-product-week-planning.css', dirname( __DIR__ ) ),
                          array(), $this->version );
      }

      if ( has_shortcode( $content, 'mybooking_rent_engine_shift_picker') ) {
        // Mybooking Product Shift Picker
        wp_enqueue_style( 'mybooking_wp_css_components_mybooking-engine-shift-picker',
                          plugins_url('/assets/styles/mybooking-engine-shift-picker.css', dirname( __DIR__ ) ),
                          array(), $this->version );
      }

      // Tariff Selector
      wp_enqueue_style( 'mybooking-tariff-selector',
                        plugins_url('/assets/styles/tariff-selector.css', dirname( __DIR__ ) ),
                        array(), '1.0.0' );

    }

    /**
     * Enqueue public JS
     */
    public function enqueue_public_js() {

      // Get the registry information
      $registry = Mybooking_Registry::getInstance();

      // Mybooking init
      wp_register_script( 'mybooking-init',
                          plugins_url( '/assets/js/mybooking-init.js', dirname(__DIR__) ),
                          array(), $this->version, true);
      wp_enqueue_script( 'mybooking-init' );
      wp_localize_script( 'mybooking-init', 'mybooking_init_vars', array(
          'mybooking_site_url' => get_site_url(),
          'mybooking_api_url_prefix' => $registry->mybooking_rent_plugin_api_url_prefix,
          'mybooking_account_id' => $registry->mybooking_rent_plugin_account_id,
          'mybooking_api_key' => $registry->mybooking_rent_plugin_api_key,
          // Renting
          'mybooking_choose_products_page' => mybooking_engine_translated_slug($registry->mybooking_rent_plugin_choose_products_page),
          'mybooking_checkout_page' => mybooking_engine_translated_slug($registry->mybooking_rent_plugin_checkout_page),
          'mybooking_summary_page' => mybooking_engine_translated_slug($registry->mybooking_rent_plugin_summary_page),
          'mybooking_terms_page' => mybooking_engine_translated_slug($registry->mybooking_rent_plugin_terms_page),
          'mybooking_detail_pages' => ( $registry->mybooking_rent_plugin_detail_pages ? 'true' : 'false') ,
          'mybooking_detail_pages_url_prefix' => $registry->mybooking_rent_plugin_navigation_products_url,
          'mybooking_selector_in_process' => $registry->mybooking_rent_plugin_selector_in_process,
          // Activities
          'mybooking_activities_shopping_cart_page' => mybooking_engine_translated_slug($registry->mybooking_activities_plugin_shopping_cart_page),
          'mybooking_activities_summary_page' => mybooking_engine_translated_slug($registry->mybooking_activities_plugin_summary_page),
          'mybooking_activities_terms_page' => mybooking_engine_translated_slug($registry->mybooking_activities_plugin_terms_page),
          'mybooking_activities_detail_pages' => $registry->mybooking_activities_plugin_detail_pages,
          // Transfer
          'mybooking_transfer_choose_vehicle_page' => mybooking_engine_translated_slug($registry->mybooking_transfer_plugin_choose_vehicle_page),
          'mybooking_transfer_checkout_page' => mybooking_engine_translated_slug($registry->mybooking_transfer_plugin_checkout_page),
          'mybooking_transfer_summary_page' => mybooking_engine_translated_slug($registry->mybooking_transfer_plugin_summary_page),
          'mybooking_transfer_terms_page' => mybooking_engine_translated_slug($registry->mybooking_transfer_plugin_terms_page),
          // Google API integration
          'mybooking_google_api_places' => ( $registry->mybooking_plugin_google_api_places == '1' ? 'true' : 'false') ,
          'mybooking_google_api_places_api_key' => $registry->mybooking_plugin_google_api_places_api_key,
          'mybooking_google_api_places_restrict_country_code' => $registry->mybooking_plugin_google_api_places_restrict_country_code,
          'mybooking_google_api_places_restrict_bounds' => ( $registry->mybooking_plugin_google_api_places_restrict_bounds == '1' ? 'true' : 'false') ,
          'mybooking_google_api_places_bounds_sw_lat' => $registry->mybooking_plugin_google_api_places_bounds_sw_lat,
          'mybooking_google_api_places_bounds_sw_lng' => $registry->mybooking_plugin_google_api_places_bounds_sw_lng,
          'mybooking_google_api_places_bounds_ne_lat' => $registry->mybooking_plugin_google_api_places_bounds_ne_lat,
          'mybooking_google_api_places_bounds_ne_lng' => $registry->mybooking_plugin_google_api_places_bounds_ne_lng,
          // Telephone validation
          'mybooking_phone_utils_path' => plugins_url( '/assets/js/intlTelInput-utils.js', dirname(__DIR__) ),
          // Custom Loader
          'mybooking_custom_loader' => 'false',
          'mybooking_js_select2' => ( $registry->mybooking_plugin_js_select2 == '1' ? 'true' : 'false'),
          // Contact form
          'mybooking_ajax_url' => admin_url('admin-ajax.php'),
          'mybooking_contact_nonce' => wp_create_nonce('mybooking_contact'),
          'mybooking_recaptcha_mode' => $registry->mybooking_rent_plugin_contact_form_captcha_mode,
          'mybooking_recaptcha_site_key' => $registry->mybooking_rent_plugin_contact_form_google_captcha_api_key ?: ''
          )
        );

      // Get content
      $content = mybooking_engine_page_current_page_content();

      // Moment JS TIMEZONE (0.5.33)
      // Uses WP moment
      wp_register_script( 'mybooking-moment-timezone-js',
                         plugins_url( '/assets/js/moment-timezone-with-data.min.js', dirname(__DIR__) ),
                         array( 'moment' ), $this->version, 
                         array(
                          'strategy' => 'async'
                         ));
      wp_enqueue_script( 'mybooking-moment-timezone-js');

      $mybooking_dependencies = array('jquery',
                             'jquery-ui-core',
                             'jquery-ui-datepicker',
                             'moment',
                             'mybooking-moment-timezone-js',
                             'mybooking-init');

      // Slick JS
      if ($registry->mybooking_rent_plugin_js_slickjs) {
        // Slick JS
        wp_register_script('mybooking_wp_js_slick',
                           plugins_url( '/assets/js/slick.min.js', dirname(__DIR__) ),
                           array( 'jquery' ), $this->version, array(
                            'strategy' => 'async'
                           ));
        wp_enqueue_script('mybooking_wp_js_slick');
        array_push($mybooking_dependencies, 'mybooking_wp_js_slick');
      }

      $engine_script = '/assets/js/mybooking-js-engine-bundle.js';
      $engine_file = dirname( __DIR__, 2 ) . $engine_script;
      $engine_modified_at = is_file( $engine_file ) ? filemtime( $engine_file ) : false;

      wp_register_script( 'mybooking-rent-engine-script',
                          plugins_url( $engine_script, dirname( __DIR__ ) ),
                          $mybooking_dependencies,
                          $engine_modified_at ? (string) $engine_modified_at : $this->version,
                          true
                        );
      wp_enqueue_script( 'mybooking-rent-engine-script');

      wp_localize_script( 'mybooking-rent-engine-script', 'mybookingTariffStrings', array(
        'details_button'      => _x( 'Rate details', 'tariff_selector', 'mybooking-reservation-engine' ),
        'details_modal_title' => _x( 'Rate details', 'tariff_selector', 'mybooking-reservation-engine' ),
      ) );

      // Complements (testimonials, cookies, popup)
      if ($registry->mybooking_rent_plugin_complements_testimonials == '1' ||
          $registry->mybooking_rent_plugin_complements_content_slider == '1' ||
          $registry->mybooking_rent_plugin_complements_product_slider == '1' ||
          $registry->mybooking_rent_plugin_complements_popup == '1' ||
          $registry->mybooking_rent_plugin_complements_cookies_notice == '1' ||
          $registry->mybooking_rent_plugin_complements_renting_item == '1' ||
          $registry->mybooking_rent_plugin_complements_activity_item == '1' ) {
        wp_register_script('mybooking_wp_js_complements',
                           plugins_url( '/assets/js/complements.js', dirname(__DIR__) ),
                           array( 'jquery'), $this->version, true);
        wp_enqueue_script('mybooking_wp_js_complements');
      }

      // Contact Form Google Captcha
      $captcha_mode = $registry->mybooking_rent_plugin_contact_form_captcha_mode;
      if ( ( is_active_widget( false, false, 'mybooking_engine_contact_widget', false ) ||
             has_shortcode( $content, 'mybooking_contact' ) ) &&
           $captcha_mode !== '' &&
           $registry->mybooking_rent_plugin_contact_form_include_google_captcha_js ) {

        if ( $captcha_mode === 'enterprise' ) {
          $captcha_api_url = 'https://www.google.com/recaptcha/enterprise.js?render=' . urlencode( $registry->mybooking_rent_plugin_contact_form_google_captcha_api_key );
        }

        // v2 is Legacy but still working in several sites.
        elseif ( $captcha_mode === 'v2' ) {
          $language = MyBookingEngineContext::getInstance()->getCurrentLanguageCode();
          $captcha_api_url = 'https://www.google.com/recaptcha/api.js';
          if ( isset( $language ) ) {
            $captcha_api_url .= '?hl=' . $language;
          }
        }

        wp_register_script('mybooking_wp_google_captcha', $captcha_api_url);
        wp_enqueue_script('mybooking_wp_google_captcha');

      }

    }

  }
