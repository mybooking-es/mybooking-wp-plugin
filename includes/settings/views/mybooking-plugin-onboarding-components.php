<?php
	defined('ABSPATH') or die('Forbidden');
?>

<!-- CONTENT -->
<div class="mb-onboarding-components mb-onboarding-commons">

	<?php if ( isset($onboarding_settings ) ) { ?>
		<h2 class="mb-onboarding-step-title">
			<?php echo esc_html_x( 'Components', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
		</h2>

		<?php if ( (array_key_exists('wc_rent_selector', $onboarding_settings) && $onboarding_settings['wc_rent_selector']) || 
								(array_key_exists('wc_rent_calendar', $onboarding_settings) &&  $onboarding_settings['wc_rent_calendar']) || 
								(array_key_exists('wc_rent_daily_planning', $onboarding_settings) &&  $onboarding_settings['wc_rent_daily_planning']) || 
								(array_key_exists('wc_rent_monthly_planning', $onboarding_settings) &&  $onboarding_settings['wc_rent_monthly_planning']) || 
								(array_key_exists('wc_rent_weekly_planning', $onboarding_settings) &&  $onboarding_settings['wc_rent_weekly_planning']) || 
								(array_key_exists('wc_rent_shift_picker', $onboarding_settings) &&  $onboarding_settings['wc_rent_shift_picker'])  || 
								(array_key_exists('wc_activity_calendar', $onboarding_settings) &&  $onboarding_settings['wc_activity_calendar'])  || 
								(array_key_exists('wc_transfer_selector', $onboarding_settings) &&  $onboarding_settings['wc_transfer_selector']) ) { ?>
			
			<ul class="mb-onboarding-list">

				<!-- RENT SELECTOR -->
				<?php if ( array_key_exists('wc_rent_selector', $onboarding_settings) && $onboarding_settings['wc_rent_selector'] ): ?>
					<li class="mb-onboarding-component-item">
						<?php if ( ! $compact ) : ?>
						<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="selector" 
								src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/selector/horizontal-selector.png' ); ?>" 
								title="<?php echo esc_attr_x( 'Click to zoom', 'onboarding_context', 'mybooking-reservation-engine' ) ?>">
						<?php endif; ?>
						<div class="mb-onboarding-component-item-body">
							<div class="mb-onboarding-component-item-pill">
								<?php echo esc_html_x( 'Renting', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
							</div>
							<div class="mb-onboarding-setup-item-name">
								<strong>
									<?php echo esc_html_x( 'Search engine or selector', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</strong>
								<p>
									<?php echo esc_html_x( 'Copy the code below and paste on your home page to start the reservation process.', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<p>
									<?php if ( ! $compact ) : ?>
										<strong><?php echo esc_html_x( 'Insert this shortcode on your home page:', 'onboarding_context', 'mybooking-reservation-engine' ) ?></strong>
									<?php endif; ?>
									<code class="mb-onboarding-shortcode">[mybooking_rent_engine_selector]</code>
								</p>
							</div>
							<div class="mb-onboarding-setup-item-buttons">
								<?php if ( $compact ) : ?>
									<button type="button" class="button button-secondary mb-onboarding-gallery-btn" data-type="selector">
										<?php echo esc_html_x( 'Show gallery', 'onboarding_context', 'mybooking-reservation-engine' ); ?>
									</button>
								<?php endif; ?>
								<button data-href="[mybooking_rent_engine_selector]" title="<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>" class="button button-primary mb-onboarding-btn-primary mybooking-onboarding-get-shortcode">
									<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</button>
							</div>
							<?php if ( get_page_by_path('home-test') ) : ?>
								<p>
									<a href="<?php echo esc_url( get_permalink(get_page_by_path('home-test')) )?>" target="_blank">
										<?php echo esc_html_x( 'Go to the example test page', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									</a>
								</p>
							<?php endif; ?>
							<?php if ( get_page_by_path('home-test-renting') ) : ?>
								<p>
									<a href="<?php echo esc_url( get_permalink(get_page_by_path('home-test-renting')) )?>" target="_blank">
										<?php echo esc_html_x( 'Go to the rent example test page', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									</a>
								</p>
							<?php endif; ?>
							<?php if ( get_page_by_path('home-test-transfer') ) : ?>
								<p>
									<a href="<?php echo esc_url( get_permalink(get_page_by_path('home-test-transfer')) )?>" target="_blank">
										<?php echo esc_html_x( 'Go to the transfer example test page', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									</a>
								</p>
							<?php endif; ?>
						</div>
					</li>
				<?php endif; ?>

				<!-- RENT CALENDAR -->
				<?php if ( array_key_exists('wc_rent_calendar', $onboarding_settings) && $onboarding_settings['wc_rent_calendar'] ): ?>
					<li class="mb-onboarding-component-item">
						<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="calendar" 
								 src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/calendar/calendar.png' ); ?>">
						<div class="mb-onboarding-component-item-body">
							<div class="mb-onboarding-component-item-pill">
								<?php echo esc_html_x( 'Renting', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
							</div>
							<div class="mb-onboarding-setup-item-name">
								<strong>
									<?php echo esc_html_x( 'Calendar', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</strong>
								<p>
									<?php echo esc_html_x( 'The booking calendar is shown automatically in generated pages when you activate the Detail pages option. In case you don\'t, you must create the product pages and insert calendars manually for each of them.', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<p>
									<strong><?php echo esc_html_x( 'Copy the shortcodes from your Mybooking account.', 'onboarding_context', 'mybooking-reservation-engine' ) ?></strong>
								</p>
								<strong>
									<a class="button action" href="https://help.mybooking.es/article/201-como-obtener-el-shortcode-de-un-componente-para-una-pagina-de-producto" target="_blank">
										<?php echo esc_html_x( 'How to get the calendar codes', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									</a>
								</strong>
							</div>
						</div>
					</li>
				<?php endif; ?>

				<!-- CALENDAR PLANNING -->
				<?php if ( array_key_exists('wc_rent_monthly_planning', $onboarding_settings) && $onboarding_settings['wc_rent_monthly_planning'] ): ?>
					<li class="mb-onboarding-component-item">
						<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="planning-weekly" 
								 src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/planning-weekly/planning-weekly.png' ); ?>">
						<div class="mb-onboarding-component-item-body">
							<div class="mb-onboarding-component-item-pill">
								<?php echo esc_html_x( 'Renting', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
							</div>
							<div class="mb-onboarding-setup-item-name">
								<strong>
									<?php echo esc_html_x( 'Planning by days', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</strong>
								<p>
									<?php echo esc_html_x( 'You can add a schedule that shows availability in a pre-established number of days. This is a purely informative component and can be configured by branch, family and/or product category', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<p>
									<strong><?php echo esc_html_x( 'Paste this code where you want to show the component:', 'onboarding_context', 'mybooking-reservation-engine' ) ?></strong>
									<code class="mb-onboarding-shortcode">[mybooking_rent_engine_planning type=monthly]</code>
								</p>
							</div>
							<div class="mb-onboarding-setup-item-buttons">
								<button data-href="[mybooking_rent_engine_planning type=monthly]" title="<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>" class="button button-primary mb-onboarding-btn-primary mybooking-onboarding-get-shortcode">
									<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</button>
							</div>
						</div>
					</li>
				<?php endif; ?>

				<!-- DAILY PLANNING -->
				<?php if ( array_key_exists('wc_rent_daily_planning', $onboarding_settings) && $onboarding_settings['wc_rent_daily_planning'] ): ?>
					<li class="mb-onboarding-component-item">
						<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="planning-diary"  
								 src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/planning-diary/planning-diary.png' ); ?>">
						<div class="mb-onboarding-component-item-body">
							<div class="mb-onboarding-component-item-pill">
								<?php echo esc_html_x( 'Renting', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
							</div>
							<div class="mb-onboarding-setup-item-name">
								<strong>
									<?php echo esc_html_x( 'Planning by hours', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</strong>
								<p>
									<?php echo esc_html_x( 'You can add a schedule to see the time availability on a selected day. This is a purely informative component and can be configured by branch, family and/or product category', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<p>
									<strong><?php echo esc_html_x( 'Paste this code where you want to show the component:', 'onboarding_context', 'mybooking-reservation-engine' ) ?></strong>
									<code class="mb-onboarding-shortcode">[mybooking_rent_engine_planning type=diary]</code>
								</p>
							</div>
							<div class="mb-onboarding-setup-item-buttons">
								<button data-href="[mybooking_rent_engine_planning type=diary]" title="<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>" class="button button-primary mb-onboarding-btn-primary mybooking-onboarding-get-shortcode">
									<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</button>
							</div>
						</div>
					</li>
				<?php endif; ?>

				<!-- WEEKLY PLANNING -->
				<?php if ( array_key_exists('wc_rent_weekly_planning', $onboarding_settings) && $onboarding_settings['wc_rent_weekly_planning'] ): ?>
					<li class="mb-onboarding-component-item">
						<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="planning-weekly" 
								 src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/planning-weekly/planning-weekly.png' ); ?>">
						<div class="mb-onboarding-component-item-body">
							<div class="mb-onboarding-component-item-pill">
								<?php echo esc_html_x( 'Renting', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
							</div>
							<div class="mb-onboarding-setup-item-name">
								<strong>
									<?php echo esc_html_x( 'Weekly planning', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</strong>
								<p>
									<?php echo esc_html_x( 'You can add a weekly schedule with availability to your product page to start the reservation process', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<p>
									<strong><?php echo esc_html_x( 'Paste this code where you want to show the component:', 'onboarding_context', 'mybooking-reservation-engine' ) ?></strong>
									<code class="mb-onboarding-shortcode">[mybooking_rent_engine_planning type=weekly]</code>
								</p>
							</div>
							<div class="mb-onboarding-setup-item-buttons">
								<button data-href="[mybooking_rent_engine_planning type=weekly]" title="<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>" class="button button-primary mb-onboarding-btn-primary mybooking-onboarding-get-shortcode">
									<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</button>
							</div>
						</div>
					</li>
				<?php endif; ?>

				<!-- SHIFT PICKER -->
				<?php if ( array_key_exists('wc_rent_shift_picker', $onboarding_settings) && $onboarding_settings['wc_rent_shift_picker'] ): ?>
					<li class="mb-onboarding-component-item">
						<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="shift-picker" 
								 src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/shift-picker/shift-picker.png' ); ?>">
						<div class="mb-onboarding-component-item-body">
							<div class="mb-onboarding-component-item-pill">
								<?php echo esc_html_x( 'Renting', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
							</div>
							<div class="mb-onboarding-setup-item-name">
								<strong>
									<?php echo esc_html_x( 'Shift picker', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</strong>
								<p>
									<?php echo esc_html_x( 'You can add a shift selector to start the reservation process. Especially recommended for products or categories with a shift schedule and several units.', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<p>
									<strong><?php echo esc_html_x( 'Paste this code where you want to show the component:', 'onboarding_context', 'mybooking-reservation-engine' ) ?></strong>
									<code class="mb-onboarding-shortcode">[mybooking_rent_engine_shift_picker]</code>
								</p>
							</div>
							<div class="mb-onboarding-setup-item-buttons">
								<button data-href="[mybooking_rent_engine_shift_picker]" title="<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>" class="button button-primary mb-onboarding-btn-primary mybooking-onboarding-get-shortcode">
									<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</button>
							</div>
						</div>
					</li>
				<?php endif; ?>

				<!-- == ACTIVITIES == -->

				<!-- ACTIVITIES CATALOG -->
				<?php if ( $module_activities ): ?>
					<li class="mb-onboarding-component-item">
						<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="catalog" 
								 src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/catalog/catalog.png' ); ?>">
						<div class="mb-onboarding-component-item-body">
							<div class="mb-onboarding-component-item-pill">
								<?php echo esc_html_x( 'Activities', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
							</div>
							<div class="mb-onboarding-setup-item-name">
								<strong>
									<?php echo esc_html_x( 'Activities catalog', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</strong>
								<p>
									<?php echo esc_html_x( 'This component shows a product grid based on your inventory. You can activate buttons and product pages checking Detail pages option on your configuration.', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<p>
									<?php echo esc_html_x( 'Paste this code where you want to show the catalog:', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									<code class="mb-onboarding-shortcode">[mybooking_activities_engine_activities]</code>
								</p>
							</div>
							<div class="mb-onboarding-setup-item-buttons">
								<button data-href="[mybooking_activities_engine_activities]" title="<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>" class="button button-primary mb-onboarding-btn-primary mybooking-onboarding-get-shortcode">
									<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</button>
							</div>
						</div>
					</li>
				<?php endif; ?>

				<!-- ACTIVITIES CALENDAR -->
				<?php if ( array_key_exists('wc_activity_calendar', $onboarding_settings) && $onboarding_settings['wc_activity_calendar'] ): ?>
					<li class="mb-onboarding-component-item">
						<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="calendar" 
								 src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/calendar/calendar.png' ); ?>">
						<div class="mb-onboarding-component-item-body">
							<div class="mb-onboarding-component-item-pill">
								<?php echo esc_html_x( 'Activities', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
							</div>
							<div class="mb-onboarding-setup-item-name">
								<strong>
									<?php echo esc_html_x( 'Calendar', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</strong>
								<p>
									<?php echo esc_html_x( 'The booking calendar is shown automatically when you activate the Detail pages option. In case you don\'t, you must create the product pages and insert calendars manually for each of them.', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<p>
									<?php echo esc_html_x( 'Copy the shortcodes from your Mybooking account.', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</p>
								<strong>
									<a class="button action" href="https://help.mybooking.es/article/201-como-obtener-el-shortcode-de-un-componente-para-una-pagina-de-producto" target="_blank">
										<?php echo esc_html_x( 'How to get the calendar codes', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									</a>
								</strong>
							</div>
						</div>
					</li>
				<?php endif; ?>

				<!-- == TRANSFER == -->

				<!-- TRANSFER SELECTOR -->
				<?php if ( array_key_exists('wc_transfer_selector', $onboarding_settings) && $onboarding_settings['wc_transfer_selector'] ): ?>
					<li class="mb-onboarding-component-item">
							<img class="mb-onboarding-component-item-image mb-onboarding-gallery-btn" data-type="selector" 
									 src="<?php echo esc_url( MYBOOKING_RESERVATION_ENGINE_PLUGIN_URL . 'admin-assets/images/selector/horizontal-selector.png' ); ?>" 
									 title="<?php echo esc_attr_x( 'Click to zoom', 'onboarding_context', 'mybooking-reservation-engine' ) ?>">
							<div class="mb-onboarding-component-item-body">
								<div class="mb-onboarding-component-item-pill">
									<?php echo esc_html_x( 'Transfer', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
								</div>
								<div class="mb-onboarding-setup-item-name">
									<strong>
										<?php echo esc_html_x( 'Dates Selector', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									</strong>
									<p>
										<?php echo esc_html_x( 'Is mandatory you copy the code below and paste on your home page or your booking process won\'t work.', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									</p>
									<p>
										<strong><?php echo esc_html_x( 'Paste this code on your home page:', 'onboarding_context', 'mybooking-reservation-engine' ) ?></strong>
										<code class="mb-onboarding-shortcode">[mybooking_transfer_selector]</code>
									</p>
								</div>
								<div class="mb-onboarding-setup-item-buttons">
									<button data-href="[mybooking_transfer_selector]" title="<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>" class="button button-primary mb-onboarding-btn-primary mybooking-onboarding-get-shortcode">
										<?php echo esc_attr_x( 'Copy shortcode', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
									</button>
								</div>
							</div>
						</li>
				<?php endif; ?>
			</ul>
		<?php } else { ?>
			<?php echo esc_html_x( 'Components could not be recovered for this type of business', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
		<?php } ?>
	<?php } else { ?>
		<?php echo esc_html_x( 'We sorry', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
		<strong>
			<?php echo esc_html_x( 'no component could be recovered', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
		</strong>
		<?php echo esc_html_x( 'Please try again and if an error occurs again, contact', 'onboarding_context', 'mybooking-reservation-engine' ) ?>
		&nbsp;
		<a href="mail:soporte@mybooking.es">
			soporte@mybooking.es
		</a>
	<?php } ?>
</div>
