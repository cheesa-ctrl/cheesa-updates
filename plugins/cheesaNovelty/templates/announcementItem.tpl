{capture assign=chUrl}{url router=$smarty.const.ROUTE_PAGE page="announcement" op="view" path=$a->getId()}{/capture}
<h3 class="ch-an-t"><a href="{$chUrl}">{$a->getLocalizedTitle()|escape}</a></h3>
{if !$nodate|default:false}<div class="ch-an-d"><span class="fa fa-calendar" aria-hidden="true"></span> {$a->getDatePosted()|date_format:$dateFormatShort}</div>{/if}
{if $full|default:false}
	<div class="ch-an-x">{$a->getLocalizedDescriptionShort()|strip_unsafe_html}</div>
{elseif !$brief|default:false}
	<p class="ch-an-x">{$a->getLocalizedDescriptionShort()|strip_tags:false|truncate:180|escape}</p>
{/if}
{if !$brief|default:false}<a class="ch-an-go" href="{$chUrl}" aria-label="{translate key="common.readMoreWithTitle" title=$a->getLocalizedTitle()|escape}">{translate key="common.readMore"}</a>{/if}
