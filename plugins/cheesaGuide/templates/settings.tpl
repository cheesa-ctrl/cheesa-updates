{**
 * plugins/generic/cheesaGuide/templates/settings.tpl
 *}
<script>
	$(function() {ldelim}
		$('#cheesaGuideSettings').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	{rdelim});
</script>

<form class="pkp_form" id="cheesaGuideSettings" method="post" action="{url router=$smarty.const.ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="settings" save=true}">
	{csrf}
	{fbvFormArea id="cheesaGuideArea"}
		<p>Popup panduan akan muncul saat akun yang terdaftar di bawah login (sekali per sesi login). Berguna untuk <strong>asesor akreditasi</strong>.</p>

		{fbvFormSection}
			<label for="accounts"><strong>Akun sasaran</strong></label>
			<p style="font-size:.85rem;color:#666;">Daftar <em>username</em> atau <em>email</em> akun yang akan melihat popup. Satu per baris (atau pisah dengan koma).</p>
			<textarea name="accounts" id="accounts" rows="4" style="width:100%;box-sizing:border-box;font:inherit;padding:.5rem;" placeholder="asesor1&#10;asesor.ban@contoh.ac.id">{$accounts|escape}</textarea>
		{/fbvFormSection}

		{fbvFormSection}
			<label for="guideTitle"><strong>Judul popup</strong></label>
			<p><input type="text" name="guideTitle" id="guideTitle" value="{$guideTitle|escape}" style="width:100%;box-sizing:border-box;padding:.4rem;font:inherit;" placeholder="Panduan Asesor Akreditasi"></p>
		{/fbvFormSection}

		{fbvFormSection}
			<label for="guideContent"><strong>Isi panduan (boleh HTML)</strong></label>
			<p style="font-size:.85rem;color:#666;">Boleh memakai tag HTML sederhana: &lt;p&gt;, &lt;ul&gt;/&lt;li&gt;, &lt;a href&gt;, &lt;strong&gt;, &lt;br&gt;, &lt;img src&gt;. Kosongkan untuk mematikan popup.</p>
			<textarea name="guideContent" id="guideContent" rows="10" style="width:100%;box-sizing:border-box;font:inherit;padding:.5rem;" placeholder="<p>Selamat datang, Bapak/Ibu Asesor.</p><ul><li>Menu A untuk ...</li><li>Menu B untuk ...</li></ul>">{$guideContent|escape}</textarea>
		{/fbvFormSection}

		{fbvFormSection}
			<label style="font-weight:normal;"><input type="checkbox" name="everyVisit" id="everyVisit" value="1"{if $everyVisit} checked="checked"{/if}> Tampilkan di <strong>setiap halaman</strong> (bukan hanya sekali per login)</label>
		{/fbvFormSection}
	{/fbvFormArea}
	{fbvFormButtons submitText="common.save"}
</form>
