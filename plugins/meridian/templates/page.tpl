{**
 * Page of Meridian Theme. $meridianHtml is escaped where it is made (classes/Render.php and classes/Board.php).
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$meridianTitle|escape}

<div class="page page_meridian">
	{include file="frontend/components/breadcrumbs.tpl" currentTitle=$meridianTitle|escape}
	<h1>{$meridianTitle|escape}</h1>
	{$meridianHtml}
</div>

{include file="frontend/components/footer.tpl"}
