{**
 * plugins/generic/cheesaFullText/templates/read.tpl — halaman baca publik (bertema jurnal)
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated="Full Text"}

<div class="page page_cheesa_fulltext">
	<div class="container" style="max-width:62rem;margin:0 auto;padding:1.25rem 1rem 3rem;">
		{if $ftNotFound}
			<h1>Full Text</h1>
			<p>The full text you requested is not available.</p>
			<p><a href="{$baseUrl}">← Back to {$ftJournal|escape}</a></p>
		{else}
			{if $ftPreview}
				<div style="background:#fff6e6;border:1px solid #f0d49a;color:#8a5a00;border-radius:8px;padding:.6rem .9rem;margin:0 0 1rem;font-size:.9rem;">
					Preview — this full text is <b>not active</b> yet, so it is not shown to the public.
				</div>
			{/if}
			<h1 style="margin:0 0 1rem;line-height:1.3;">{$ftTitle|escape}</h1>
			{$ftHtml nofilter}
			<p style="margin-top:2rem;"><a href="{$ftArticleUrl|escape}">← Back to the article page</a></p>
		{/if}
	</div>
</div>

{include file="frontend/components/footer.tpl"}
