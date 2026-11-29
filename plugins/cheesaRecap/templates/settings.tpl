{**
 * plugins/generic/cheesaRecap/templates/settings.tpl
 *
 * Impor data OJS lama (CSV) untuk rekap kontributor.
 *}
<script>
	$(function() {ldelim}
		$('#cheesaRecapSettings').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	{rdelim});
</script>

<form class="pkp_form" id="cheesaRecapSettings" method="post" action="{url router=$smarty.const.ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="settings" save=true}">
	{csrf}
	{fbvFormArea id="cheesaRecapArea"}
		<p>Tempel data rekap dari OJS lama dalam format CSV, satu baris per orang per tahun, dengan kolom:</p>
		<p><code>role,name,email,year,count</code></p>
		<p>Contoh:</p>
		<pre>role,name,email,year,count
reviewer,Prof. Dr. Buhani,buhani@example.ac.id,2023,4
editor,Mohammad Arfi Setiawan,marfis@example.ac.id,2023,12</pre>
		<p><code>role</code> = <code>reviewer</code> atau <code>editor</code>. Baris header boleh disertakan (akan diabaikan). Data digabung dengan data OJS baru berdasarkan email (atau nama bila email kosong). Kosongkan lalu simpan untuk menghapus.</p>
		{fbvFormSection title="Data OJS lama (CSV)" for="oldCsv"}
			{fbvElement type="textarea" id="oldCsv" name="oldCsv" value=$oldCsv rows=12}
		{/fbvFormSection}
	{/fbvFormArea}
	{fbvFormButtons submitText="common.save"}
</form>
