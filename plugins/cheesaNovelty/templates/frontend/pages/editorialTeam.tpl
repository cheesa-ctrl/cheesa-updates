{**
 * CHEESA Theme — halaman tim editorial.
 * Bila kartu dewan editor dinyalakan di dashboard tema, kartu menggantikan teks; bila tidak, sama dengan bawaan OJS.
 *}
{include file="frontend/components/header.tpl" pageTitle="about.editorialTeam"}

<div class="page page_editorial_team">
	{include file="frontend/components/breadcrumbs.tpl" currentTitleKey="about.editorialTeam"}
	<h1>
		{translate key="about.editorialTeam"}
	</h1>
	{include file="frontend/components/editLink.tpl" page="management" op="settings" path="context" anchor="masthead" sectionTitleKey="about.editorialTeam"}
	{if !empty($chBoardHtml)}
		<div class="ch-board cx-off">{$chBoardHtml}</div>
	{else}
		{$currentContext->getLocalizedData('editorialTeam')}
	{/if}
</div><!-- .page -->

{include file="frontend/components/footer.tpl"}
