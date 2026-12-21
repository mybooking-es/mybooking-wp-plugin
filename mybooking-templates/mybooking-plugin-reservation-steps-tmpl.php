<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php
/**
 *   MYBOOKING ENGINE - RESERVATION STEPS TEMPLATE
 *   ---------------------------------------------------------------------------
 * 
 *   The Template for showing the steps of the reservation process
 * 
 *   This template can be overridden by copying it to your
 *   theme/mybooking-templates/mybooking-plugin-reservation-steps-tmpl.php
 *
 *   @phpcs:disable PHPCompatibility.Miscellaneous.RemovedAlternativePHPTags.MaybeASPOpenTagFound
 *   @phpcs:disable Generic.PHP.DisallowAlternativePHPTags.MaybeASPOpenTagFound
 *   @phpcs:disable Generic.PHP.DisallowAlternativePHPTags.MaybeASPShortOpenTagFound
 */
?>
<script type="text/tmpl" id="script_reservation_steps">

    <div class="mb-row-flex">
        <div class="mb-col-md-12 mb-col-lg-12">
          <% if (booking.engine_sign_contract && !(typeof journey !== 'undefined' && journey)) { %>
            <%/* With the journey the steps explain themselves (mybooking E73-F04) */%>
            <h4 class="mb--txt-fw_light"><?php echo esc_html_x( 'Please follow the steps and complete the booking process.', 'renting_my_reservation', 'mybooking-reservation-engine') ?></h4>
            <h6 class="mb--txt-fw_light"><?php echo esc_html_x( 'By providing the necessary information, we will ensure everything is ready for the delivery day.', 'renting_my_reservation', 'mybooking-reservation-engine') ?></h6>
          <% } %>
          <% if (typeof journey !== 'undefined' && journey && journey.phases) { %>
            <%
              /* mybooking E73-F02: the customer journey (newer engine and server). The server gives the texts and
                 the status of every step; here only where each row opens and how it looks. */
              var journeyTargets = {
                data: '#reservation_customer_container',
                documents: booking.engine_upload_documentation ? '#documents_upload_container' : null,
                signature: booking.engine_sign_contract ? '#contract_signature_container' : null,
                payment: (sales_process && sales_process.can_pay) ? '#payment_view' : null,
                deposit: (deposit_process && deposit_process.can_receive_deposit && !booking.deposit_received) ? '#deposit_view' : null
              };
              var journeyIcons = { done: '&#10003;', in_review: '&hellip;', pending: '&bull;', now: '&rarr;',
                                   rejected: '!', locked: '&ndash;', office: '&#9675;',
                                   closed: '&times;' };
              /* Folded, only the phase of now (or the first one not done); the rest with "see all the steps" */
              var journeyFocusPhase = journey.current_phase;
              if (!journeyFocusPhase) {
                var notDonePhase = journey.phases.filter(function(phase) { return phase.status !== 'done'; })[0];
                journeyFocusPhase = notDonePhase ? notDonePhase.code : null;
              }
              var journeyHasMore = journey.phases.length > 1;
              /* mybooking E73-F04: the progress bar, one segment per phase; "Step 2 of 5" on small screens */
              var journeyFocusIndex = 0;
              journey.phases.forEach(function(phase, index) { if (phase.code === journeyFocusPhase) { journeyFocusIndex = index; } });
              var journeyProgressLabel = '<?php echo esc_js( _x( 'Step %1$s of %2$s', 'renting_my_reservation', 'mybooking-reservation-engine' ) ) ?>'
                                           .replace('%1$s', journeyFocusIndex + 1).replace('%2$s', journey.phases.length);
            %>
            <% if (journey.notice) { %>
              <div class="mb-alert <%= journey.notice.level === 'warning' ? 'warning' : 'info' %> mb--journey-notice">
                <strong><%= configuration.escapeHtml(journey.notice.title) %></strong>
                <%= configuration.escapeHtml(journey.notice.text) %>
              </div>
            <% } %>
            <% if (journeyHasMore) { %>
              <div class="mb--journey-progress">
                <ol class="mb--journey-progress-phases">
                  <% journey.phases.forEach(function(phase) { %>
                    <li class="mb--journey-progress-phase mb--journey-progress-<%= phase.status %>">
                      <span class="mb--journey-progress-bar" aria-hidden="true"></span>
                      <span class="mb--journey-progress-title"><%= configuration.escapeHtml(phase.title) %></span>
                    </li>
                  <% }); %>
                </ol>
                <span class="mb--journey-progress-label"><%= configuration.escapeHtml(journeyProgressLabel) %></span>
              </div>
            <% } %>
            <% if (journey.phases.length > 0) { %>
            <div class="mb--journey mb--steps-wrapper <% if (typeof journeyExpanded !== 'undefined' && journeyExpanded) { %>mb--journey-expanded<% } %>">
              <% journey.phases.forEach(function(phase) { %>
                <% var phaseSteps = phase.steps.filter(function(step) { return step.status !== 'not_applicable'; }); %>
                <% var phaseHasActions = phaseSteps.some(function(step) { return !!step.action; }); %>
                <% if (phaseSteps.length > 0) { %>
                  <%/* Unfolded: the phase of now and every phase with something that can be done (the payment too) */%>
                  <div class="mb--journey-phase <% if (phase.code !== journeyFocusPhase && !phaseHasActions) { %>mb--journey-phase-folded<% } %>">
                    <div class="mb--journey-phase-header">
                      <span><%= configuration.escapeHtml(phase.title) %></span>
                      <% if (phase.when) { %><span class="mb--journey-phase-when"><%= configuration.escapeHtml(phase.when) %></span><% } %>
                    </div>
                    <% phaseSteps.forEach(function(step) { %>
                      <% var look = (step.current && step.status !== 'rejected') ? 'now' : step.status; %>
                      <% var target = (step.status !== 'locked' && !step.action) ? journeyTargets[step.code] : null; %>
                      <% var stepAction = (step.action && journeyTargets[step.code]) ? step.action : null; %>
                      <div class="mb--step mb--journey-step mb--journey-step-<%= look %>">
                        <% if (target) { %><a href="<%= target %>"><% } else { %><div class="mb--journey-row"><% } %>
                          <span class="mb--journey-dot" aria-hidden="true"><%= journeyIcons[look] || '' %></span>
                          <span class="mb--journey-text">
                            <span class="mb--journey-title"><%= configuration.escapeHtml(step.title) %></span>
                            <span class="mb--journey-note"><%= configuration.escapeHtml(step.description || '') %></span>
                            <% if (step.rejection_reason) { %>
                              <span class="mb--journey-note mb--journey-reason"><%= configuration.escapeHtml(step.rejection_reason) %></span>
                            <% } %>
                            <% if (stepAction) { %>
                              <%/* mybooking E73-F04: what can be done, below its text (the payments too, always open) */%>
                              <button type="button" class="mb--journey-action" data-step="<%= step.code %>"><%= configuration.escapeHtml(stepAction.label) %><% if (typeof stepAction.amount !== 'undefined' && stepAction.amount !== null) { %> &middot; <%= configuration.formatCurrency(stepAction.amount) %><% } %> &rarr;</button>
                            <% } %>
                          </span>
                          <span class="mb--journey-badge"><%= configuration.escapeHtml(step.status_label || '') %></span>
                        <% if (target) { %></a><% } else { %></div><% } %>
                      </div>
                    <% }); %>
                  </div>
                <% } %>
              <% }); %>
              <% if (journeyHasMore) { %>
                <button type="button" class="mb--journey-toggle">
                  <span class="mb--journey-toggle-more"><?php echo esc_html_x( 'See all the steps', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?></span>
                  <span class="mb--journey-toggle-less"><?php echo esc_html_x( 'See only what is next', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?></span>
                </button>
              <% } %>
            </div>
            <% } %>
          <% } else { %>
          <ul class="mb--steps-wrapper">
            <li class="mb--step <% if (!booking.required_data_completed) { %>mb--active<% } else { %>mb--completed<% } %>">
              <a href="#reservation_customer_container">
              <% if (booking.engine_sign_contract) { %><span class="mb--step-number">1</span><% } %>
                <span class="mb--step-text"><?php echo esc_html_x( 'Complete data', 'renting_my_reservation', 'mybooking-reservation-engine') ?></span>
              </a>
            </li>
            <% if (booking.engine_upload_documentation) { %>
              <li class="mb--step <% if (booking.can_edit_online && booking.required_data_completed && !booking.customer_documents_uploaded) { %>mb--active<% } else if (booking.customer_documents_uploaded) { %>mb--completed<% } else { %>mb--disabled<% } %>">
                <a href="#documents_upload_container">
                  <span class="mb--step-number">2</span>
                  <span class="mb--step-text"><?php echo esc_html_x( 'Upload documentation', 'renting_my_reservation', 'mybooking-reservation-engine') ?></span>
                </a>
              </li>
            <% } %>
            <% if (booking.engine_sign_contract) { %>   
              <li class="mb--step <% if (booking.can_edit_online && booking.required_data_completed && (booking.customer_documents_uploaded || !booking.engine_upload_documentation) && !booking.contract_signed) { %>mb--active<% } else if (booking.contract_signed) { %>mb--completed<% } else { %>mb--disabled<% } %>">
                <a href="#contract_signature_container">
                  <% if (booking.engine_upload_documentation) { %>
                    <span class="mb--step-number">3</span>
                  <% } else { %>
                    <span class="mb--step-number">2</span>
                  <% } %>
                  <span class="mb--step-text"><?php echo esc_html_x( 'Firm contract', 'renting_my_reservation', 'mybooking-reservation-engine') ?></span>
                </a>
              </li>
            <% } %>
            <% if (sales_process && sales_process.can_pay) { %>
              <li class="mb--step">
                <a href="#payment_view"  id="btn_payment_detail">
                  <span class="mb--step-number"><span class="dashicons dashicons-money"></span></span>
                  <span class="mb--step-text">
                    <% if (booking.status === 'pending_confirmation' && 
                           booking.total_paid == 0 && 
                           sales_process.can_pay_deposit) { %>
                      <?php echo esc_html_x( 'Pay deposit', 'renting_my_reservation', 'mybooking-reservation-engine') ?> 
                    <% } else if (booking.status !== 'pending_confirmation' &&
                                  booking.total_paid > 0) { %>    
                      <?php echo esc_html_x( 'Prepay the rest', 'renting_my_reservation', 'mybooking-reservation-engine') ?>               
                    <% } else { %>
                      <?php echo esc_html_x( 'Pay now', 'renting_my_reservation', 'mybooking-reservation-engine') ?>
                    <% } %>
                  </span>
                </a>
              </li>
            <% } %>
            <% if (deposit_process && deposit_process.can_receive_deposit && !booking.deposit_received) { %>
              <li class="mb--step">
                <a href="#deposit_view" id="btn_deposit_detail">
                  <span class="mb--step-number"><span class="dashicons dashicons-money-alt"></span></span>
                  <span class="mb--step-text"><?php echo esc_html_x( 'Security deposit', 'renting_my_reservation', 'mybooking-reservation-engine') ?></span>
                </a>
              </li>
            <% } %>
          </ul>
          <% } %>
        </div>
    </div>
</script>