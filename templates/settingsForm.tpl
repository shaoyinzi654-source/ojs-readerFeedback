{**
 * templates/settingsForm.tpl
 *
 * Copyright (c) 2026 Bugles (shaoyinzi654-source)
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * Settings form for the readerFeedback plugin.
 *}
<script>
	$(function() {ldelim}
		$('#readerFeedbackSettingsForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	{rdelim});
</script>

<form class="pkp_form" id="readerFeedbackSettingsForm" method="post" action="{url router=PKP\core\PKPApplication::ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="settings" save=true}">
	{csrf}
	{include file="controllers/notification/inPlaceNotification.tpl" notificationId="readerFeedbackSettingsFormNotification"}

	<div id="description">{translate key="plugins.generic.readerFeedback.manager.settings.description"}</div>

	{fbvFormArea id="readerFeedbackSettingsFormArea"}
		{fbvElement type="checkbox" id="require_login" value=1 checked=$require_login label="plugins.generic.readerFeedback.manager.settings.require_login"}
		{fbvElement type="text" id="max_length" value=$max_length label="plugins.generic.readerFeedback.manager.settings.max_length" size=$fbvStyles.size.MEDIUM}
		{fbvElement type="text" id="button_label" value=$button_label label="plugins.generic.readerFeedback.manager.settings.button_label" size=$fbvStyles.size.MEDIUM}
	{/fbvFormArea}

	{fbvFormButtons}

	<p><span class="formRequired">{translate key="common.requiredField"}</span></p>
</form>
