{**
 * plugins/generic/journalWidgets/templates/scopusPage.tpl
 * Halaman publik Scopus Citedness. $jwScopusHtml sudah di-escape oleh JwRender::scopusPage().
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated="Scopus Citedness"}

<div class="page page_scopus_citedness">
	{include file="frontend/components/breadcrumbs.tpl" currentTitle="Scopus Citedness"}
	<h1>Scopus Citedness</h1>
	{$jwScopusHtml}
</div>

{include file="frontend/components/footer.tpl"}
