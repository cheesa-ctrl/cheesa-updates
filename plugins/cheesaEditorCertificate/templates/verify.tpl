{**
 * plugins/generic/cheesaEditorCertificate/templates/verify.tpl
 * Halaman verifikasi publik — ditampilkan di dalam tema jurnal (frontend).
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated="Verify Editor Certificate"}

<div class="page page_verify_editor">
	<div class="container">
		<h1>Verify Editor Certificate</h1>
		<p>Enter the code printed on an editor's Surat Tugas / Certificate to check that it is authentic.</p>

		{if $ecSubmitted}
			{if $ecResult}
				<div class="cec-result cec-ok">
					<h2>&#10003; This document is valid</h2>
					<table class="cec-table">
						<tr><td class="cec-k">Document type</td><td>{$ecResult.docType|escape}</td></tr>
						<tr><td class="cec-k">Certificate code</td><td>{$ecCode|escape}</td></tr>
						<tr><td class="cec-k">Number</td><td>{$ecResult.no|escape}</td></tr>
						<tr><td class="cec-k">Name</td><td><strong>{$ecResult.name|escape}</strong></td></tr>
						<tr><td class="cec-k">Affiliation</td><td>{$ecResult.instansi|escape}</td></tr>
						<tr><td class="cec-k">Role</td><td>{$ecResult.role|escape}</td></tr>
						<tr><td class="cec-k">Journal</td><td>{$ecJournal|escape}</td></tr>
						<tr><td class="cec-k">Article</td><td>{$ecResult.title|escape}</td></tr>
						<tr><td class="cec-k">Date</td><td>{$ecResult.date|escape}</td></tr>
					</table>
				</div>
			{else}
				<div class="cec-result cec-no">
					<h2>&#10007; Not found</h2>
					<p>The code <strong>{$ecCode|escape}</strong> does not match any document in this journal. Please check the code.</p>
				</div>
			{/if}
		{/if}

		<form method="get" action="{$ecVerifyUrl|escape}" id="cecVerifyForm">
			<div class="cec-field">
				<label for="code">Certificate code</label>
				<input type="text" id="code" name="code" value="{$ecCode|escape}" class="form-control" size="24" placeholder="EC-{$ecYear}-XXXX-XXXX-XXXX" autocomplete="off" style="text-transform:uppercase;max-width:360px;letter-spacing:.5px">
			</div>
			<div class="cec-field">
				<label for="cecCaptcha">Security question: how much is {$ecCapA} + {$ecCapB}?</label>
				<input type="text" id="cecCaptcha" class="form-control" inputmode="numeric" autocomplete="off" data-sum="{$ecCapSum}" style="max-width:120px">
			</div>
			<button type="submit" class="btn btn-primary">Verify</button>
		</form>
	</div>
</div>

{literal}
<style>
	.page_verify_editor .container { max-width: 760px; }
	.page_verify_editor h1 { margin-bottom: .3em; }
	.cec-field { margin: 0 0 16px; }
	.cec-field label { display: block; font-weight: 700; margin: 0 0 6px; }
	.cec-field .form-control { max-width: 460px; }
	.cec-result { border-radius: 8px; padding: 18px 20px; margin: 18px 0 24px; }
	.cec-result h2 { margin: 0 0 12px; font-size: 20px; }
	.cec-ok { background: #ecf8f1; border: 1px solid #b9e4cb; }
	.cec-ok h2 { color: #1f8a4c; }
	.cec-no { background: #fdecec; border: 1px solid #f3c0c0; }
	.cec-no h2 { color: #c62828; }
	.cec-table { width: 100%; border-collapse: collapse; }
	.cec-table td { padding: 6px 0; vertical-align: top; border-bottom: 1px solid rgba(0,0,0,.06); }
	.cec-table td.cec-k { width: 160px; color: #5e6580; }
</style>
<script>
(function(){
	var f = document.getElementById('cecVerifyForm'); if (!f) return;
	f.addEventListener('submit', function(e){
		var cap = document.getElementById('cecCaptcha');
		var code = document.getElementById('code');
		if (code) code.value = code.value.trim().toUpperCase();
		if (cap && parseInt(cap.value, 10) !== parseInt(cap.getAttribute('data-sum'), 10)) {
			e.preventDefault();
			alert('Security answer is incorrect. Please try again.');
			cap.focus();
		}
	});
})();
</script>
{/literal}

{include file="frontend/components/footer.tpl"}
