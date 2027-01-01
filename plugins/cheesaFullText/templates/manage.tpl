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
<link rel="stylesheet" href="{$ftCssUrl|escape}">
</head>
<body>
<header class="top">
	<div class="crumb"><span class="dot">C</span><span>Full Text (DOCX→XML)</span><span class="j">· {$ftJournal|escape}</span></div>
	<nav class="nav"><a class="on" href="{$ftManageUrl|escape}">Full Text</a><a href="{$ftLayoutUrl|escape}">Article Layout</a><a href="{$ftDashUrl|escape}">← Dashboard</a></nav>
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
