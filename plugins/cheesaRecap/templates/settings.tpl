{**
 * plugins/generic/cheesaRecap/templates/settings.tpl
 *
 * Impor data OJS lama (CSV) untuk rekap kontributor.
 *}
<script>
	$(function() {ldelim}
		$('#cheesaRecapSettings').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
		// Muat isi berkas CSV yang dipilih ke dalam textarea.
		$('#oldCsvFile').on('change', function() {ldelim}
			var f = this.files && this.files[0];
			if (!f) return;
			var reader = new FileReader();
			reader.onload = function(e) {ldelim} $('#oldCsv').val(e.target.result); {rdelim};
			reader.readAsText(f);
		{rdelim});
	{rdelim});
</script>

<form class="pkp_form" id="cheesaRecapSettings" method="post" action="{url router=$smarty.const.ROUTE_COMPONENT op="manage" category="generic" plugin=$pluginName verb="settings" save=true}">
	{csrf}
	{fbvFormArea id="cheesaRecapArea"}
		<p>Impor data rekap dari OJS lama (hasil <code>capture-contributors.js</code>). Format CSV, satu baris per orang per tahun. Kolom:</p>
		<p><code>role,name,email,affiliation,country,year,count</code></p>
		<p>Format lama <code>role,name,email,year,count</code> (tanpa afiliasi/negara) juga masih diterima. <code>role</code> = <code>reviewer</code> atau <code>editor</code>. Baris header boleh ada (diabaikan). Email boleh kosong — penggabungan dengan data OJS baru memakai nama. Kosongkan lalu simpan untuk menghapus.</p>

		{fbvFormSection}
			<label for="oldCsvFile"><strong>Impor berkas CSV</strong></label>
			<p><input type="file" id="oldCsvFile" accept=".csv,text/csv" style="margin:.4rem 0;"></p>
			<p style="font-size:.85rem;color:#666;">Pilih berkas <code>contributors-ojs-lama.csv</code>. Isinya otomatis dimuat ke kotak di bawah untuk Anda periksa; klik <strong>Save</strong> untuk menyimpan. Anda juga boleh menempel langsung ke kotak.</p>
			<textarea name="oldCsv" id="oldCsv" rows="10" style="width:100%;box-sizing:border-box;font:inherit;padding:.5rem;">{$oldCsv|escape}</textarea>
		{/fbvFormSection}
	{/fbvFormArea}
	{fbvFormButtons submitText="common.save"}
</form>
