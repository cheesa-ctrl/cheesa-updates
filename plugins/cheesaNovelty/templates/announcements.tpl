{* Pengumuman di beranda. Tampilannya dipilih di Theme Dashboard > Announcements. *}
<section class="ch-an is-{$chView}" aria-label="{translate key="announcement.announcements"}"{if $chAuto} data-auto="1"{/if}>
	<a id="homepageAnnouncements"></a>
{capture assign=chAll}{url router=$smarty.const.ROUTE_PAGE page="announcement"}{/capture}
{if $chView == 'slider'}
	<div class="ch-an-vp"><div class="ch-an-tr">
	{foreach from=$chItems item=a}
		<article class="ch-an-slide">{include file=$chItemTpl a=$a full=true}</article>
	{/foreach}
	</div></div>
{elseif $chView == 'highlight'}
	<div class="ch-an-hl">
	{foreach name=an from=$chItems item=a}
		{if $smarty.foreach.an.iteration == 1}
			<article class="ch-an-main">{include file=$chItemTpl a=$a full=true}</article>
			{if $chItems|@count > 1}<div class="ch-an-more">{/if}
		{else}
			<article>{include file=$chItemTpl a=$a brief=true}</article>
		{/if}
	{/foreach}
	{if $chItems|@count > 1}</div>{/if}
	</div>
{elseif $chView == 'cards'}
	<div class="ch-an-grid">
	{foreach from=$chItems item=a}
		<article class="ch-an-card">{include file=$chItemTpl a=$a}</article>
	{/foreach}
	</div>
{else}
	<div class="ch-an-list">
	{foreach from=$chItems item=a}
		<article><div class="ch-an-day"><b>{$a->getDatePosted()|date_format:"%d"}</b> {$a->getDatePosted()|date_format:"%b %Y"}</div><div>{include file=$chItemTpl a=$a brief=true nodate=true}</div></article>
	{/foreach}
	</div>
{/if}
	<div class="ch-an-all"><a href="{$chAll}">All announcements &rarr;</a></div>
</section>
