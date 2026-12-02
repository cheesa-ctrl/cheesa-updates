{**
 * plugins/generic/cheesaEditorCertificate/templates/manage.tpl
 * Halaman kelola (editor utama): daftar artikel + editor, approve, pengaturan.
 *}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Surat Tugas Editor — CHEESA</title>
{literal}
<style>
	:root { --navy:#030271; --navy-2:#1b1a8f; --accent:#ed991f; --ok:#1f8a4c; --teal:#0d8a8f; --red:#c62828; --line:#e4e7f0; --soft:#f5f6fb; --muted:#5e6580; --ink:#1d2140; }
	*{box-sizing:border-box;} html,body{margin:0;}
	body{min-height:100vh;background:#eef0f7;color:var(--ink);font:14px/1.5 "Noto Sans",Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;}
	a{color:var(--navy);}
	.top{position:sticky;top:0;z-index:10;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 24px;background:#fff;border-bottom:1px solid #e1e4ef;box-shadow:0 2px 10px rgba(3,2,113,.05);}
	.crumb{display:flex;align-items:center;gap:10px;font-weight:600;}
	.crumb .dot{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;background:var(--navy);color:#fff;font-weight:800;}
	.crumb .j{color:var(--muted);font-weight:500;max-width:40vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
	.nav{display:flex;gap:6px;flex-wrap:wrap;}
	.nav a{padding:6px 12px;border-radius:8px;color:var(--navy);text-decoration:none;font-weight:600;font-size:13px;border:1px solid transparent;}
	.nav a:hover{background:#f1f2fb;border-color:#dfe2f2;}
	.wrap{max-width:1180px;width:100%;margin:0 auto;padding:22px 24px 60px;}
	.head{display:flex;align-items:center;gap:14px;padding:18px 22px;margin:0 0 16px;border-radius:14px;color:#fff;background:radial-gradient(120% 140% at 100% 0,rgba(237,153,31,.35) 0,rgba(237,153,31,0) 45%),linear-gradient(135deg,var(--navy) 0,var(--navy-2) 100%);}
	.head .logo{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:var(--accent);color:#fff;font-weight:800;font-size:20px;box-shadow:0 6px 16px rgba(0,0,0,.2);}
	.head h1{margin:0;font-size:18px;} .head p{margin:2px 0 0;font-size:12.5px;color:rgba(255,255,255,.82);}
	.note{padding:.7rem 1rem;border-radius:10px;margin:0 0 14px;font-size:.9rem;}
	.note.ok{background:#ecf8f1;border:1px solid #b9e4cb;color:#14532d;}
	.note.err{background:#fdecec;border:1px solid #f3c0c0;color:#7f1d1d;}
	.box{background:#fff;border:1px solid var(--line);border-radius:12px;margin:0 0 16px;overflow:hidden;}
	.box>summary{cursor:pointer;list-style:none;padding:13px 16px;font-weight:700;color:var(--navy);}
	.box>summary::-webkit-details-marker{display:none;}
	.box .in{padding:4px 16px 16px;}
	.fld{margin:0 0 10px;} .fld label{display:block;font-size:11.5px;text-transform:uppercase;letter-spacing:.03em;color:var(--muted);font-weight:600;margin:0 0 4px;}
	.fld input,.fld textarea{width:100%;font:inherit;font-size:13px;padding:8px 10px;border:1px solid #cdd1e1;border-radius:8px;}
	.fld textarea{min-height:120px;resize:vertical;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px;}
	.grid2{display:grid;grid-template-columns:1fr 1fr;gap:0 14px;} @media(max-width:620px){.grid2{grid-template-columns:1fr;}}
	.prev{display:flex;align-items:center;gap:8px;margin-top:6px;} .prev img{max-height:46px;max-width:140px;border:1px solid var(--line);border-radius:6px;padding:2px;background:#fff;}
	.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;border:1px solid var(--navy);background:var(--navy);color:#fff!important;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none!important;white-space:nowrap;}
	.btn:hover{background:var(--navy-2);}
	.btn.sec{background:#fff;color:var(--navy)!important;border-color:#c9cde3;} .btn.sec:hover{border-color:var(--navy);}
	.btn.ok{background:var(--ok);border-color:var(--ok);} .btn.warn{background:#fff;color:var(--red)!important;border-color:#e6b4b4;}
	.btn.sm{padding:5px 10px;font-size:12px;}
	.bar{display:flex;gap:10px;align-items:flex-end;margin:0 0 14px;flex-wrap:wrap;}
	.bar .grow{flex:1;min-width:200px;} .bar input{width:100%;font:inherit;font-size:13px;padding:8px 10px;border:1px solid #cdd1e1;border-radius:8px;}
	.art{background:#fff;border:1px solid var(--line);border-radius:12px;margin:0 0 14px;overflow:hidden;}
	.art>h2{margin:0;padding:12px 16px;font-size:14px;background:var(--soft);border-bottom:1px solid #e6e8f1;color:var(--navy);display:flex;gap:10px;}
	.art>h2 .id{background:var(--navy);color:#fff;border-radius:6px;padding:1px 8px;font-size:12px;font-weight:700;flex:0 0 auto;}
	table{width:100%;border-collapse:collapse;font-size:13px;}
	th,td{padding:.55rem .7rem;border-bottom:1px solid #f0f1f5;text-align:left;vertical-align:middle;}
	thead th{background:#fafbff;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.03em;}
	.pill{font-size:11px;font-weight:700;border-radius:99px;padding:.1rem .55rem;color:#fff;}
	.pill.id{background:var(--accent);} .pill.non{background:var(--teal);}
	.pill.yes{background:var(--ok);} .pill.no{background:#9aa7b1;}
	.acts{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;}
	.muted{color:var(--muted);} .empty{padding:1rem;color:#888;}
	.pg{display:flex;gap:6px;justify-content:center;margin-top:16px;}
	.pg a,.pg span{padding:6px 11px;border-radius:8px;border:1px solid var(--line);background:#fff;text-decoration:none;color:var(--navy);font-size:13px;}
	.pg .cur{background:var(--navy);color:#fff;border-color:var(--navy);}
	code{font-family:ui-monospace,Menlo,Consolas,monospace;background:#f3f4fa;border-radius:5px;padding:1px 5px;font-size:12px;}
</style>
{/literal}
</head>
<body>
<header class="top">
	<div class="crumb"><span class="dot">C</span><span>Surat Tugas Editor</span><span class="j">· {$ecJournal|escape}</span></div>
	<nav class="nav"><a href="{$ecMineUrl|escape}">Dokumen Saya</a><a href="{$ecDashUrl|escape}">← Dasbor</a></nav>
</header>
<main class="wrap">
	<div class="head"><div class="logo">C</div><div><h1>Surat Tugas / Sertifikat Editor</h1><p>Setujui penugasan editor per artikel. Indonesia → Surat Tugas, non-Indonesia → Certificate. Editor mengunduh sendiri dari akunnya.</p></div></div>

	{if $ecFlash && $ecFlash.ok}<div class="note ok">✓ {$ecFlash.ok|escape}</div>{/if}
	{if $ecFlash && $ecFlash.err}<div class="note err">! {$ecFlash.err|escape}</div>{/if}

	<details class="box">
		<summary>⚙ Pengaturan kop &amp; penanda tangan</summary>
		<div class="in">
			<form method="post" action="{$ecSaveSettingsUrl|escape}" enctype="multipart/form-data">
				{csrf}
				<div class="grid2">
					<div class="fld"><label>Nama penanda tangan</label><input name="sigName" value="{$ecSigName|escape}"></div>
					<div class="fld"><label>NIDN</label><input name="sigNidn" value="{$ecSigNidn|escape}"></div>
					<div class="fld"><label>Jabatan</label><input name="sigJabatan" value="{$ecSigJabatan|escape}"></div>
					<div class="fld"><label>Kota (tanda tangan)</label><input name="kota" value="{$ecKota|escape}"></div>
					<div class="fld"><label>Zona waktu (tanggal dokumen)</label><input name="timezone" value="{$ecTimezone|escape}" placeholder="Asia/Jakarta"></div>
					<div class="fld"><label>Format nomor</label><input name="numFormat" value="{$ecNumFormat|escape}"></div>
				</div>

				<div class="grid2">
					<div class="fld">
						<label>Logo kop (unggah gambar)</label>
						<input type="file" name="logoFile" accept="image/*">
						{if $ecLogoUrl}<div class="prev"><img src="{$ecLogoUrl|escape}" alt="logo"> <span class="muted">logo saat ini</span></div>{/if}
					</div>
					<div class="fld">
						<label>Tanda tangan / stempel (unggah gambar)</label>
						<input type="file" name="signatureFile" accept="image/*">
						{if $ecSignatureUrl}<div class="prev"><img src="{$ecSignatureUrl|escape}" alt="ttd"> <span class="muted">TTD saat ini</span></div>{/if}
					</div>
				</div>
				<p class="muted" style="font-size:12px;margin:0 0 10px">Atau tempel URL langsung: logo <input name="logoUrl" value="{$ecLogoUrl|escape}" placeholder="https://…/logo.png" style="width:100%;margin-top:4px"> &nbsp; TTD <input name="signatureUrl" value="{$ecSignatureUrl|escape}" placeholder="https://…/ttd.png" style="width:100%;margin-top:4px"></p>

				<div class="fld"><label>Kop surat (satu baris = satu baris di dokumen)</label><textarea name="kop">{$ecKop|escape}</textarea></div>

				<div class="fld" style="border-top:1px solid var(--line);padding-top:12px"><label>Certificate of Appreciation — judul (editor luar negeri)</label><input name="certTitle" value="{$ecCertTitle|escape}"></div>
				<div class="fld"><label>Kalimat pembuka sertifikat</label><input name="certIntro" value="{$ecCertIntro|escape}"></div>
				<div class="fld"><label>Kalimat isi sertifikat (gunakan {ldelim}role{rdelim} untuk peran)</label><input name="certBody" value="{$ecCertBody|escape}"></div>
				<div class="fld" style="border-top:1px solid var(--line);padding-top:12px"><label>URL verify reviewer (untuk halaman menu <code>…/cheesaeditorcert/menu</code>; kosongkan = otomatis)</label><input name="reviewerVerifyUrl" value="{$ecReviewerVerifyUrl|escape}" placeholder="https://…/cheesa/certificate/verify"></div>

				<p class="muted" style="font-size:12px;margin:.2rem 0 .8rem">Placeholder nomor: <code>{ldelim}articleId{rdelim}</code> (ID artikel), <code>{ldelim}seq{rdelim}</code> (urutan editor), <code>{ldelim}year{rdelim}</code>, <code>{ldelim}userId{rdelim}</code>.</p>
				<button class="btn" type="submit">Simpan pengaturan</button>
			</form>
		</div>
	</details>

	<form class="bar" method="get" action="{$ecManageUrl|escape}">
		<div class="grow"><input type="text" name="q" value="{$ecQ|escape}" placeholder="Cari judul atau ID artikel…"></div>
		<button class="btn sec" type="submit">Cari</button>
		{if $ecQ}<a class="btn sec" href="{$ecManageUrl|escape}">Reset</a>{/if}
	</form>

	<p class="muted" style="font-size:12.5px;margin:0 0 12px">{$ecTotal} artikel dengan editor ditugaskan.</p>

	{foreach from=$ecRows item=a}
		<div class="art">
			<h2><span class="id">#{$a.id}</span><span>{$a.title|escape}</span></h2>
			<table>
				<thead><tr><th>Editor</th><th>Peran</th><th>Negara</th><th>Jenis</th><th>Status</th><th style="text-align:right">Aksi</th></tr></thead>
				<tbody>
				{foreach from=$a.editors item=e}
					<tr>
						<td><b>{$e.name|escape}</b></td>
						<td>{$e.role|escape}</td>
						<td><span class="pill {if $e.isID}id{else}non{/if}">{if $e.countryName}{$e.countryName|escape}{else}{$e.country|escape}{/if}</span></td>
						<td>{$e.docType|escape}</td>
						<td>{if $e.approved}<span class="pill yes">Disetujui</span> <span class="muted" style="font-size:11px"><code>{$e.no|escape}</code></span>{else}<span class="pill no">Belum</span>{/if}</td>
						<td><div class="acts">
							{if $e.approved}
								<a class="btn sec sm" href="{$e.docUrl|escape}" target="_blank">Lihat / Unduh</a>
								<form method="post" action="{$ecUnapproveUrl|escape}" onsubmit="return confirm('Batalkan persetujuan editor ini?');" style="display:inline">
									{csrf}<input type="hidden" name="submissionId" value="{$a.id}"><input type="hidden" name="userId" value="{$e.userId}">
									<button class="btn warn sm" type="submit">Batalkan</button>
								</form>
							{else}
								<a class="btn sec sm" href="{$e.docUrl|escape}" target="_blank">Pratinjau</a>
								<form method="post" action="{$ecApproveUrl|escape}" style="display:inline">
									{csrf}<input type="hidden" name="submissionId" value="{$a.id}"><input type="hidden" name="userId" value="{$e.userId}">
									<button class="btn ok sm" type="submit">✓ Setujui</button>
								</form>
							{/if}
						</div></td>
					</tr>
				{/foreach}
				</tbody>
			</table>
		</div>
	{foreachelse}
		<div class="art"><div class="empty">Tidak ada artikel yang cocok.</div></div>
	{/foreach}

	{if $ecPages > 1}
		<div class="pg">
			{section name=p start=1 loop=$ecPages+1}
				{if $smarty.section.p.index == $ecPage}<span class="cur">{$smarty.section.p.index}</span>
				{else}<a href="{$ecManageUrl|escape}?p={$smarty.section.p.index}{if $ecQ}&q={$ecQ|escape:'url'}{/if}">{$smarty.section.p.index}</a>{/if}
			{/section}
		</div>
	{/if}
</main>
</body>
</html>
