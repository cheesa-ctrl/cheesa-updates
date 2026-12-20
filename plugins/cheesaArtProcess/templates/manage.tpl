{**
 * plugins/generic/cheesaArtProcess/templates/manage.tpl — pengelola (login): isi Turnitin & payment
 *}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Article Process — CHEESA</title>
{literal}
<style>
	:root { --navy:#030271; --navy-2:#1b1a8f; --accent:#ed991f; --ok:#1f8a4c; --line:#e4e7f0; --soft:#f5f6fb; --muted:#5e6580; --ink:#1d2140; }
	*{box-sizing:border-box;} html,body{margin:0;}
	body{min-height:100vh;background:#eef0f7;color:var(--ink);font:14px/1.5 "Noto Sans",Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;}
	a{color:var(--navy);}
	.top{position:sticky;top:0;z-index:10;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 24px;background:#fff;border-bottom:1px solid #e1e4ef;box-shadow:0 2px 10px rgba(3,2,113,.05);}
	.crumb{display:flex;align-items:center;gap:10px;font-weight:600;}
	.crumb .dot{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;background:var(--navy);color:#fff;font-weight:800;}
	.crumb .j{color:var(--muted);font-weight:500;max-width:40vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
	.nav{display:flex;gap:6px;flex-wrap:wrap;} .nav a{padding:6px 12px;border-radius:8px;color:var(--navy);text-decoration:none;font-weight:600;font-size:13px;}
	.nav a:hover{background:#f1f2fb;}
	.wrap{max-width:1100px;width:100%;margin:0 auto;padding:22px 24px 60px;}
	.head{display:flex;align-items:center;gap:14px;padding:18px 22px;margin:0 0 16px;border-radius:14px;color:#fff;background:radial-gradient(120% 140% at 100% 0,rgba(237,153,31,.35) 0,rgba(237,153,31,0) 45%),linear-gradient(135deg,var(--navy) 0,var(--navy-2) 100%);}
	.head .logo{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:var(--accent);color:#fff;font-weight:800;font-size:20px;}
	.head h1{margin:0;font-size:18px;} .head p{margin:2px 0 0;font-size:12.5px;color:rgba(255,255,255,.82);}
	.note{padding:.7rem 1rem;border-radius:10px;margin:0 0 14px;font-size:.9rem;}
	.note.ok{background:#ecf8f1;border:1px solid #b9e4cb;color:#14532d;} .note.err{background:#fdecec;border:1px solid #f3c0c0;color:#7f1d1d;}
	.bar{display:flex;gap:10px;align-items:center;margin:0 0 14px;flex-wrap:wrap;}
	.bar .grow{flex:1;min-width:220px;} .bar input{width:100%;font:inherit;font-size:13px;padding:8px 10px;border:1px solid #cdd1e1;border-radius:8px;}
	.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;border:1px solid var(--navy);background:var(--navy);color:#fff!important;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none!important;white-space:nowrap;}
	.btn.sec{background:#fff;color:var(--navy)!important;border-color:#c9cde3;} .btn.sm{padding:5px 10px;font-size:12px;}
	.card{background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden;}
	table{width:100%;border-collapse:collapse;font-size:13px;}
	th,td{padding:.55rem .7rem;border-bottom:1px solid #f0f1f5;text-align:left;vertical-align:middle;}
	thead th{background:#fafbff;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.03em;}
	.id{font-weight:700;} .pill{font-size:11px;font-weight:700;border-radius:99px;padding:.1rem .55rem;color:#fff;background:#64748b;}
	.pill.ok{background:var(--ok);}
	input.tn{width:72px;padding:5px 7px;border:1px solid #cdd1e1;border-radius:7px;font:inherit;font-size:13px;}
	.muted{color:var(--muted);} .empty{padding:1.2rem;color:#888;}
	.pg{display:flex;gap:6px;justify-content:center;margin-top:16px;flex-wrap:wrap;}
	.pg a,.pg span{padding:6px 11px;border-radius:8px;border:1px solid var(--line);background:#fff;text-decoration:none;color:var(--navy);font-size:13px;}
	.pg .cur{background:var(--navy);color:#fff;border-color:var(--navy);}
	code{font-family:ui-monospace,Menlo,Consolas,monospace;background:#f3f4fa;border-radius:5px;padding:1px 5px;font-size:12px;}
</style>
{/literal}
</head>
<body>
<header class="top">
	<div class="crumb"><span class="dot">C</span><span>Article Process</span><span class="j">· {$apJournal|escape}</span></div>
	<nav class="nav"><a href="{$apPublicUrl|escape}" target="_blank">Public page ↗</a><a href="{$apDashUrl|escape}">← Dashboard</a></nav>
</header>
<main class="wrap">
	<div class="head"><div class="logo">C</div><div><h1>Article Process — Manager</h1><p>Enter the plagiarism (Turnitin) result — the pre-publish check — and mark payment. Plagiarism shows publicly once entered.</p><p class="muted" style="font-size:12.5px;margin-top:6px">Report: paste a <b>Google Drive link</b> (upload the PDF to Drive → Share → General access: <i>Anyone with the link</i> · Viewer). Files are no longer uploaded to the server.</p></div></div>

	{if $apFlash && $apFlash.ok}<div class="note ok">✓ {$apFlash.ok|escape}</div>{/if}
	{if $apFlash && $apFlash.err}<div class="note err">! {$apFlash.err|escape}</div>{/if}

	<form class="bar" method="get" action="{$apManageUrl|escape}">
		<div class="grow"><input type="text" name="q" value="{$apQ|escape}" placeholder="Search by ID or title…"></div>
		<button class="btn sec" type="submit">Search</button>
		{if $apQ}<a class="btn sec" href="{$apManageUrl|escape}">Reset</a>{/if}
	</form>
	<p class="muted" style="font-size:12.5px;margin:0 0 12px">{$apTotal} articles.</p>

	{* form per-baris didefinisikan di luar tabel; input di dalam baris menunjuk via atribut form= *}
	{foreach from=$apRows item=r}
		<form id="apf{$r.id}" method="post" action="{$apSaveUrl|escape}" >{csrf}<input type="hidden" name="submissionId" value="{$r.id}"><input type="hidden" name="q" value="{$apQ|escape}"><input type="hidden" name="p" value="{$apPage}"></form>
	{/foreach}

	<div class="card">
		<table>
			<thead><tr><th class="id">ID</th><th>Title</th><th>Stage</th><th>Plagiarism (%)</th><th>Plagiarism report (Drive link)</th><th>Payment</th><th></th></tr></thead>
			<tbody>
			{foreach from=$apRows item=r}
				<tr>
					<td class="id">{$r.id}</td>
					<td>{$r.title|escape}</td>
					<td><span class="pill{if $r.published} ok{/if}">{$r.label|escape}</span></td>
					<td><input class="tn" form="apf{$r.id}" type="text" name="turnitin" value="{$r.turnitin|escape}" placeholder="—"{if !$r.published} title="Biasanya diisi saat artikel terbit"{/if}></td>
					<td>
						{if $r.file}<a href="{$r.file|escape}" target="_blank" rel="noopener">📄 View</a>{if $r.localFile} <span class="muted" style="font-size:11px" title="Old upload stored on the server; replace it with a Drive link to free server space">(server file)</span>{/if} <label class="muted" style="font-size:11px"><input form="apf{$r.id}" type="checkbox" name="removeFile" value="1"> remove</label><br>{/if}
						<input class="tl" form="apf{$r.id}" type="url" name="turnitinLink" value="{if $r.file && !$r.localFile}{$r.file|escape}{/if}" placeholder="https://drive.google.com/…" style="font-size:12px;width:220px;max-width:100%">
					</td>
					<td><label style="display:flex;align-items:center;gap:6px;"><input form="apf{$r.id}" type="checkbox" name="paid" value="1"{if $r.paid} checked{/if}> paid</label></td>
					<td><button class="btn sm" form="apf{$r.id}" type="submit">Save</button></td>
				</tr>
			{foreachelse}
				<tr><td colspan="7"><div class="empty">No articles.</div></td></tr>
			{/foreach}
			</tbody>
		</table>
	</div>

	{if $apPages > 1}
		<div class="pg">
			{section name=p start=1 loop=$apPages+1}
				{if $smarty.section.p.index == $apPage}<span class="cur">{$smarty.section.p.index}</span>
				{else}<a href="{$apManageUrl|escape}?p={$smarty.section.p.index}{if $apQ}&q={$apQ|escape:'url'}{/if}">{$smarty.section.p.index}</a>{/if}
			{/section}
		</div>
	{/if}

	<p class="muted" style="font-size:12px;margin-top:14px">Note: Payment is also auto-detected when a payment is recorded in OJS for the article. The plagiarism result appears on the public page as soon as it is entered (it is a pre-publish check).</p>
</main>
</body>
</html>
