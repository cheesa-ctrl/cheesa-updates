{**
 * plugins/generic/cheesaFullText/templates/manage.tpl — pengelola (login)
 *}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Full Text (DOCX→XML) — CHEESA</title>
{literal}
<style>
	:root{--navy:#030271;--navy-2:#1b1a8f;--accent:#ed991f;--ok:#1f8a4c;--line:#e4e7f0;--soft:#f5f6fb;--muted:#5e6580;--ink:#1d2140;--red:#c62828;}
	*{box-sizing:border-box;}html,body{margin:0;}
	body{min-height:100vh;background:#eef0f7;color:var(--ink);font:14px/1.5 "Noto Sans",Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;}
	a{color:var(--navy);}
	.top{position:sticky;top:0;z-index:10;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 24px;background:#fff;border-bottom:1px solid #e1e4ef;box-shadow:0 2px 10px rgba(3,2,113,.05);}
	.crumb{display:flex;align-items:center;gap:10px;font-weight:600;}
	.crumb .dot{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;background:var(--navy);color:#fff;font-weight:800;}
	.crumb .j{color:var(--muted);font-weight:500;}
	.nav a{padding:6px 12px;border-radius:8px;color:var(--navy);text-decoration:none;font-weight:600;font-size:13px;}
	.wrap{max-width:1040px;width:100%;margin:0 auto;padding:22px 24px 60px;}
	.head{display:flex;align-items:center;gap:14px;padding:18px 22px;margin:0 0 16px;border-radius:14px;color:#fff;background:radial-gradient(120% 140% at 100% 0,rgba(237,153,31,.35) 0,rgba(237,153,31,0) 45%),linear-gradient(135deg,var(--navy) 0,var(--navy-2) 100%);}
	.head .logo{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:var(--accent);color:#fff;font-weight:800;font-size:20px;}
	.head h1{margin:0;font-size:18px;}.head p{margin:2px 0 0;font-size:12.5px;color:rgba(255,255,255,.82);}
	.note{padding:.7rem 1rem;border-radius:10px;margin:0 0 14px;font-size:.9rem;}
	.note.ok{background:#ecf8f1;border:1px solid #b9e4cb;color:#14532d;}.note.err{background:#fdecec;border:1px solid #f3c0c0;color:#7f1d1d;}
	.card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:16px 18px;margin:0 0 16px;}
	.card h2{margin:0 0 12px;font-size:15px;color:var(--navy);}
	.gen{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;}
	.fld label{display:block;font-size:11.5px;text-transform:uppercase;letter-spacing:.03em;color:var(--muted);font-weight:600;margin:0 0 4px;}
	.fld input{font:inherit;font-size:13px;padding:8px 10px;border:1px solid #cdd1e1;border-radius:8px;}
	.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;border:1px solid var(--navy);background:var(--navy);color:#fff!important;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none!important;white-space:nowrap;}
	.btn.sec{background:#fff;color:var(--navy)!important;border-color:#c9cde3;}.btn.ok{background:var(--ok);border-color:var(--ok);}.btn.warn{background:#fff;color:var(--red)!important;border-color:#e6b4b4;}.btn.sm{padding:5px 10px;font-size:12px;}
	table{width:100%;border-collapse:collapse;font-size:13px;}
	th,td{padding:.55rem .7rem;border-bottom:1px solid #f0f1f5;text-align:left;vertical-align:middle;}
	thead th{background:#fafbff;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.03em;}
	.pill{font-size:11px;font-weight:700;border-radius:99px;padding:.1rem .55rem;color:#fff;background:#9aa7b1;}
	.pill.on{background:var(--ok);}
	.acts{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;}
	.muted{color:var(--muted);}.empty{padding:1rem;color:#888;}
	code{font-family:ui-monospace,Menlo,Consolas,monospace;background:#f3f4fa;border-radius:5px;padding:1px 5px;font-size:12px;}
</style>
{/literal}
</head>
<body>
<header class="top">
	<div class="crumb"><span class="dot">C</span><span>Full Text (DOCX→XML)</span><span class="j">· {$ftJournal|escape}</span></div>
	<nav class="nav"><a href="{$ftDashUrl|escape}">← Dashboard</a></nav>
</header>
<main class="wrap">
	<div class="head"><div class="logo">C</div><div><h1>Full Text — DOCX to XML</h1><p>Upload a manuscript .docx; it becomes a JATS XML full text you can preview and activate.</p></div></div>

	{if $ftFlash && $ftFlash.ok}<div class="note ok">✓ {$ftFlash.ok|escape}</div>{/if}
	{if $ftFlash && $ftFlash.err}<div class="note err">! {$ftFlash.err|escape}</div>{/if}

	<div class="card">
		<h2>Generate / update from DOCX</h2>
		<form class="gen" method="post" action="{$ftGenerateUrl|escape}" enctype="multipart/form-data">
			{csrf}
			<div class="fld"><label>Article ID</label><input type="text" name="submissionId" inputmode="numeric" placeholder="e.g. 145" style="width:110px" required></div>
			<div class="fld"><label>Manuscript (.docx)</label><input type="file" name="docx" accept=".docx" required></div>
			<button class="btn" type="submit">Generate XML</button>
		</form>
		<p class="muted" style="font-size:12px;margin:10px 0 0">Best results when the document uses Heading 1–3 styles. Images, basic tables, lists and a References section are converted. Old <code>.doc</code>: save as <code>.docx</code> first. To update, generate again with the same Article ID.</p>
	</div>

	<div class="card">
		<h2>Generated full texts</h2>
		{if $ftRows}
			{foreach from=$ftRows item=r}
				<form id="tg{$r.id}" method="post" action="{$ftToggleUrl|escape}" style="display:none">{csrf}<input type="hidden" name="submissionId" value="{$r.id}"></form>
				<form id="dl{$r.id}" method="post" action="{$ftDeleteUrl|escape}" style="display:none">{csrf}<input type="hidden" name="submissionId" value="{$r.id}"></form>
			{/foreach}
			<table>
				<thead><tr><th style="width:60px">ID</th><th>Title</th><th>Generated</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
				<tbody>
				{foreach from=$ftRows item=r}
					<tr>
						<td><b>{$r.id}</b></td>
						<td>{$r.title|escape}</td>
						<td class="muted">{$r.created|escape}</td>
						<td><span class="pill{if $r.active} on{/if}">{if $r.active}Active{else}Inactive{/if}</span></td>
						<td><div class="acts">
							<a class="btn sec sm" href="{if $r.active}{$r.readUrl|escape}{else}{$r.previewUrl|escape}{/if}" target="_blank">Preview</a>
							<button class="btn {if $r.active}warn{else}ok{/if} sm" form="tg{$r.id}" type="submit">{if $r.active}Deactivate{else}Activate{/if}</button>
							<button class="btn warn sm" form="dl{$r.id}" type="submit" onclick="return confirm('Delete generated full text for #{$r.id}?');">Delete</button>
						</div></td>
					</tr>
				{/foreach}
				</tbody>
			</table>
		{else}
			<div class="empty">No generated full texts yet. Use the form above.</div>
		{/if}
	</div>

	<p class="muted" style="font-size:12px">Note: if an article already has an uploaded <b>XML galley</b>, that galley is used and takes priority over the generated one.</p>
</main>
</body>
</html>
