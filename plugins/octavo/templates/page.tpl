{**
 * Page of Octavo Theme. $octavoHtml is escaped where it is made (classes/Render.php and classes/Board.php).
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$octavoTitle|escape}

<div class="page page_octavo">
	{include file="frontend/components/breadcrumbs.tpl" currentTitle=$octavoTitle|escape}
	<h1>{$octavoTitle|escape}</h1>
	{$octavoHtml}
</div>

{include file="frontend/components/footer.tpl"}
