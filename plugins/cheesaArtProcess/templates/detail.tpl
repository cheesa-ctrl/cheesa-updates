{**
 * plugins/generic/cheesaArtProcess/templates/detail.tpl — detail progres (stepper)
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated="Peer Review Status"}

<div class="page page_art_detail">
	<div class="container">
		<p class="ap-back"><a href="{$apBaseUrl|escape}">&larr; All articles</a></p>

		{if $apNotFound}
			<h1>Not found</h1>
			<p>Article not found.</p>
		{else}
			<div class="ap-head">
				<span class="ap-head-id">#{$apId}</span>
				<h1>{if $apArticleUrl}<a class="ap-title-link" href="{$apArticleUrl|escape}">{$apTitle|escape}</a>{else}{$apTitle|escape}{/if}</h1>
				{if $apIssue}<p class="ap-issue-line">Published in {if $apIssueUrl}<a href="{$apIssueUrl|escape}">{$apIssue|escape}</a>{else}{$apIssue|escape}{/if}</p>{/if}
			</div>

			{if $apDeclined}<div class="ap-note ap-note-no">This submission was declined.</div>{/if}
			{if $apTurnitin || $apReportUrl}<div class="ap-note ap-note-ok">{if $apTurnitin}Plagiarism similarity (checked before publishing): <b>{$apTurnitin|escape}%</b>{/if}{if $apReportUrl} &nbsp; <a href="{$apReportUrl|escape}" target="_blank">📄 View plagiarism report</a>{/if}</div>{/if}
			{if $apFullTextUrl}<p class="ap-fulltext"><a href="{$apFullTextUrl|escape}">📖 Read full text</a></p>{/if}

			<div class="ap-card">
				<div class="ap-card-h">Progress</div>
				<div class="ap-steps">
					{foreach from=$apSteps item=s name=st}
						<div class="ap-step ap-{$s.state}{if $smarty.foreach.st.last} ap-last{/if}">
							<span class="ap-dot">{if $s.state == 'done'}&#10003;{elseif $s.state == 'declined'}&#10007;{else}{$s.num}{/if}</span>
							<span class="ap-body">
								<span class="ap-label">{$s.label|escape}</span>
								{if $s.detail}<span class="ap-detail">{$s.detail|escape}</span>{/if}
							</span>
						</div>
					{/foreach}
				</div>
			</div>
		{/if}
	</div>
</div>

{literal}
<style>
	.page_art_detail .container { max-width: 680px; }
	.ap-back { margin: 0 0 10px; } .ap-back a { text-decoration: none; color: #030271; font-weight: 600; }
	.ap-head { margin: 0 0 16px; }
	.ap-head-id { display: inline-block; background: #030271; color: #fff; border-radius: 6px; padding: 2px 10px; font-size: 13px; font-weight: 700; }
	.ap-head h1 { margin: 8px 0 0; font-size: 22px; line-height: 1.3; }
	.ap-title-link { color: inherit; text-decoration: none; }
	.ap-title-link:hover { text-decoration: underline; }
	.ap-issue-line { margin: 6px 0 0; color: #5e6580; font-size: 14px; font-weight: 600; }
	.ap-issue-line a { color: #030271; }
	.ap-note { border-radius: 10px; padding: 10px 14px; margin: 0 0 14px; font-size: 14px; }
	.ap-note-ok { background: #ecf8f1; border: 1px solid #b9e4cb; color: #14532d; }
	.ap-note-no { background: #fdecec; border: 1px solid #f3c0c0; color: #7f1d1d; }
	.ap-fulltext { margin: 8px 0 0; } .ap-fulltext a { text-decoration: none; color: #030271; font-weight: 600; }
	.ap-card { background: #fff; border: 1px solid #e4e7f0; border-radius: 14px; box-shadow: 0 1px 3px rgba(3,2,113,.06); overflow: hidden; }
	.ap-card-h { padding: 14px 20px; font-weight: 700; color: #030271; border-bottom: 1px solid #eceef5; font-size: 16px; }
	.ap-steps { list-style: none; margin: 0; padding: 18px 20px 8px; }
	.ap-step { position: relative; display: flex; gap: 14px; padding: 0 0 22px; }
	.ap-step::before { content: ""; position: absolute; left: 17px; top: 36px; bottom: -2px; width: 2px; background: #e1e4ef; }
	.ap-step.ap-last::before { display: none; }
	.ap-dot { flex: 0 0 auto; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
		font-weight: 700; font-size: 15px; background: #eef0f7; color: #8a90a8; border: 2px solid #e1e4ef; z-index: 1; }
	.ap-done .ap-dot { background: #0d8a8f; border-color: #0d8a8f; color: #fff; }
	.ap-current .ap-dot { background: #fff; border-color: #0d8a8f; color: #0d8a8f; box-shadow: 0 0 0 4px rgba(13,138,143,.15); }
	.ap-declined .ap-dot { background: #c62828; border-color: #c62828; color: #fff; }
	.ap-step.ap-done::before, .ap-step.ap-current::before { background: #0d8a8f; }
	.ap-body { display: flex; flex-direction: column; padding-top: 6px; }
	.ap-label { font-weight: 700; color: #1d2140; font-size: 15px; }
	.ap-current .ap-label { color: #0d8a8f; }
	.ap-pending .ap-label { color: #9aa0b4; font-weight: 600; }
	.ap-detail { color: #5e6580; font-size: 13px; margin-top: 2px; }
</style>
{/literal}

{include file="frontend/components/footer.tpl"}
