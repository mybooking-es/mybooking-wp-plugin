<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/**
 *   MYBOOKING ENGINE - RESERVATION CONTRACT SIGNATURE TEMPLATE
 *   ---------------------------------------------------------------------------
 * 
 *   The Template for showing the contract signature step in the reservation process
 * 
 *   This template can be overridden by copying it to your
 *   theme/mybooking-templates/mybooking-plugin-reservation-contract-signature-tmpl.php
 *
 *   @phpcs:disable PHPCompatibility.Miscellaneous.RemovedAlternativePHPTags.MaybeASPOpenTagFound
 *   @phpcs:disable Generic.PHP.DisallowAlternativePHPTags.MaybeASPOpenTagFound
 *   @phpcs:disable Generic.PHP.DisallowAlternativePHPTags.MaybeASPShortOpenTagFound
 */
?>
<script type="text/tmpl" id="script_contract_signature">
	<% if (booking.engine_sign_contract) { %>
		<%
		  /* mybooking E73-F02: with the customer journey, the signature waits for the data and the documents
		     (locked) or is signed at the office. Without it, as before. */
		  var signatureStep = (typeof journeySteps !== 'undefined' && journeySteps) ? journeySteps['signature'] : null;
		  var signatureWaiting = signatureStep && signatureStep.status !== 'pending' && signatureStep.status !== 'done';
		  /* The embedded page has its own title */
		  var signatureEmbedded = signatureStep && signatureStep.status === 'pending' && signatureStep.action && signatureStep.action.url;
		%>
		<% if (!signatureEmbedded) { %>
		<h3>
		  <% if (typeof journey !== 'undefined' && journey) { %>
		    <%/* mybooking E73-F02: with the journey, no step numbers */%>
		  <% } else if (booking.engine_upload_documentation) { %>
		    <div class="badge">3</div> 
			<% } else { %>
			  <div class="badge">2</div> 
		  <% } %>
			<?php echo esc_html_x( 'Sign contract', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
		</h3>
		<br />
		<% } %>
		<% if (signatureEmbedded) { %>
			<%/* mybooking E73: with the journey, the signature page of the platform inside (the engine creates the iframe) */%>
			<div class="mb--embedded-page" data-mb-embedded-src="<%= configuration.escapeHtml(signatureStep.action.url) %>"
			     data-mb-embedded-title="<%= configuration.escapeHtml(signatureStep.action.label) %>"></div>
		<% } else if (signatureWaiting) { %>
			<div class="mb--journey-status mb--journey-step-<%= signatureStep.status %>">
				<span class="mb--journey-status-dot"><% if (signatureStep.status === 'done') { %>&#10003;<% } else if (signatureStep.status === 'in_review') { %>&hellip;<% } else { %>&ndash;<% } %></span>
				<span class="mb--journey-status-text">
					<strong><%= configuration.escapeHtml(signatureStep.title) %></strong>
					<span><%= configuration.escapeHtml(signatureStep.description) %></span>
				</span>
			</div>
		<% } else if (!booking.contract_signed) { %>
			<h5>
				<?php echo esc_html_x( 'Please, sign the contract to finish the process', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
			</h5>
			<br />
			<% if (typeof booking.electronic_signature_url !== 'undefined' && booking.electronic_signature_url && booking.electronic_signature_url != '') { %>
				<h6>
					<?php echo esc_html_x( 'Use the secure link to sign the contract', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
				</h6>
				<hr />
				<small class="mb--txt-center">
					<?php echo esc_html_x( 'Remember to reload the page after signing the contract to download it.', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
				</small>
				<button id="js_mb_electronic_signature_link" class="mb-button block">
					<?php echo esc_html_x( 'Sign contract', 'renting_my_reservation', 'mybooking-reservation-engine') ?>
				</button>
			<% } %>
		<% } else { %>
			<?php /* mybooking E73-F04: the signed contract as a document card (same texts as before) */ ?>
			<% var signedContractUrl = (typeof booking.signed_contract_url !== 'undefined' && booking.signed_contract_url && booking.signed_contract_url != '') ? booking.signed_contract_url : null; %>
			<div class="mb--signed-contract">
				<span class="mb--signed-contract-icon" aria-hidden="true">&#10003;</span>
				<span class="mb--signed-contract-text">
					<strong><?php echo esc_html_x( 'The contract has been signed successfully', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?></strong>
					<% if (signedContractUrl) { %>
						<span><?php echo esc_html_x( 'Use the link to download the contract', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?></span>
					<% } %>
				</span>
				<% if (signedContractUrl) { %>
					<a href="<%= signedContractUrl %>" target="_blank" rel="noopener" class="mb--signed-contract-download">
						<span aria-hidden="true">&#8595;</span>
						<?php echo esc_html_x( 'Download signed contract', 'renting_my_reservation', 'mybooking-reservation-engine') ?>
					</a>
				<% } %>
			</div>
		<% } %>
	<% } else { %>
		<div class="mb-alert warning">
			<?php echo esc_html_x( 'This step is not available for this reservation', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
		</div>
	<% } %>
</script>