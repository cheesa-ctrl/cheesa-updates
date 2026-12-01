{**
 * plugins/generic/cheesaEditorCertificate/templates/doc.tpl
 * Dokumen siap cetak: SURAT TUGAS (negara ID) / CERTIFICATE (non-ID).
 *}
<!DOCTYPE html>
<html lang="{if $docIsID}id{else}en{/if}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{if $docIsID}Surat Tugas{else}Certificate{/if} {$docNo|escape}</title>
{literal}
<style>
	@page { size: A4; margin: 18mm 20mm; }
	* { box-sizing: border-box; }
	html, body { margin: 0; }
	body { background: #e9ecf3; font-family: "Times New Roman", Georgia, serif; color: #111; }
	.toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #030271; }
	.toolbar button, .toolbar a { font: 600 13px "Noto Sans", system-ui, sans-serif; padding: 8px 16px; border-radius: 8px; border: 0; background: #ed991f; color: #fff; cursor: pointer; text-decoration: none; }
	.toolbar a.sec { background: #fff; color: #030271; }
	.sheet { background: #fff; width: 210mm; min-height: 297mm; margin: 16px auto; padding: 18mm 20mm; box-shadow: 0 4px 20px rgba(0,0,0,.15); }
	.kop { display: flex; align-items: center; gap: 14px; }
	.kop img { height: 70px; width: auto; }
	.kop .lines { flex: 1; text-align: center; line-height: 1.3; }
	.kop .lines div { font-size: 13px; }
	.kop .lines .big { font-weight: 700; font-size: 13.5px; }
	.kop .lines .sm { font-size: 11px; }
	.rule { height: 3px; background: #1a2a6c; margin: 8px 0 22px; }
	.title { text-align: center; margin: 8px 0 24px; }
	.title h1 { font-size: 16px; font-weight: 700; text-decoration: underline; margin: 0; letter-spacing: .5px; }
	.title .no { font-size: 14px; margin-top: 2px; }
	.body { font-size: 14px; line-height: 1.6; }
	.body p { margin: 0 0 14px; }
	table.kv { border-collapse: collapse; margin: 2px 0 2px 28px; }
	table.kv td { padding: 2px 0; font-size: 14px; vertical-align: top; }
	table.kv td.k { width: 120px; } table.kv td.s { width: 16px; }
	.strong { font-weight: 700; }
	.sign { margin-top: 36px; display: flex; justify-content: flex-end; }
	.sign .in { text-align: center; min-width: 260px; }
	.sign .in .ttd { height: 80px; display: flex; align-items: center; justify-content: center; }
	.sign .in .ttd img { max-height: 80px; }
	.sign .in .nm { font-weight: 700; text-decoration: underline; }
	.sheet.cert { border: 3px solid #1a2a6c; outline: 1px solid #ed991f; outline-offset: -8px; }
	.cert-title { text-align: center; font-size: 30px; font-weight: 700; letter-spacing: 3px; color: #1a2a6c; margin: 26px 0 2px; }
	.cert-no { text-align: center; font-size: 13px; color: #555; margin-bottom: 30px; }
	.cert-body { text-align: center; }
	.cert-body .intro { font-size: 15px; color: #444; margin: 0 0 8px; }
	.cert-body .recip { font-size: 30px; font-weight: 700; color: #111; margin: 6px 0 2px; font-family: Georgia, "Times New Roman", serif; }
	.cert-body .aff { font-size: 14px; color: #444; margin-bottom: 22px; }
	.cert-body .cite { font-size: 15px; line-height: 1.7; max-width: 560px; margin: 0 auto 10px; }
	.cert-body .arttitle { font-style: italic; font-weight: 700; font-size: 16px; max-width: 580px; margin: 0 auto 8px; }
	.cert-body .injournal { font-size: 15px; margin: 0 0 6px; }
	.sheet.cert .sign { justify-content: center; margin-top: 40px; }
	.verify { margin-top: 30px; padding-top: 8px; border-top: 1px solid #ddd; font-size: 10.5px; color: #777; font-family: "Noto Sans", system-ui, sans-serif; text-align: center; }
	@media print { body { background: #fff; } .toolbar { display: none; } .sheet { box-shadow: none; margin: 0; width: auto; min-height: auto; padding: 0; } .sheet.cert { padding: 0; } .sheet.cert .frame { min-height: auto; } }
</style>
{/literal}
</head>
<body>
<div class="toolbar">
	<button type="button" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
	<a class="sec" href="{$docBackUrl|escape}">← Kembali</a>
</div>

<div class="sheet {if !$docIsID}cert{/if}">
	<div class="kop">
		{if $ecLogoUrl}<img src="{$ecLogoUrl|escape}" alt="Logo">{/if}
		<div class="lines">
			{foreach from=$docKopLines item=ln}
				<div class="{$ln.cls}">{$ln.text|escape}</div>
			{/foreach}
		</div>
	</div>
	<div class="rule"></div>

	{if $docIsID}
		{* ---------------- SURAT TUGAS (Indonesia) ---------------- *}
		<div class="title">
			<h1>SURAT TUGAS</h1>
			<div class="no">No: {$docNo|escape}</div>
		</div>
		<div class="body">
			<p>Saya yang bertanda tangan di bawah ini:</p>
			<table class="kv">
				<tr><td class="k">Nama</td><td class="s">:</td><td>{$ecSigName|escape}</td></tr>
				<tr><td class="k">NIDN</td><td class="s">:</td><td>{$ecSigNidn|escape}</td></tr>
				<tr><td class="k">Jabatan</td><td class="s">:</td><td>{$ecSigJabatan|escape}</td></tr>
			</table>
			<p style="margin-top:14px">Menugaskan kepada</p>
			<table class="kv">
				<tr><td class="k">Nama</td><td class="s">:</td><td class="strong">{$docEditorName|escape}</td></tr>
				<tr><td class="k">Instansi</td><td class="s">:</td><td>{$docInstansi|escape}</td></tr>
			</table>
			<p style="margin-top:14px">sebagai <span class="strong">{$docRole|escape}</span> artikel yang berjudul <span class="strong">&ldquo;{$docTitle|escape}&rdquo;</span></p>
			<p>Demikian surat tugas ini dibuat, untuk dapat dilaksanakan dan digunakan sebagaimana mestinya.</p>
		</div>
		<div class="sign"><div class="in">
			<div>{$docKota|escape}, {$docTanggal|escape}</div>
			<div>{$ecSigJabatan|escape}</div>
			<div class="ttd">{if $ecSignatureUrl}<img src="{$ecSignatureUrl|escape}" alt="">{/if}</div>
			<div class="nm">{$ecSigName|escape}</div>
		</div></div>
	{else}
		{* ---------------- CERTIFICATE OF APPRECIATION (non-Indonesia) ---------------- *}
		<div class="cert-title">{$ecCertTitle|escape}</div>
		<div class="cert-no">No: {$docNo|escape}</div>
		<div class="cert-body">
			<p class="intro">{$ecCertIntro|escape}</p>
			<div class="recip">{$docEditorName|escape}</div>
			<div class="aff">{$docInstansi|escape}</div>
			<p class="cite">{$docCertBody|escape}</p>
			<p class="arttitle">&ldquo;{$docTitle|escape}&rdquo;</p>
			<p class="injournal">published in <span class="strong">{$docJournal|escape}</span>.</p>
		</div>
		<div class="sign"><div class="in">
			<div>{$docKota|escape}, {$docTanggal|escape}</div>
			<div>{$ecSigJabatan|escape}</div>
			<div class="ttd">{if $ecSignatureUrl}<img src="{$ecSignatureUrl|escape}" alt="">{/if}</div>
			<div class="nm">{$ecSigName|escape}</div>
		</div></div>
	{/if}

	{if $docCode}
		<div class="verify">Verifikasi keaslian dokumen: <b>{$docVerifyUrl|escape}</b> &middot; kode: <b>{$docCode|escape}</b></div>
	{/if}
</div>
</body>
</html>
