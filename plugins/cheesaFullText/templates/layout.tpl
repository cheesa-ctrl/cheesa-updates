{**
 * plugins/generic/cheesaFullText/templates/layout.tpl — layout artikel mengikuti berkas referensi
 *}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Article Layout — CHEESA</title>
<link rel="stylesheet" href="{$ftCssUrl|escape}">
</head>
<body>
<header class="top">
	<div class="crumb"><span class="dot">C</span><span>Article Layout</span><span class="j">· {$ftJournal|escape}</span></div>
	<nav class="nav"><a href="{$ftManageUrl|escape}">Full Text</a><a class="on" href="{$ftLayoutUrl|escape}">Article Layout</a><a href="{$ftDashUrl|escape}">← Dashboard</a></nav>
</header>
<main class="wrap">
	<div class="head"><div class="logo">C</div><div><h1>Article Layout</h1><p>Give a reference file once. Each manuscript is then laid out in the same style, with title, authors, abstract, DOI and page numbers from OJS.</p></div></div>

	{if $ftFlash && $ftFlash.ok}<div class="note ok">✓ {$ftFlash.ok|escape}</div>{/if}
	{if $ftFlash && $ftFlash.err}<div class="note err">! {$ftFlash.err|escape}</div>{/if}

	<div class="card">
		<h2>1. Reference files</h2>
		{if $ftRefs}
			<table>
				<thead><tr><th>Name</th><th>Page</th><th>Added</th><th style="text-align:right">Actions</th></tr></thead>
				<tbody>
				{foreach from=$ftRefs item=r}
					<tr>
						<td><b>{$r.name|escape}</b>{if $r.missing}<div class="report chk">Not recognised: {$r.missing|escape}</div>{/if}</td>
						<td class="muted">{$r.page|escape}</td>
						<td class="muted">{$r.created|escape}</td>
						<td><div class="acts"><a class="btn sec sm" href="{$r.checkUrl|escape}">Check</a>
							<form method="post" action="{$ftRefDeleteUrl|escape}" onsubmit="return confirm('Delete this reference file?');">{csrf}<input type="hidden" name="ref" value="{$r.key|escape}"><button class="btn warn sm" type="submit">Delete</button></form></div></td>
					</tr>
				{/foreach}
				</tbody>
			</table>
			<br>
		{/if}
		<form class="gen" method="post" action="{$ftRefUrl|escape}" enctype="multipart/form-data">
			{csrf}
			<div class="fld"><label for="rname">Name</label><input id="rname" type="text" name="name" maxlength="120" placeholder="e.g. CHEESA 2027"></div>
			<div class="fld"><label for="rfile">Reference (.docx)</label><input id="rfile" type="file" name="reference" accept=".docx,.dotx" required></div>
			<button class="btn{if $ftRefs} sec{/if}" type="submit">Add reference</button>
		</form>
		<p class="hint">Use the journal template, or the Word file of an article that is already laid out well. Page size, margins, columns, header, footer, logo, fonts, headings, captions, tables and references follow this file.</p>
	</div>

	<div class="card">
		<h2>2. Lay out an article</h2>
		{if $ftRefs}
		<form class="gen" method="post" action="{$ftMakeUrl|escape}" enctype="multipart/form-data" onsubmit="var b=this.querySelector('button');b.disabled=true;b.textContent='Working…';">
			{csrf}
			<div class="fld"><label for="msid">Article ID</label><input id="msid" type="text" name="submissionId" inputmode="numeric" pattern="[0-9]+" placeholder="e.g. 145" style="width:110px" required></div>
			<div class="fld"><label for="mref">Reference</label><select id="mref" name="ref">{foreach from=$ftRefs item=r}<option value="{$r.key|escape}">{$r.name|escape}</option>{/foreach}</select></div>
			<div class="fld"><label for="mfile">Manuscript (.docx, optional)</label><input id="mfile" type="file" name="manuscript" accept=".docx"></div>
			<button class="btn" type="submit">Create layout</button>
		</form>
		<p class="hint">Without a file, the newest .docx in Production Ready, Copyedited or Final Draft is used. Fill in the issue, pages and DOI in OJS first so they appear in the header and footer.</p>
		{else}<div class="empty">Add a reference file first.</div>{/if}
	</div>

	<div class="card">
		<h2>3. Results</h2>
		{if $ftRows}
			<table>
				<thead><tr><th style="width:60px">ID</th><th>Article</th><th>Created</th><th style="text-align:right">Actions</th></tr></thead>
				<tbody>
				{foreach from=$ftRows item=r name=rows}
					<tr>
						<td><b>{$r.id}</b></td>
						<td>{$r.title|escape}
							<div class="muted" style="font-size:12px">{$r.ref|escape} · {$r.source|escape}</div>
							<details class="report"{if $smarty.foreach.rows.first} open{/if}><summary>{if $r.warnings}{$r.warnings|@count} to check{else}Report{/if}</summary>
								{if $r.warnings}<ul class="chk">{foreach from=$r.warnings item=w}<li>{$w|escape}</li>{/foreach}</ul>{/if}
								<div class="muted">{foreach from=$r.stats key=k item=v name=st}{$v} {$k|escape}{if !$smarty.foreach.st.last} · {/if}{/foreach}</div>
								<div class="muted">Filled from OJS: {$r.filled|escape}</div>
							</details></td>
						<td class="muted">{$r.created|escape}</td>
						<td><div class="acts"><a class="btn ok sm" href="{$r.fileUrl|escape}">Download .docx</a>
							<form method="post" action="{$ftDeleteUrl|escape}" onsubmit="return confirm('Delete this layout?');">{csrf}<input type="hidden" name="submissionId" value="{$r.id}"><button class="btn warn sm" type="submit">Delete</button></form></div></td>
					</tr>
				{/foreach}
				</tbody>
			</table>
			<p class="hint">Open the file in Word, check the yellow marks and the page breaks, then save it as PDF and upload the PDF as a galley.</p>
		{else}<div class="empty">No layouts yet.</div>{/if}
	</div>
</main>
</body>
</html>
