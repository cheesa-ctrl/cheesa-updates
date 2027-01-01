{* Halaman publik /rankings. $chRankHtml sudah di-escape oleh CheesaArticles::page(). *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$chRankTitle|escape}

<div class="page_rankings">
	{include file="frontend/components/breadcrumbs.tpl" currentTitle=$chRankTitle|escape}
	<h1>{$chRankTitle|escape}</h1>
	{$chRankHtml}
</div>

{include file="frontend/components/footer.tpl"}
