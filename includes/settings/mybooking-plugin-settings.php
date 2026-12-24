<?php
if ( ! defined( 'ABSPATH' ) ) exit;
  class MyBookingPluginSettings {

	  public function __construct() {
	    	$this->wp_init();
	  }

    private function wp_init() {

			// Create menu in settings
			add_action( 'admin_menu', array($this,'wp_settings_page'));

			// Remove settings page if not setup
			add_action( 'admin_head', array($this, 'wp_remove_settings_page'));

			// Initialize settings
			add_action( 'admin_init', array($this,'wp_settings_init'));

    }

    /** Resolve the settings tab for both the screen and its assets. */
    public static function get_active_tab() {
      if ( ! isset( $_GET['settingstabs_wponce'], $_GET['tab'] )
           || ! is_string( $_GET['settingstabs_wponce'] )
           || ! is_string( $_GET['tab'] )
           || ! wp_verify_nonce( $_GET['settingstabs_wponce'], 'settings_tab' ) ) {
        return 'connection_options';
      }

      $tab = sanitize_text_field( wp_unslash( $_GET['tab'] ) );
      $tabs = array(
        'connection_options', 'configuration_options', 'renting_options', 'transfer_options',
        'activities_options', 'google_api_places_options', 'contact_form', 'complements_options',
        'css_options', 'checkout_form_builder', 'generated_content',
      );

      return in_array( $tab, $tabs, true ) ? $tab : 'connection_options';
    }

		// == Settings Page

		/**
		 * Settings page : Create new settings page
		 */
		public function wp_settings_page() {
		  	add_menu_page(
					'Mybooking Plugin', // Page title
					'Mybooking', // Menu option title
					'manage_options', // Capability
					'mybooking-plugin-configuration', // Slug
					array($this, 'mybooking_plugin_settings_page'),
					plugin_dir_url(__DIR__)."../assets/images/mybooking-logo-bn.png"
				); // Callable

				add_submenu_page(
					'mybooking-plugin-configuration',
					wp_kses_post( _x('Settings', 'plugin_settings', 'mybooking-reservation-engine') ),
					wp_kses_post( _x('Settings', 'plugin_settings', 'mybooking-reservation-engine') ),
					'manage_options',
					'mybooking-plugin-configuration', // The same slug as the main menu so it will be the default option
					array($this, 'mybooking_plugin_settings_page'),
					-1
		    );
		}

		/**
		 * Settings page : Remove settings page from the menu
		 */		
		public function wp_remove_settings_page() {

			// Check install completed
			$setup_completed = MybookingInstall::installCompleted();

			// Remove the settings page while the wizard have not been run
			if ( !$setup_completed ) {
				remove_submenu_page( 'mybooking-plugin-configuration', 'mybooking-plugin-configuration' );
			}
		
		}

		/**
		 * Render Mybooking settings page
		 *
		 * setting_fields: Settings section id
		 * setting_sections :Plugin menu slug
		 *
		 * <?php settings_fields('mybooking_plugin_settings_group'); ?>
		 * <?php do_settings_sections('mybooking-plugin-configuration'); ?>
		 *
		 * https://developer.wordpress.org/reference/functions/do_settings_fields/
		 */
		public function mybooking_plugin_settings_page() {
			$active_tab = self::get_active_tab();
			$is_checkout = $active_tab === 'checkout_form_builder';
			$settings = (array) get_option( 'mybooking_plugin_settings_configuration' );
			$renting = trim( (string) ( $settings['mybooking_plugin_settings_renting_selector'] ?? '' ) ) === '1';
			$activities = trim( (string) ( $settings['mybooking_plugin_settings_activities_selector'] ?? '' ) ) === '1';
			$transfer = trim( (string) ( $settings['mybooking_plugin_settings_transfer_selector'] ?? '' ) ) === '1';
			$google_api_places = trim( (string) ( $settings['mybooking_plugin_settings_google_api_places_selector'] ?? '' ) ) === '1';

			$tabs = array(
				'connection_options' => array(
					'title' => _x( 'Connection', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => true,
					'description' => _x('<p>Set up your <b>Mybooking</b> account.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_connection',
					'section' => 'mybooking_plugin_settings_section_connection',
				),
				'renting_options' => array(
					'title' => _x( 'Renting or Accommodation', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => $renting,
					'description' => _x('<p>Configure the <b>renting/accommodation</b> module. It is done during the onboarding process but you can change the settings.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_renting',
					'section' => 'mybooking_plugin_settings_section_renting',
				),
				'checkout_form_builder' => array(
					'title' => _x( 'Checkout Form', 'checkout_form_builder', 'mybooking-reservation-engine' ),
					'visible' => $renting || $activities,
					'description' => _x( '<p>Build your <b>checkout form</b> from section templates. Use <b>Configure</b> to choose or move fields, then arrange sections, rows and fields as needed. Fields marked with <strong>*</strong> are required and cannot be removed.</p>', 'checkout_form_builder', 'mybooking-reservation-engine' ),
				),
				'activities_options' => array(
					'title' => _x( 'Activities or Appointments', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => $activities,
					'description' => _x('<p>Configure the <b>activities/appointment</b> module. It is done during the onboarding process but you can change the settings.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_activities',
					'section' => 'mybooking_plugin_settings_section_activities',
				),
				'transfer_options' => array(
					'title' => _x( 'Transfer', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => $transfer,
					'description' => _x('<p>Configure the <b>transfer</b> module. It is done during the onboarding process but you can change the settings.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_transfer',
					'section' => 'mybooking_plugin_settings_section_transfer',
				),
				'contact_form' => array(
					'title' => _x( 'Contact Form', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => true,
					'description' => _x('<p>Use <b>Google Captcha</b> to protect your contact forms from spam.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_contact_form',
					'section' => 'mybooking_plugin_settings_section_contact_form',
				),
				'complements_options' => array(
					'title' => _x( 'Complements', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => true,
					'description' => _x('<p>Use this basic complements to help you <b>improve</b> your reservations site.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_complements',
					'section' => 'mybooking_plugin_settings_section_complements',
				),
				'configuration_options' => array(
					'title' => _x( 'Integration', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => $renting,
					'description' => _x('<p>Integrate reservation process with <b>third party</b> tools.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_configuration',
					'section' => 'mybooking_plugin_settings_section_configuration',
				),
				'google_api_places_options' => array(
					'title' => _x( 'Google Api Places', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => $google_api_places,
					'description' => _x('<p>Use <b>Google Api Places</b> to control delivery and collection custom address.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_google_api_places',
					'section' => 'mybooking_plugin_settings_section_google_api_places',
				),
				'css_options' => array(
					'title' => _x( 'Advanced', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => true,
					'description' => _x('<p><b>Compatibility</b> settings for devolopers. Set up if you find any conflict with this JS libraries.</p>', 'settings_context', 'mybooking-reservation-engine' ),
					'group' => 'mybooking_plugin_settings_group_css',
					'section' => 'mybooking_plugin_settings_css',
				),
				'generated_content' => array(
					'title' => _x( 'Pages and components', 'settings_context', 'mybooking-reservation-engine' ),
					'visible' => true,
				),
			);
			$tab = $tabs[ $active_tab ];
			$is_generated_content = $active_tab === 'generated_content';
			$settings_label = __( 'Settings' );
			?>
			<div class="wrap mybooking-settings">
				<header class="mybooking-settings__header">
					<p>MyBooking&nbsp; / &nbsp;<?php echo esc_html( $settings_label ); ?></p>
					<h1><?php echo esc_html( $tab['title'] ); ?></h1>
					<?php echo wp_kses_post( $tab['description'] ?? '' ); ?>
				</header>

				<nav class="nav-tab-wrapper" aria-label="<?php echo esc_attr( $settings_label ); ?>">
					<?php foreach ( $tabs as $tab_id => $item ) : ?>
						<?php if ( ! $item['visible'] ) { continue; } ?>
						<?php
						$url = wp_nonce_url( admin_url( 'options.php?page=mybooking-plugin-configuration&tab=' . $tab_id ), 'settings_tab', 'settingstabs_wponce' );
						$is_active = $tab_id === $active_tab;
						?>
						<a href="<?php echo esc_url( $url ); ?>" class="nav-tab<?php echo $is_active ? ' nav-tab-active' : ''; ?>"<?php if ( $is_active ) { echo ' aria-current="page"'; } ?>>
							<?php echo esc_html( $item['title'] ); ?>
						</a>
					<?php endforeach; ?>
				</nav>

				<hr class="wp-header-end">
				<?php settings_errors(); ?>

				<?php if ( $is_generated_content ) : ?>
					<div class="mybooking-settings__panel mybooking-settings__generated-content">
						<?php MybookingPluginOnBoarding::render_pages_and_components( true ); ?>
					</div>
				<?php else : ?>
				<form action="options.php" method="POST">
					<?php if ( ! $is_checkout ) : ?>
						<?php settings_fields( $tab['group'] ); ?>
						<div class="mybooking-settings__panel<?php echo in_array( $active_tab, [ 'complements_options', 'configuration_options', 'css_options' ], true ) ? ' mybooking-settings__panel--options' : ''; ?>">
							<table class="form-table" role="presentation">
								<?php do_settings_fields( 'mybooking-plugin-configuration', $tab['section'] ); ?>
							</table>
						</div>
						<?php submit_button(); ?>
					<?php else : ?>
						<?php
							$cf_config    = MyBookingCheckoutFormConfig::get();
							$cf_catalog   = mybooking_checkout_form_fields();
							$cf_default_lang = get_locale();
							$cf_installed    = get_available_languages();
							$cf_langs        = array_values( array_unique( array_merge( [ $cf_default_lang ], $cf_installed ) ) );
							$cf_profile             = MyBookingAccountSettings::get_account_profile();
							$cf_profile_prefs       = MyBookingAccountSettings::get_profile_preferences();
							$cf_available_fields    = MyBookingCheckoutFormRenderer::get_available_field_keys( $cf_catalog, $cf_profile, ! empty( $cf_profile_prefs['show_all'] ) );
							$cf_engine_required     = MyBookingAccountSettings::get_engine_required( $cf_profile );
							$cf_title_preset_keys   = array_keys( mybooking_checkout_form_section_title_presets() );

							settings_fields('mybooking_plugin_settings_group_checkout_form');
							?>
							<div class="mbcf-settings">
								<div class="mbcf-builder-actions">
									<div class="mbcf-builder-status">
										<span class="mbcf-pill mbcf-customized-status"><?php echo esc_html_x( 'Custom form', 'checkout_form_builder', 'mybooking-reservation-engine' ); ?></span>
										<span class="mbcf-builder-profile"></span>
									</div>
									<div class="mbcf-builder-action-buttons">
										<span class="mbcf-pill mbcf-unsaved-status" id="mbcf-unsaved" role="status" hidden><?php echo esc_html_x( 'Unsaved changes', 'checkout_form_builder', 'mybooking-reservation-engine' ); ?></span>
										<button type="button" id="mbcf-reset-default" class="button button-secondary">
											<?php echo esc_html_x( 'Reset to default', 'checkout_form_builder', 'mybooking-reservation-engine' ); ?>
										</button>
										<?php submit_button( null, 'primary', 'submit', false ); ?>
									</div>
								</div>
								<div id="mybooking-checkout-form-builder"
									 data-config="<?php echo esc_attr( wp_json_encode( $cf_config ) ); ?>"
									 data-fields="<?php echo esc_attr( wp_json_encode( $cf_catalog ) ); ?>"
									 data-langs="<?php echo esc_attr( wp_json_encode( $cf_langs ) ); ?>"
									 data-default-lang="<?php echo esc_attr( $cf_default_lang ); ?>"
									 data-default-config="<?php echo esc_attr( wp_json_encode( MyBookingCheckoutFormConfig::get_default() ) ); ?>"
									 data-section-templates="<?php echo esc_attr( wp_json_encode( mybooking_checkout_form_section_templates() ) ); ?>"
									 data-profile="<?php echo esc_attr( wp_json_encode( $cf_profile ) ); ?>"
									 data-available-fields="<?php echo esc_attr( wp_json_encode( $cf_available_fields ) ); ?>"
									 data-profile-preferences="<?php echo esc_attr( wp_json_encode( $cf_profile_prefs ) ); ?>"
									 data-engine-required="<?php echo esc_attr( wp_json_encode( $cf_engine_required ) ); ?>"
									 data-title-presets="<?php echo esc_attr( wp_json_encode( $cf_title_preset_keys ) ); ?>">
									<p class="description">
										<?php echo esc_html_x( 'The form constructor requires JavaScript. Please enable JavaScript in your browser.', 'checkout_form_builder', 'mybooking-reservation-engine' ); ?>
									</p>
								</div>
								<input type="hidden"
									   name="mybooking_checkout_form_config"
									   id="mybooking-checkout-form-config-input"
									   value="<?php echo esc_attr( wp_json_encode( $cf_config ) ); ?>" />
							</div>
					<?php endif; ?>
				</form>

				<?php endif; ?>
			</div>
			<?php
		}


    // == Settings Init

		/**
		 * Settings init : Initialize settings
		 * -------------------------------------------------
		 *
		 * setting:  mybooking_plugin_settings
     * sections:
     *   - connection
     *   - modules
     *   - renting
     *   - activities
     *   - transfer
     *   - google api places
     *   - contact
     *   - complements
     *   - css
		 *
		 */
		public function wp_settings_init() {

		  $settings_groups = [
		    'connection', 'configuration', 'options', 'renting', 'activities',
		    'transfer', 'google_places', 'google_api_places', 'contact_form', 'complements', 'css',
		  ];
		  foreach ( $settings_groups as $settings_group ) {
		    $option = 'mybooking_plugin_settings_' . $settings_group;
		    register_setting( 'mybooking_plugin_settings_group_' . $settings_group, $option, [
		      'sanitize_callback' => static function ( $input ) use ( $option ) {
		        // The Settings API replaces an option wholesale. Keep keys managed by the
		        // onboarding wizard or by another screen. Unchecked controls post an explicit empty value.
		        return array_replace( (array) get_option( $option, [] ), is_array( $input ) ? $input : [] );
		      },
		    ] );
		  }

		  register_setting(
		    'mybooking_plugin_settings_group_checkout_form',
		    'mybooking_checkout_form_config',
		    array(
		      'type'              => 'string',
		      'sanitize_callback' => array( $this, 'sanitize_checkout_form_config' ),
		    )
		  );

      // == Creates setting sections

      // Creates a connection settings section "mybooking_plugin_settings_section_connection"
		  add_settings_section('mybooking_plugin_settings_section_connection',
		                       'Connection',
		                       null,
		                       'mybooking-plugin-configuration');

      // Creates a connection settings section "mybooking_plugin_settings_section_configuration"
		  add_settings_section('mybooking_plugin_settings_section_configuration',
		                       'Configuration',
		                       null,
		                       'mybooking-plugin-configuration');

		  // Creates a renting wizard settings section "mybooking_plugin_settings_section_renting"
		  add_settings_section('mybooking_plugin_settings_section_renting',
		                       'Renting or Accommodation',
		                       null,
		                       'mybooking-plugin-configuration');

		  // Creates an activities settings section "mybooking_plugin_settings_section_activities"
		  add_settings_section('mybooking_plugin_settings_section_activities',
		                       'Activities or Appointments',
		                       null,
		                       'mybooking-plugin-configuration');

		  // Creates an activities settings section "mybooking_plugin_settings_section_transfer"
		  add_settings_section('mybooking_plugin_settings_section_transfer',
		                       'Transfer',
		                       null,
		                       'mybooking-plugin-configuration');


      // Creates a connection settings section "mybooking_plugin_settings_section_google_api_places"
		  add_settings_section('mybooking_plugin_settings_section_google_api_places',
		                       'Connection',
		                       null,
		                       'mybooking-plugin-configuration');

      // Creates a complements setting section "mybooking_plugin_settings_section_complements"
      add_settings_section('mybooking_plugin_settings_section_complements',
		                       'Complements',
		                       null,
		                       'mybooking-plugin-configuration');

      // Creates a css settings section "mybooking_plugin_settings_css"
		  add_settings_section('mybooking_plugin_settings_css',
		                       'CSS',
		                       null,
		                       'mybooking-plugin-configuration');


      // == Creates connection fields

		  add_settings_field('mybooking_plugin_settings_account_id',
												 wp_kses_post( _x('Mybooking Client Id', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_account_id_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_connection');

		  add_settings_field('mybooking_plugin_settings_api_key',
												 wp_kses_post( _x('Mybooking API Key', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_api_key_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_connection');

		  add_settings_field('mybooking_plugin_settings_sales_channel',
												 wp_kses_post( _x('Sales Channel Code', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_sales_channel_code_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_connection');

      // == Creates configuration fields

			add_settings_field('mybooking_plugin_settings_google_api_places_selector',
												 wp_kses_post( _x('Google Api Places', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_google_api_places_selector_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_configuration');

			add_settings_field('mybooking_plugin_settings_renting_selector',
		                     null,
		                     array($this, 'field_mybooking_plugin_settings_renting_selector_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_configuration',
												 array('class' => 'hidden-field'));

      add_settings_field('mybooking_plugin_settings_activities_selector',
		                     null,
		                     array($this, 'field_mybooking_plugin_settings_activities_selector_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_configuration',
												 array('class' => 'hidden-field'));

      add_settings_field('mybooking_plugin_settings_transfer_selector',
		                     null,
		                     array($this, 'field_mybooking_plugin_settings_transfer_selector_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_configuration',
												 array('class' => 'hidden-field'));

      // == Creates renting wizard fields

		  add_settings_field('mybooking_plugin_settings_choose_products_page',
												 wp_kses_post( _x('Choose products page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_choose_products_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

		  add_settings_field('mybooking_plugin_settings_checkout_page',
												 wp_kses_post( _x('Checkout page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_checkout_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

		  add_settings_field('mybooking_plugin_settings_summary_page',
												 wp_kses_post( _x('Summary page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_summary_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

		  add_settings_field('mybooking_plugin_settings_terms_page',
												 wp_kses_post( _x('Terms and conditions page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_terms_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

		  // Selector in process
		  add_settings_field('mybooking_plugin_settings_selector_in_process',
												 wp_kses_post( _x('Selector in process', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_selector_in_process_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

		  // Show taxes included
		  add_settings_field('mybooking_plugin_settings_show_taxes_included',
												 wp_kses_post( _x('Show taxes included', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_show_taxes_included_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

		  // Duration context
		  add_settings_field('mybooking_plugin_settings_duration_context',
												 wp_kses_post( _x('Duration context', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_duration_context_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

		  // Dates context
		  add_settings_field('mybooking_plugin_settings_dates_context',
												 wp_kses_post( _x('Dates context', 'plugin_settings', 'mybooking-reservation-engine') ) ,
		                     array($this, 'field_mybooking_plugin_settings_dates_context_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

		  // Not available context
		  add_settings_field('mybooking_plugin_settings_not_available_context',
												 wp_kses_post( _x('Not available context', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_not_available_context_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_renting');

			// Product detail pages (calendar)
			add_settings_field('mybooking_plugin_settings_use_product_detail_pages',
												 wp_kses_post( _x('<em>Use product detail pages</em>', 'plugin_settings', 'mybooking-reservation-engine') ),
												 array($this, 'field_mybooking_plugin_settings_use_product_detail_pages_callback'),
												 'mybooking-plugin-configuration',
												 'mybooking_plugin_settings_section_renting');

			add_settings_field('mybooking_plugin_settings_products_url',
												 wp_kses_post( _x('<em>Product details pages URL prefix</em>', 'plugin_settings', 'mybooking-reservation-engine') ),
												 array($this, 'field_mybooking_plugin_settings_products_url_callback'),
												 'mybooking-plugin-configuration',
												 'mybooking_plugin_settings_section_renting');

      // == Creates activities section fields

		  add_settings_field('mybooking_plugin_settings_activities_shopping_cart_page',
												 wp_kses_post( _x('Checkout page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_activities_shopping_cart_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_activities');

		  add_settings_field('mybooking_plugin_settings_activities_summary_page',
												 wp_kses_post( _x('Summary page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_activities_summary_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_activities');

		  add_settings_field('mybooking_plugin_settings_activities_terms_page',
												 wp_kses_post( _x('Terms & conditions page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_activities_terms_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_activities');

		  // Activity detail pages
		  add_settings_field('mybooking_plugin_settings_use_activities_detail_pages',
												wp_kses_post( _x('<em>Use detail pages</em>', 'plugin_settings', 'mybooking-reservation-engine') ),
		  									array($this, 'field_mybooking_plugin_settings_use_activities_detail_pages_callback'),
		  									'mybooking-plugin-configuration',
		  									'mybooking_plugin_settings_section_activities');

		  add_settings_field('mybooking_plugin_settings_activities_url',
												 wp_kses_post( _x('<em>Detail pages URL prefix</em>', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_activities_url_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_activities');

      // == Creates transfer wizard fields

		  add_settings_field('mybooking_plugin_settings_transfer_choose_vehicle_page',
												 wp_kses_post( _x('Choose vehicle page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_transfer_choose_vehicle_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_transfer');

		  add_settings_field('mybooking_plugin_settings_transfer_checkout_page',
												 wp_kses_post( _x('Checkout page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_transfer_checkout_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_transfer');

		  add_settings_field('mybooking_plugin_settings_transfer_summary_page',
												 wp_kses_post( _x('Summary page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_transfer_summary_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_transfer');

		  add_settings_field('mybooking_plugin_settings_transfer_terms_page',
												 wp_kses_post( _x('Terms and conditions page', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_transfer_terms_page_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_transfer');


      // == Creates google api places fields

		  add_settings_field('mybooking_plugin_settings_google_api_places_api_key',
												 wp_kses_post( _x('Api Key', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_google_api_places_api_key_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_google_api_places');

		  add_settings_field('mybooking_plugin_settings_google_api_places_restrict_country_code',
												 wp_kses_post( _x('Country code restriction', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_google_api_places_restrict_country_code_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_google_api_places');

		  add_settings_field('mybooking_plugin_settings_google_api_places_restrict_bounds',
												 wp_kses_post( _x('Restrict bounds', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_google_api_places_restrict_bounds_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_google_api_places');

		  add_settings_field('mybooking_plugin_settings_google_api_places_bounds_sw_lat',
												 wp_kses_post( _x('SW Latitude', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_google_api_places_bounds_sw_lat_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_google_api_places');

		  add_settings_field('mybooking_plugin_settings_google_api_places_bounds_sw_lng',
												 wp_kses_post( _x('SW Longitude', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_google_api_places_bounds_sw_lng_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_google_api_places');

		  add_settings_field('mybooking_plugin_settings_google_api_places_bounds_ne_lat',
												 wp_kses_post( _x('NE Latitude', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_google_api_places_bounds_ne_lat_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_google_api_places');

		  add_settings_field('mybooking_plugin_settings_google_api_places_bounds_ne_lng',
												 wp_kses_post( _x('NE Longitude', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_google_api_places_bounds_ne_lng_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_google_api_places');

      // == Create Contact form sectionn Fields
      add_settings_field('mybooking_plugin_settings_contact_form_captcha_mode',
                         wp_kses_post( _x('Anti-spam captcha', 'plugin_settings', 'mybooking-reservation-engine') ),
                         array($this, 'field_mybooking_plugin_settings_contact_form_captcha_mode_callback'),
                         'mybooking-plugin-configuration',
                         'mybooking_plugin_settings_section_contact_form');

      add_settings_field('mybooking_plugin_settings_contact_form_google_captcha_api_key',
												 wp_kses_post( _x('Google Captcha API Key', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_contact_form_google_captcha_api_key_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_contact_form');

      add_settings_field('mybooking_plugin_settings_contact_form_include_google_captcha_js',
												 wp_kses_post( _x('Include Google Captcha JS library', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_contact_form_include_google_captcha_js_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_contact_form');

      add_settings_field('mybooking_plugin_settings_contact_form_google_captcha_cloud_api_key',
                         wp_kses_post( _x('reCAPTCHA Enterprise Cloud API Key', 'plugin_settings', 'mybooking-reservation-engine') ),
                         array($this, 'field_mybooking_plugin_settings_contact_form_google_captcha_cloud_api_key_callback'),
                         'mybooking-plugin-configuration',
                         'mybooking_plugin_settings_section_contact_form');

      add_settings_field('mybooking_plugin_settings_contact_form_google_captcha_project_id',
                         wp_kses_post( _x('reCAPTCHA Enterprise Project ID', 'plugin_settings', 'mybooking-reservation-engine') ),
                         array($this, 'field_mybooking_plugin_settings_contact_form_google_captcha_project_id_callback'),
                         'mybooking-plugin-configuration',
                         'mybooking_plugin_settings_section_contact_form');

      // == Create Complements section Fields
      add_settings_field('mybooking_plugin_settings_complements_popup',
												 wp_kses_post( _x('Promotion Pop-up', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_complements_popup_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_complements');

      add_settings_field('mybooking_plugin_settings_complements_testimonials',
												 wp_kses_post( _x('Testimonial module', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_complements_testimonials_callback'),
                         'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_section_complements');

     add_settings_field('mybooking_plugin_settings_complements_product_slider',
		 										wp_kses_post( _x('Product Slider module', 'plugin_settings', 'mybooking-reservation-engine') ),
                        array($this, 'field_mybooking_plugin_settings_complements_product_slider_callback'),
                        'mybooking-plugin-configuration',
                        'mybooking_plugin_settings_section_complements');

     add_settings_field('mybooking_plugin_settings_complements_content_slider',
		 										wp_kses_post( _x('Content Slider module', 'plugin_settings', 'mybooking-reservation-engine') ),
                        array($this, 'field_mybooking_plugin_settings_complements_content_slider_callback'),
                        'mybooking-plugin-configuration',
                        'mybooking_plugin_settings_section_complements');

      add_settings_field('mybooking_plugin_settings_complements_cookies',
												 wp_kses_post( _x('Cookies Notice', 'plugin_settings', 'mybooking-reservation-engine') ),
 		                     array($this, 'field_mybooking_plugin_settings_complements_cookies_callback'),
                          'mybooking-plugin-configuration',
 		                     'mybooking_plugin_settings_section_complements');

		  // == Create css section fields

		  // SlickJS
		  add_settings_field('mybooking_plugin_settings_components_js_slickjs',
												 wp_kses_post( _x('Include SlickJS', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_components_js_slickjs_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_css');

		  // Select 2
		  add_settings_field('mybooking_plugin_settings_components_js_use_select2',
												 wp_kses_post( _x('Use select2 library on selects', 'plugin_settings', 'mybooking-reservation-engine') ),
		                     array($this, 'field_mybooking_plugin_settings_components_js_use_select2_callback'),
		                     'mybooking-plugin-configuration',
		                     'mybooking_plugin_settings_css');

		}

    // == Connection

		/**
		 * Render Mybooking Account Id
		 */
		public function field_mybooking_plugin_settings_account_id_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_connection");
		  $field = "mybooking_plugin_settings_account_id";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_connection[%s]" value="%s" class="regular-text" readonly />',
					esc_attr( $field ),
					esc_attr( $value )
			);

		}

		/**
		 * Render Mybooking API Key
		 */
		public function field_mybooking_plugin_settings_api_key_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_connection");
		  $field = "mybooking_plugin_settings_api_key";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<div class="mybooking-settings__input-action">
					<input id="mybooking_plugin_settings_api_key_active" aria-describedby="mybooking-api-key-description" type="password" autocomplete="off" name="mybooking_plugin_settings_connection[%s]" value="%s" class="regular-text" readonly />
					<button type="button" aria-label="%s" id="mybooking_plugin_settings_api_key_active_btn">
							<span class="dashicons dashicons-edit" aria-hidden="true"></span>
					</button></div>',
					esc_attr( $field ),
					esc_attr( $value ),
					esc_attr( __( 'Edit' ) )
			);
			echo '<p class="description" id="mybooking-api-key-description">';
			echo wp_kses_post( _x( 'For the API key from your mybooking account settings', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		}


		/**
		 * Render Sales channel code
		 */
		public function field_mybooking_plugin_settings_sales_channel_code_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_connection");
		  $field = "mybooking_plugin_settings_sales_channel_code";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_connection[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'If you have <b>multiple sales channels</b>, input the sales channel code that you want to use in this website.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";

		}

    // == Configuration

		/**
		 * Render Mybooking Renting module
		 */
		public function field_mybooking_plugin_settings_renting_selector_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_configuration");
		  $field = "mybooking_plugin_settings_renting_selector";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_configuration[%s]" value="%s" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		}

		/**
		 * Render Mybooking Activities module
		 */
		public function field_mybooking_plugin_settings_activities_selector_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_configuration");
		  $field = "mybooking_plugin_settings_activities_selector";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_configuration[%s]" value="%s" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		}

		/**
		 * Render Mybooking Transfer module
		 */
		public function field_mybooking_plugin_settings_transfer_selector_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_configuration");
		  $field = "mybooking_plugin_settings_transfer_selector";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_configuration[%s]" value="%s" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		}

		/**
		 * Render Mybooking Google Places API module
		 */
		public function field_mybooking_plugin_settings_google_api_places_selector_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_configuration");
		  $field = "mybooking_plugin_settings_google_api_places_selector";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

		  $checked = ($value == '1') ? 'checked' : '';
			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_configuration[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_configuration[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, 1, false ) ? 'checked' : ''
			);
			echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Activate if you want to use Google Location API to input a custom delivery or collection address in a rental website.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";

		}

    // == Renting

		/**
		 * Render Mybooking Renting/Accommodation Choose products page
		 */
		public function field_mybooking_plugin_settings_choose_products_page_callback() {

		  $this->field_mybooking_plugin_renting_settings_page("mybooking_plugin_settings_choose_products_page");
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with [mybooking_rent_engine_product_listing] shortcode.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";
		}

		/**
		 * Render Mybooking Renting/Accommodation Checkout page
		 */
		public function field_mybooking_plugin_settings_checkout_page_callback() {

		  $this->field_mybooking_plugin_renting_settings_page("mybooking_plugin_settings_checkout_page");
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with [mybooking_rent_engine_complete] shortcode.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";
		}

		/**
		 * Render Mybooking Renting/Accommodation Summary page
		 */
		public function field_mybooking_plugin_settings_summary_page_callback() {

		  $this->field_mybooking_plugin_renting_settings_page("mybooking_plugin_settings_summary_page");
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with [mybooking_rent_engine_summary] shortcode.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";
		}

		/**
		 * Render Mybooking Renting/Accommodation Terms and conditions page
		 */
		public function field_mybooking_plugin_settings_terms_page_callback() {

		  $this->field_mybooking_plugin_renting_settings_page("mybooking_plugin_settings_terms_page");
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The terms and conditions page.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<hr />";
		}

		/**
		 * Render Mybooking Selector in process
		 */
		public function field_mybooking_plugin_settings_selector_in_process_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_renting");
		  $field = "mybooking_plugin_settings_selector_in_process";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

		  $select = "<select name='mybooking_plugin_settings_renting[$field]'>";
		  $select .= "<option value=''>[";
			$select .= wp_kses_post( _x('Choose selector', 'plugin_settings', 'mybooking-reservation-engine') );
			$select .= "]</option>";

		  if ($value == 'wizard') {
		    $select .= "<option value='wizard' selected>";
				$select .= wp_kses_post( _x('Wizard', 'plugin_settings', 'mybooking-reservation-engine') );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='wizard'>";
				$select .= wp_kses_post( _x('Wizard', 'plugin_settings', 'mybooking-reservation-engine') );
				$select .= "</option>";
		  }

			if ($value == 'form') {
		    $select .= "<option value='form' selected>";
				$select .= wp_kses_post( _x('Form', 'plugin_settings', 'mybooking-reservation-engine') );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='form'>";
				$select .= wp_kses_post( _x('Form', 'plugin_settings', 'mybooking-reservation-engine') );
				$select .= "</option>";
		  }

		  $select .= "</select>";

			echo wp_kses( $select, array(
				'select' => array(
						'name' => true,
				),
				'option' => array(
						'value' => true,
						'selected' => true,
				),
			) );

		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Choose the selector that you want to use when you choose <em>modify reservation</em> on choose product or complete pages.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>wizard</b> if you are using the Wizard selector or widget on your home page.', 'settings_context', 'mybooking-reservation-engine' ) ); 
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>form</b> if you are using the Form selector or widget on yout home page.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<hr />";
		}

		/**
		 * Render Mybooking Taxes Included
		 */
		public function field_mybooking_plugin_settings_show_taxes_included_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_renting");
		  $field = "mybooking_plugin_settings_show_taxes_included";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }
			
			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_renting[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_renting[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);

		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Show taxes included.', 'settings_context', 'mybooking-reservation-engine' ) );
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Activate if you want to show taxes included literal in reservation.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Do not activate if you do not want to show taxes included literal in reservation.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
			echo "<hr />";
		}

		/**
		 * Render Mybooking Duration context
		 */
		public function field_mybooking_plugin_settings_duration_context_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_renting");
		  $field = "mybooking_plugin_settings_duration_context";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

		  $select = "<select name='mybooking_plugin_settings_renting[$field]'>";
		  $select .= "<option value=''>[";
			$select .= wp_kses_post( _x( 'Choose duration context', 'settings_context', 'mybooking-reservation-engine' ) );
			$select .= "]</option>";

		  if ($value == 'days') {
		    $select .= "<option value='days' selected>";
				$select .= wp_kses_post( _x( 'Days', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='days'>";
				$select .= wp_kses_post( _x( 'Days', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

			if ($value == 'nights') {
		    $select .= "<option value='nights' selected>";
				$select .= wp_kses_post( _x( 'Nights', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='nights'>";
				$select .= wp_kses_post( _x( 'Nights', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

		  $select .= "</select>";

			echo wp_kses( $select, array(
				'select' => array(
						'name' => true,
				),
				'option' => array(
						'value' => true,
						'selected' => true,
				),
			) );
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Choose the duration that describes your business context.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>days</b> to describe duration in days.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>nights</b> to describe duration in nights.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		}

		/**
		 * Render Mybooking Dates context
		 */
		public function field_mybooking_plugin_settings_dates_context_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_renting");
		  $field = "mybooking_plugin_settings_dates_context";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

		  $select = "<select name='mybooking_plugin_settings_renting[$field]'>";
		  $select .= "<option value=''>[";
			$select .= wp_kses_post( _x( 'Choose dates context', 'settings_context', 'mybooking-reservation-engine' ) );
			$select .= "]</option>";

		  if ($value == 'pickup-return') {
		    $select .= "<option value='pickup-return' selected>";
				$select .= wp_kses_post( _x( 'Pickup/Return', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='pickup-return'>";
				$select .= wp_kses_post( _x( 'Pickup/Return', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

			if ($value == 'checkin-checkout') {
		    $select .= "<option value='checkin-checkout' selected>";
				$select .= wp_kses_post( _x( 'Checkin/Checkout', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='checkin-checkout'>";
				$select .= wp_kses_post( _x( 'Checkin/Checkout', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

		  if ($value == 'start-end') {
		    $select .= "<option value='start-end' selected>";
				$select .= wp_kses_post( _x( 'Start/End', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='start-end'>";
				$select .= wp_kses_post( _x( 'Start/End', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

			if ($value == 'arrive-departure') {
		    $select .= "<option value='arrive-departure' selected>";
				$select .= wp_kses_post( _x( 'Arrival/Depature', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='arrive-departure'>";
				$select .= wp_kses_post( _x( 'Arrival/Depature', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

			if ($value == 'departure-entry') {
		    $select .= "<option value='departure-entry' selected>";
				$select .= wp_kses_post( _x( 'Departure/Entry', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='departure-entry'>";
				$select .= wp_kses_post( _x( 'Departure/Entry', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

		  if ($value == 'eta-etd') {
		  	$select .= "<option value='eta-etd' selected>";
				$select .= wp_kses_post( _x( 'Estimated Time of Arrival / Departure', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='eta-etd'>";
				$select .= wp_kses_post( _x( 'Estimated Time of Arrival / Departure', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

		  $select .= "</select>";

			echo wp_kses( $select, array(
				'select' => array(
						'name' => true,
				),
				'option' => array(
						'value' => true,
						'selected' => true,
				),
			) );
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Choose the start/end date that describes your business context.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>pickup/return</b> to describe pickup and return dates.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>checkin/checkout</b> for accommodation or properties.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>start/end</b> to describe start and end period.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo"</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>arrival/departure</b> to describe arrivals an departures', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>departure/entry</b> to describe departures and entries', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>eta/etd</b> to describe estimated arrival and departure times', 'settings_context', 'mybooking-reservation-engine' ) );
			echo"</p>";
		}

		/**
		 * Render Mybooking Not available context
		 */
		public function field_mybooking_plugin_settings_not_available_context_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_renting");
		  $field = "mybooking_plugin_settings_not_available_context";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

		  $select = "<select name='mybooking_plugin_settings_renting[$field]'>";
		  $select .= "<option value=''>[";
			$select .= wp_kses_post( _x( 'Choose not available context', 'settings_context', 'mybooking-reservation-engine' ) );
			$select .= "]</option>";

		  if ($value == 'not-available') {
		    $select .= "<option value='not-available' selected>";
				$select .= wp_kses_post( _x( 'Not available', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='not-available'>";
				$select .= wp_kses_post( _x( 'Not available', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

			if ($value == 'check-by-phone') {
		    $select .= "<option value='check-by-phone' selected>";
				$select .= wp_kses_post( _x( 'Telephone consultation', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='check-by-phone'>";
				$select .= wp_kses_post( _x( 'Telephone consultation', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

			if ($value == 'check-by-email') {
		    $select .= "<option value='check-by-email' selected>";
				$select .= wp_kses_post( _x( 'E-mail consultation', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='check-by-email'>";
				$select .= wp_kses_post( _x( 'E-mail consultation', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

			if ($value == 'enquiry') {
		    $select .= "<option value='enquiry' selected>";
				$select .= wp_kses_post( _x( 'Enquiry', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }
		  else {
		    $select .= "<option value='enquiry'>";
				$select .= wp_kses_post( _x( 'Enquiry', 'settings_context', 'mybooking-reservation-engine' ) );
				$select .= "</option>";
		  }

		  $select .= "</select>";

			echo wp_kses( $select, array(
				'select' => array(
						'name' => true,
				),
				'option' => array(
						'value' => true,
						'selected' => true,
				),
			) );
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Choose the not available message that describes your business context.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>Not available</b> to show not available message.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>Telephone consultation</b> to show Telephone consultation message.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>E-mail consultation</b> to show E-mail consultation message.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Select <b>Enquiry</b> to show Enquiry message.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
			echo "<hr />";
		}


		/**
		 * Render Mybooking Use Products Detail page
		 */
		public function field_mybooking_plugin_settings_use_product_detail_pages_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_renting");
		  $field = "mybooking_plugin_settings_use_product_detail_pages";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

			echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'IMPORTANT: This is basic and experimental functionality', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
			echo "<br />";

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_renting[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_renting[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Use product detail pages.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";

		  echo "<div class=\"description\">";
      echo "<p>";
			echo wp_kses_post( _x( '<b>Do not activate</b> if you have create a custom page for each one of your products with the [mybooking_rent_engine_product] or if you are using the [mybooking_rent_engine_selector] or the Selector widget in your home page.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p>";
			echo wp_kses_post( _x( '<b>Activate</b> it if you are using the [mybooking_rent_engine_products] shortcode to <b>browse the catalog</b> and you want the plugin to automatically create a page for each product.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "</div>";
		}


		/**
		 * Render Mybooking Products URL
		 */
		public function field_mybooking_plugin_settings_products_url_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_renting");
		  $field = "mybooking_plugin_settings_products_url";
		  if (array_key_exists($field, $settings)) {
		    $value = $settings[$field] ? esc_attr( $settings[$field] ) : 'products';
		  }
		  else {
		  	$value = 'products';
		  }
			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_renting[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		  echo "<div class=\"description\">";
		  echo "<p>";
			echo wp_kses_post( _x( 'This is the <b>prefix folder</b> that is added to the product detail page created virtually for any
		  product if <u>Use product detail pages</u> is active.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "</div>";
		  echo "<hr />";
		}

    // == Activities

		/**
		 * Render Mybooking Activities Shopping cart page
		 */
		public function field_mybooking_plugin_settings_activities_shopping_cart_page_callback() {

		  $this->field_mybooking_plugin_activities_settings_page("mybooking_plugin_settings_activities_shopping_cart_page");
			echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with [mybooking_activities_engine_shopping_cart] shortcode.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";

		}

		/**
		 * Render Mybooking Activities order/reservation page
		 */
		public function field_mybooking_plugin_settings_activities_summary_page_callback() {

		  $this->field_mybooking_plugin_activities_settings_page("mybooking_plugin_settings_activities_summary_page");
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with [mybooking_activities_engine_summary] shortcode.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";

		}

		/**
		 * Render Mybooking Activities terms and conditions page
		 */
		public function field_mybooking_plugin_settings_activities_terms_page_callback() {

		  $this->field_mybooking_plugin_activities_settings_page("mybooking_plugin_settings_activities_terms_page");
			echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with the terms and conditions.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";
		  echo "<hr />";

		}

		/**
		 * Render Mybooking Use Activities Detail page
		 */
		public function field_mybooking_plugin_settings_use_activities_detail_pages_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_activities");
		  $field = "mybooking_plugin_settings_use_activities_detail_pages";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_activities[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_activities[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Use detail pages.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";

		  echo "<div class=\"description\">";
      echo "<p>";
			echo wp_kses_post( _x( 'Do not activate if you have create a custom page for each one of your activities with the [mybooking_activities_engine_activity]', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p>";
			echo wp_kses_post( _x( 'Activate it if you are using the [mybooking_activities_engine_activities] shortcode to <b>browse the activities catalog</b> and you want the plugin to automatically create a page for each activity.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "</div>";

		}

		/**
		 * Render Mybooking Activities URL
		 */
		public function field_mybooking_plugin_settings_activities_url_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_activities");
		  $field = "mybooking_plugin_settings_activities_url";
		  if (array_key_exists($field, $settings)) {
		    $value = $settings[$field] ? esc_attr( $settings[$field] ) : 'activities';
		  }
		  else {
		  	$value = 'activities';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_activities[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		  echo "<div class=\"description\">";
			echo "<p>";
			echo wp_kses_post( _x( 'This is the <b>prefix folder</b> that is added to the activity detail page created virtually for any
		  product if <u>Use detail pages</u> is active.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "</div>";

		}

    // == Transfer

		/**
		 * Render Mybooking Transfer Choose vehicle
		 */
		public function field_mybooking_plugin_settings_transfer_choose_vehicle_page_callback() {

		  $this->field_mybooking_plugin_transfer_settings_page("mybooking_plugin_settings_transfer_choose_vehicle_page");
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with [mybooking_transfer_choose_vehicle] shortcode.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";

		}

		/**
		 * Render Mybooking Transfer Checkout page
		 */
		public function field_mybooking_plugin_settings_transfer_checkout_page_callback() {

		  $this->field_mybooking_plugin_transfer_settings_page("mybooking_plugin_settings_transfer_checkout_page");
			echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with [mybooking_transfer_checkout] shortcode.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";

		}

		/**
		 * Render Mybooking Transfer Summary page
		 */
		public function field_mybooking_plugin_settings_transfer_summary_page_callback() {

		  $this->field_mybooking_plugin_transfer_settings_page("mybooking_plugin_settings_transfer_summary_page");
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The page with [mybooking_transfer_summary] shortcode.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";

		}

		/**
		 * Render Mybooking Transfer terms and conditions page
		 */
		public function field_mybooking_plugin_settings_transfer_terms_page_callback() {

		  $this->field_mybooking_plugin_transfer_settings_page("mybooking_plugin_settings_transfer_terms_page");
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'The terms and conditions page', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>.";

		}


    // == Google API Places

		/**
		 * Render Mybooking Google Api Places Api Key
		 */
		public function field_mybooking_plugin_settings_google_api_places_api_key_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_google_api_places");
		  $field = "mybooking_plugin_settings_google_api_places_api_key";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_google_api_places[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);

		}

		/**
		 * Render Mybooking Google Api Places Restrict Country Code
		 */
		public function field_mybooking_plugin_settings_google_api_places_restrict_country_code_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_google_api_places");
		  $field = "mybooking_plugin_settings_google_api_places_restrict_country_code";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_google_api_places[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);

		}

		/**
		 * Render Mybooking Custom CSS
		 */
		public function field_mybooking_plugin_settings_google_api_places_restrict_bounds_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_google_api_places");
		  $field = "mybooking_plugin_settings_google_api_places_restrict_bounds";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_google_api_places[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_google_api_places[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);

		}

		/**
		 * Render Mybooking Google Api Places Bounds SW lat
		 */
		public function field_mybooking_plugin_settings_google_api_places_bounds_sw_lat_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_google_api_places");
		  $field = "mybooking_plugin_settings_google_api_places_bounds_sw_lat";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_google_api_places[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		}

		/**
		 * Render Mybooking Google Api Places Bounds SW lat
		 */
		public function field_mybooking_plugin_settings_google_api_places_bounds_sw_lng_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_google_api_places");
		  $field = "mybooking_plugin_settings_google_api_places_bounds_sw_lng";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_google_api_places[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		}

		/**
		 * Render Mybooking Google Api Places Bounds NE lat
		 */
		public function field_mybooking_plugin_settings_google_api_places_bounds_ne_lat_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_google_api_places");
		  $field = "mybooking_plugin_settings_google_api_places_bounds_ne_lat";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_google_api_places[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		}

		/**
		 * Render Mybooking Google Api Places Bounds NE lat
		 */
		public function field_mybooking_plugin_settings_google_api_places_bounds_ne_lng_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_google_api_places");
		  $field = "mybooking_plugin_settings_google_api_places_bounds_ne_lng";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_google_api_places[%s]" value="%s" class="regular-text" />',
					esc_attr( $field ),
					esc_attr( $value )
			);
		}

		// == Contact Form

    /**
     * Use Google captcha on contact form
     */
    public function field_mybooking_plugin_settings_contact_form_captcha_mode_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_contact_form");
      $field    = "mybooking_plugin_settings_contact_form_captcha_mode";

      // Backwards compatibility: if new field not set but old checkbox was checked → v2
      if ( array_key_exists( $field, $settings ) ) {
        $value = esc_attr( $settings[ $field ] );
      } elseif ( ! empty( $settings['mybooking_plugin_settings_contact_form_use_google_captcha'] ) ) {
        $value = 'v2';
      } else {
        $value = '';
      }

      $options = array(
        ''           => _x( 'None', 'captcha_mode', 'mybooking-reservation-engine' ),
        'v2'         => _x( 'reCAPTCHA V2', 'captcha_mode', 'mybooking-reservation-engine' ),
        'enterprise' => _x( 'reCAPTCHA Enterprise', 'captcha_mode', 'mybooking-reservation-engine' ),
      );

      echo '<select name="' . esc_attr( 'mybooking_plugin_settings_contact_form[' . $field . ']' ) . '" id="mybooking_captcha_mode_select">';
      foreach ( $options as $opt_value => $opt_label ) {
        echo '<option value="' . esc_attr( $opt_value ) . '"' . selected( $value, $opt_value, false ) . '>' . esc_html( $opt_label ) . '</option>';
      }
      echo '</select>';

    }

		/**
		 * Google captcha API KEY for contact form
		 */
		public function field_mybooking_plugin_settings_contact_form_google_captcha_api_key_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_contact_form");
		  $field = "mybooking_plugin_settings_contact_form_google_captcha_api_key";
		  $value = array_key_exists($field, $settings) ? esc_attr( $settings[$field] ) : '';

			echo sprintf(
					'<input type="text" name="mybooking_plugin_settings_contact_form[%s]" value="%s" class="regular-text" id="mybooking_captcha_site_key" />',
					esc_attr( $field ),
					esc_attr( $value )
			);

		}

    /**
     * Include Google captcha JS script
     */
    public function field_mybooking_plugin_settings_contact_form_include_google_captcha_js_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_contact_form");
		  $field = "mybooking_plugin_settings_contact_form_include_google_captcha_js";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_contact_form[%s]" value="" id="mybooking_captcha_include_js_hidden" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_contact_form[%s]" value="1" %s class="regular-text" id="mybooking_captcha_include_js" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);

		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Include Google Captcha JS library.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
 		}

    /**
     * reCAPTCHA Enterprise Cloud API Key
     */
    public function field_mybooking_plugin_settings_contact_form_google_captcha_cloud_api_key_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_contact_form");
      $field = "mybooking_plugin_settings_contact_form_google_captcha_cloud_api_key";
      $value = array_key_exists($field, $settings) ? esc_attr( $settings[$field] ) : '';

      echo sprintf(
        '<input type="text" name="mybooking_plugin_settings_contact_form[%s]" value="%s" class="regular-text" id="mybooking_captcha_cloud_api_key" />',
        esc_attr( $field ),
        esc_attr( $value )
      );
      echo '<p class="description">';
      echo wp_kses_post( _x( 'Google Cloud API Key for server-side reCAPTCHA Enterprise verification.', 'settings_context', 'mybooking-reservation-engine' ) );
      echo '</p>';

    }

    /**
     * reCAPTCHA Enterprise Project ID
     */
    public function field_mybooking_plugin_settings_contact_form_google_captcha_project_id_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_contact_form");
      $field = "mybooking_plugin_settings_contact_form_google_captcha_project_id";
      $value = array_key_exists($field, $settings) ? esc_attr( $settings[$field] ) : '';

      echo sprintf(
        '<input type="text" name="mybooking_plugin_settings_contact_form[%s]" value="%s" class="regular-text" id="mybooking_captcha_project_id" />',
        esc_attr( $field ),
        esc_attr( $value )
      );
      echo '<p class="description">';
      echo wp_kses_post( _x( 'Google Cloud Project ID for reCAPTCHA Enterprise.', 'settings_context', 'mybooking-reservation-engine' ) );
      echo '</p>';

    }

    // == Complements

    /**
     * Render Promo Pop-up complement
     */
    public function field_mybooking_plugin_settings_complements_popup_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_complements");
		  $field = "mybooking_plugin_settings_complements_popup";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_complements[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_complements[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);

		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<b>Activate Promotion Pop-ups</b> Custom Post Type in order to create promotions.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
      echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<small>Pop-up will be shown only in the front page.</small>', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
 		}

    /**
     * Render Testimonials complement
     */
    public function field_mybooking_plugin_settings_complements_testimonials_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_complements");
		  $field = "mybooking_plugin_settings_complements_testimonials";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_complements[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_complements[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);
			
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<b>Activate Testimonials</b> Custom Post Type in order to create a testimonials carousel.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
      echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<small>Create one or more Testimonials under Mybooking menu and use [mybooking_testimonials] to show it on a page or sidebar.</small>', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
 		}

    /**
     * Render Content Slider complement
     */
    public function field_mybooking_plugin_settings_complements_content_slider_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_complements");
		  $field = "mybooking_plugin_settings_complements_content_slider";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_complements[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_complements[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);

		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<b>Activate Content Slider</b> Custom Post Type in order to create a content slider with Gutenberg native editor.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
      echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<small>Create one or more Sliders under Mybooking menu and use [mybooking_content_slider] to show it on a page or post.</small>', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
 		}

    /**
     * Render Product Slider complement
     */
    public function field_mybooking_plugin_settings_complements_product_slider_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_complements");
		  $field = "mybooking_plugin_settings_complements_product_slider";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_complements[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_complements[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);

		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<b>Activate Product Slider</b> Custom Post Type in order to create a content slider to show offers with limited custom fields.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
      echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<small>Create one or more Product Sliders under Mybooking menu and use [mybooking_product_slider] to show it on a page or post.</small>', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
 		}

    /**
     * Render cookies complements
     */
    public function field_mybooking_plugin_settings_complements_cookies_callback() {

      $settings = (array) get_option("mybooking_plugin_settings_complements");
		  $field = "mybooking_plugin_settings_complements_cookies_notice";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_complements[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_complements[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);

		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<b>Activate Cookies Notice</b> in order to create a cookies warning.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
      echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<small>Set the privacy page at WordPress settings to link properly the info button.</small>', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
 		}

    // == CSS

		/**
		 * Render SlickJS
		 */
		public function field_mybooking_plugin_settings_components_js_slickjs_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_css");
		  $field = "mybooking_plugin_settings_components_js_slickjs";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '1';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_css[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_css[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);

		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Include <b>slickJS</b> library. It is <b>required</b> if you are using the testimonials or slider complement.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( '<b>¡Attention!</b> Uncheck if not testimonials or slider are used or if the theme that you are using includes slickJS.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		}


		/**
		 * Render Use Select2
		 */
		public function field_mybooking_plugin_settings_components_js_use_select2_callback() {

		  $settings = (array) get_option("mybooking_plugin_settings_css");
		  $field = "mybooking_plugin_settings_components_js_use_select2";
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
        $value = '';
		  }

			echo sprintf(
					'<input type="hidden" name="mybooking_plugin_settings_css[%s]" value="" />',
					esc_attr( $field )
			);
			echo sprintf(
					'<input type="checkbox" name="mybooking_plugin_settings_css[%s]" value="1" %s class="regular-text" />',
					esc_attr( $field ),
					checked( $value, '1', false ) ? 'checked' : ''
			);
			
		  echo "<p class=\"description\">";
			echo wp_kses_post( _x( 'Use <b>select2</b> library on form selects.', 'settings_context', 'mybooking-reservation-engine' ) );
			echo "</p>";
		}

    // == Checkout Form Builder

    /**
     * Sanitize and normalize the checkout form config JSON submitted from the builder.
     * Decodes the JSON string, normalizes the structure, and returns a PHP array.
     * On failure, returns the default config (never get() — avoids potential recursion
     * if the stored value is also corrupt).
     */
    public function sanitize_checkout_form_config( $input ) {

      // Return the exact old Options API value on every rejected submission.
      // update_option() compares the sanitized value with get_option(); returning
      // that same raw value makes the rejected save a true no-op. The false
      // default is deliberate: it also preserves option *absence* on a legacy
      // installation, instead of creating the Builder default after an error.
      $stored = get_option( MyBookingCheckoutFormConfig::OPTION_KEY, false );

      if ( is_array( $input ) ) {
        $config = $input;
      } else {
        $config = json_decode( $input, true );
      }

      if ( ! is_array( $config ) ) {
        add_settings_error(
          'mybooking_checkout_form_config',
          'invalid_json',
          esc_html_x( 'Invalid checkout form configuration: could not parse the data.', 'checkout_form_builder', 'mybooking-reservation-engine' )
        );
        return $stored;
      }

      $normalized = MyBookingCheckoutFormConfig::normalize( $config );
      if ( $normalized === null ) {
        add_settings_error(
          'mybooking_checkout_form_config',
          'invalid_config',
          esc_html_x( 'Invalid checkout form configuration.', 'checkout_form_builder', 'mybooking-reservation-engine' )
        );
        return $stored;
      }

      // Enforce the same atomic address-pack mutation policy used by the internal
      // Config::save() API so a crafted/stale POST cannot bypass the Builder UI.
      $atomic_validation = MyBookingCheckoutFormConfig::validate_atomic_mutation( $normalized, $stored );
      if ( is_wp_error( $atomic_validation ) ) {
        add_settings_error(
          'mybooking_checkout_form_config',
          'invalid_atomic_group',
          esc_html_x( 'Invalid checkout form configuration.', 'checkout_form_builder', 'mybooking-reservation-engine' )
        );
        return $stored;
      }

      return $normalized;
    }

    // ------------------------

		/**
		 *  Renting settings page
		 */
		private function field_mybooking_plugin_renting_settings_page($field) {

		  $my_pages = array();
		  $pages = get_pages();
		  foreach( $pages as $page ) {
		    $my_pages[$page->ID] = $page->post_title; // $page->post_name
		  }

		  $settings = (array) get_option("mybooking_plugin_settings_renting");
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

		  $select = "<select name='mybooking_plugin_settings_renting[$field]'>";
		  $select .= "<option value=''>[";
			$select .= wp_kses_post( _x( 'Choose page', 'settings_context', 'mybooking-reservation-engine' ) );
			$select .= "]</option>";
		  foreach ($my_pages as $page => $title) {
		     if ($value == $page) {
		        $select .= "<option value='$page' selected>$title</option>";
		     }
		     else {
		        $select .= "<option value='$page'>$title</option>";
		     }
		  }
		  $select .= "</select>";

			echo wp_kses( $select, array(
				'select' => array(
						'name' => true,
				),
				'option' => array(
						'value' => true,
						'selected' => true,
				),
			) );

		}

		/**
		 * Activities settings page
		 */
		private function field_mybooking_plugin_activities_settings_page($field) {

		  $my_pages = array();
		  $pages = get_pages();
		  foreach( $pages as $page ) {
		    $my_pages[$page->ID] = $page->post_title; // $page->post_name
		  }

		  $settings = (array) get_option("mybooking_plugin_settings_activities");
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

		  $select = "<select name='mybooking_plugin_settings_activities[$field]'>";
		  $select .= "<option value=''>[";
			$select .= wp_kses_post( _x( 'Choose page', 'settings_context', 'mybooking-reservation-engine' ) );
			$select .= "]</option>";
		  foreach ($my_pages as $page => $title) {
		     if ($value == $page) {
		        $select .= "<option value='$page' selected>$title</option>";
		     }
		     else {
		        $select .= "<option value='$page'>$title</option>";
		     }
		  }
		  $select .= "</select>";

			echo wp_kses( $select, array(
				'select' => array(
						'name' => true,
				),
				'option' => array(
						'value' => true,
						'selected' => true,
				),
			) );

		}

		/**
		 * Transfer settings page
		 */
		private function field_mybooking_plugin_transfer_settings_page($field) {

		  $my_pages = array();
		  $pages = get_pages();
		  foreach( $pages as $page ) {
		    $my_pages[$page->ID] = $page->post_title; // $page->post_name
		  }

		  $settings = (array) get_option("mybooking_plugin_settings_transfer");
		  if (array_key_exists($field, $settings)) {
		    $value = esc_attr( $settings[$field] );
		  }
		  else {
		  	$value = '';
		  }

		  $select = "<select name='mybooking_plugin_settings_transfer[$field]'>";
		  $select .= "<option value=''>[";
			$select .= wp_kses_post( _x( 'Choose page', 'settings_context', 'mybooking-reservation-engine' ) );
			$select .= "]</option>";
		  foreach ($my_pages as $page => $title) {
		     if ($value == $page) {
		        $select .= "<option value='$page' selected>$title</option>";
		     }
		     else {
		        $select .= "<option value='$page'>$title</option>";
		     }
		  }
		  $select .= "</select>";

			echo wp_kses( $select, array(
				'select' => array(
						'name' => true,
				),
				'option' => array(
						'value' => true,
						'selected' => true,
				),
			) );

		}

  }