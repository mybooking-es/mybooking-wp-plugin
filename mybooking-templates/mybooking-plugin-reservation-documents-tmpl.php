<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/**
 *   MYBOOKING ENGINE - RESERVATION DOCUMENTS UPLOAD TEMPLATE
 *   ---------------------------------------------------------------------------
 * 
 *   The Template for showing the documents upload step in the reservation process
 * 
 *   This template can be overridden by copying it to your
 *   theme/mybooking-templates/mybooking-plugin-reservation-documents-tmpl.php
 *
 *   @phpcs:disable PHPCompatibility.Miscellaneous.RemovedAlternativePHPTags.MaybeASPOpenTagFound
 *   @phpcs:disable Generic.PHP.DisallowAlternativePHPTags.MaybeASPOpenTagFound
 *   @phpcs:disable Generic.PHP.DisallowAlternativePHPTags.MaybeASPShortOpenTagFound
 */
?>
<script type="text/tmpl" id="script_documents_upload">
	<% if (booking.engine_upload_documentation) { %>
		<%
		  /* mybooking E73-F02: with the customer journey, the status of the documents (in review, rejected with
		     the reason, received). Without it, uploaded or not, as before. */
		  var documentsStep = (typeof journeySteps !== 'undefined' && journeySteps) ? journeySteps['documents'] : null;
		  var documentsUploadable = documentsStep ? (documentsStep.status === 'pending' || documentsStep.status === 'rejected')
		                                          : !booking.customer_documents_uploaded;
		  /* The embedded page has its own title */
		  var documentsEmbedded = documentsStep && documentsUploadable && documentsStep.action && documentsStep.action.url;
		%>
		<% if (!documentsEmbedded) { %>
		<h3>
			<% if (typeof journey === 'undefined' || !journey) { %><div class="badge">2</div><% } %> <?php echo esc_html_x( 'Upload documentation', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
		</h3>
		<br />
		<% } %>
		<%/* The reason, only without the embedded page (it already shows it) */%>
		<% if (documentsStep && documentsStep.status === 'rejected' && !(documentsStep.action && documentsStep.action.url)) { %>
			<div class="mb-alert danger mb--journey-rejected">
				<%= configuration.escapeHtml(documentsStep.description) %>
				<% if (documentsStep.rejection_reason) { %>
					<br /><strong><%= configuration.escapeHtml(documentsStep.rejection_reason) %></strong>
				<% } %>
			</div>
		<% } %>
		<% if (documentsStep && documentsUploadable && documentsStep.action && documentsStep.action.url) { %>
			<%/* With the journey, the documents page of the platform inside (the engine creates the iframe) */%>
			<div class="mb--embedded-page" data-mb-embedded-src="<%= configuration.escapeHtml(documentsStep.action.url) %>"
			     data-mb-embedded-title="<%= configuration.escapeHtml(documentsStep.action.label) %>"></div>
		<% } else if (documentsStep && !documentsUploadable) { %>
			<div class="mb--journey-status mb--journey-step-<%= documentsStep.status %>">
				<span class="mb--journey-status-dot"><% if (documentsStep.status === 'done') { %>&#10003;<% } else if (documentsStep.status === 'in_review') { %>&hellip;<% } else { %>&ndash;<% } %></span>
				<span class="mb--journey-status-text">
					<strong><%= configuration.escapeHtml(documentsStep.title) %></strong>
					<span><%= configuration.escapeHtml(documentsStep.description) %></span>
				</span>
			</div>
		<% } else if (documentsUploadable) { %>
			<h5>
				<?php echo esc_html_x( 'Before signing the contract we need you to upload the documentation', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
			</h5>
			<br />
			<% if (typeof booking.documentation_url !== 'undefined' && booking.documentation_url && booking.documentation_url != '') { %>
				<h6>
					<?php echo esc_html_x( 'Use the secure link to upload documentation', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
				</h6>
				<hr />
				<small class="mb--txt-center">
					<?php echo esc_html_x( 'Remember to reload the page after uploading the documentation to continue with the process.', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
				</small>
				<button id="js_mb_upload_documentation_link" class="mb-button block">
					<?php echo esc_html_x( 'Upload documentation', 'renting_my_reservation', 'mybooking-reservation-engine') ?>
				</button>
				<% } else { %>
					<div class="mb-alert warning">
						<?php echo esc_html_x( 'Documentation upload is not available', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
					</div>
			<% } %>
		<% } else { %>
			<h5>
				<?php echo esc_html_x( 'Documention has been uploaded successfully', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
			</h5>
		<% } %>
	<% } else { %>
		<div class="mb-alert warning">
			<?php echo esc_html_x( 'This step is not available for this reservation', 'renting_my_reservation', 'mybooking-reservation-engine' ) ?>
		</div>
	<% } %>
</script>