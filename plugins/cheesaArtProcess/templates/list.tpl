{**
 * plugins/generic/cheesaArtProcess/templates/list.tpl — daftar publik (dalam tema jurnal)
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated="Article Process Status"}

<div class="page page_art_process">
	<div class="container">
		<h1>Article Process Status</h1>
		<p>Processing status of manuscripts in {$apJournal|escape}. Click an ID to see the stage detail.</p>

		<form method="get" action="{$apBaseUrl|escape}" class="ap-search">
			<input type="text" name="q" value="{$apQ|escape}" placeholder="Search by ID or title…" autocomplete="off">
			<button type="submit">Search</button>
			{if $apQ}<a href="{$apBaseUrl|escape}">Reset</a>{/if}
		</form>

		<p class="ap-count">{$apTotal} articles.</p>

		<div class="ap-tablewrap">
			<table class="ap-table">
				<thead><tr><th class="ap-id">ID</th><th>Title</th><th>Process stage</th><th>Plagiarism</th></tr></thead>
				<tbody>
				{foreach from=$apRows item=r}
					<tr>
						<td class="ap-id"><a href="{$r.url|escape}">{$r.id}</a></td>
						<td><a class="ap-title" href="{$r.url|escape}">{$r.title|escape}</a>{if $r.issue}<span class="ap-issue">{if $r.issueUrl}<a href="{$r.issueUrl|escape}">{$r.issue|escape}</a>{else}{$r.issue|escape}{/if}</span>{/if}</td>
						<td><span class="ap-badge ap-{$r.cls}">{$r.label|escape}</span></td>
						<td>{if $r.turnitin}<span class="ap-turn">{$r.turnitin|escape}%</span>{else}<span class="ap-dash">—</span>{/if}{if $r.reportUrl} <a class="ap-report" href="{$r.reportUrl|escape}" target="_blank" title="Plagiarism report">📄</a>{/if}</td>
					</tr>
				{foreachelse}
					<tr><td colspan="4" class="ap-empty">No matching articles.</td></tr>
				{/foreach}
				</tbody>
			</table>
		</div>

		{if $apPages > 1}
			<div class="ap-pg">
				{section name=p start=1 loop=$apPages+1}
					{if $smarty.section.p.index == $apPage}<span class="cur">{$smarty.section.p.index}</span>
					{else}<a href="{$apBaseUrl|escape}?p={$smarty.section.p.index}{if $apQ}&q={$apQ|escape:'url'}{/if}">{$smarty.section.p.index}</a>{/if}
				{/section}
			</div>
		{/if}
	</div>
</div>

{literal}
<style>
	.page_art_process .container { max-width: 1000px; }
	.ap-search { display: flex; gap: 8px; align-items: center; margin: 14px 0; flex-wrap: wrap; }
	.ap-search input { flex: 1; min-width: 220px; padding: 9px 12px; border: 1px solid #cdd1e1; border-radius: 8px; font-size: 14px; }
	.ap-search button { padding: 9px 18px; border: 0; border-radius: 8px; background: #030271; color: #fff; font-weight: 700; cursor: pointer; }
	.ap-search a { font-size: 13px; }
	.ap-count { color: #5e6580; font-size: 13px; margin: 0 0 8px; }
	.ap-tablewrap { overflow-x: auto; }
	.ap-table { width: 100%; border-collapse: collapse; font-size: 14px; }
	.ap-table th, .ap-table td { padding: 10px 12px; border-bottom: 1px solid #eceef5; text-align: left; vertical-align: middle; }
	.ap-table thead th { background: #f5f6fb; color: #030271; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
	.ap-table .ap-id { width: 70px; font-weight: 700; }
	.ap-title { color: #1d2140; text-decoration: none; }
	.ap-title:hover { text-decoration: underline; }
	.ap-badge { display: inline-block; padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 700; color: #fff; white-space: nowrap; }
	.ap-g { background: #64748b; } .ap-b { background: #0d8a8f; } .ap-o { background: #ed991f; }
	.ap-p { background: #6d5bd0; } .ap-ok { background: #1f8a4c; } .ap-no { background: #c62828; }
	.ap-turn { font-weight: 700; color: #1f8a4c; } .ap-dash { color: #aab; }
	.ap-report { text-decoration: none; font-size: 16px; margin-left: 4px; }
	.ap-issue { display: block; font-size: 12px; color: #5e6580; margin-top: 2px; }
	.ap-empty { text-align: center; color: #888; padding: 24px; }
	.ap-pg { display: flex; gap: 6px; justify-content: center; margin-top: 18px; flex-wrap: wrap; }
	.ap-pg a, .ap-pg span { padding: 6px 11px; border: 1px solid #e4e7f0; border-radius: 8px; text-decoration: none; color: #030271; font-size: 13px; }
	.ap-pg .cur { background: #030271; color: #fff; border-color: #030271; }
</style>
{/literal}

{include file="frontend/components/footer.tpl"}
