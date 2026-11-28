{**
 * plugins/generic/reviewArchive/templates/reviewArchiveTab.tpl
 *
 * Distributed under the GNU GPL v3.
 *
 * Content of the "Arsip Review" workflow tab.
 *}
<style>
	.pkp_review_archive {ldelim} padding: 1rem 0; {rdelim}
	.pkp_review_archive .ra_section {ldelim} margin-bottom: 1.5rem; background: #fff; border: 1px solid #e6e8ea; border-left: 5px solid #c7ccd1; border-radius: 6px; box-shadow: 0 1px 2px rgba(0,0,0,.08); overflow: hidden; {rdelim}
	.pkp_review_archive .ra_section > .ra_header {ldelim} padding: .75rem 1rem; border-bottom: 1px solid #eee; background: #f6f7f8; {rdelim}
	.pkp_review_archive .ra_header h4 {ldelim} margin: 0; font-size: .95rem; font-weight: 700; color: #333; {rdelim}
	.pkp_review_archive .ra_header p {ldelim} margin: .4rem 0 0; font-size: .85rem; color: #555; {rdelim}
	/* Per-section colour blocks */
	.pkp_review_archive .ra_statement {ldelim} border-left-color: #2d6cdf; {rdelim}
	.pkp_review_archive .ra_statement > .ra_header {ldelim} background: #eef3fe; {rdelim}
	.pkp_review_archive .ra_statement > .ra_header h4 {ldelim} color: #1b4ea0; {rdelim}
	.pkp_review_archive .ra_drive {ldelim} border-left-color: #0d8a8f; {rdelim}
	.pkp_review_archive .ra_drive > .ra_header {ldelim} background: #e6f5f5; {rdelim}
	.pkp_review_archive .ra_drive > .ra_header h4 {ldelim} color: #0b6e72; {rdelim}
	.pkp_review_archive .ra_disc {ldelim} border-left-color: #7b4ea8; {rdelim}
	.pkp_review_archive .ra_disc > .ra_header {ldelim} background: #f3edf9; {rdelim}
	.pkp_review_archive .ra_disc > .ra_header h4 {ldelim} color: #5f3a85; {rdelim}
	.pkp_review_archive .ra_act_section {ldelim} border-left-color: #c9871b; {rdelim}
	.pkp_review_archive .ra_act_section > .ra_header {ldelim} background: #fdf3e3; {rdelim}
	.pkp_review_archive .ra_act_section > .ra_header h4 {ldelim} color: #96600f; {rdelim}
	.pkp_review_archive .ra_sec_marked {ldelim} border-left-color: #2a9d4a; {rdelim}
	.pkp_review_archive .ra_sec_marked > .ra_header {ldelim} background: #ecf7ee; {rdelim}
	.pkp_review_archive .ra_sec_marked > .ra_header h4 {ldelim} color: #1f7a38; {rdelim}
	.pkp_review_archive .ra_sec_hidden {ldelim} border-left-color: #6b7a88; {rdelim}
	.pkp_review_archive .ra_sec_hidden > .ra_header {ldelim} background: #eef2f5; {rdelim}
	.pkp_review_archive .ra_sec_hidden > .ra_header h4 {ldelim} color: #4c5a66; {rdelim}
	.pkp_review_archive table {ldelim} width: 100%; border-collapse: collapse; font-size: .875rem; {rdelim}
	.pkp_review_archive th {ldelim} text-align: left; font-weight: 400; color: #555; padding: .5rem 1rem; border-bottom: 1px solid #ddd; {rdelim}
	.pkp_review_archive td {ldelim} padding: .75rem 1rem; border-bottom: 1px solid #eee; vertical-align: top; {rdelim}
	.pkp_review_archive td.ra_name {ldelim} word-break: break-word; {rdelim}
	.pkp_review_archive td.ra_empty {ldelim} text-align: center; font-style: italic; color: #777; {rdelim}
	.pkp_review_archive .ra_downloads a {ldelim} display: inline-block; margin: 0 .25rem .25rem 0; {rdelim}
	.pkp_review_archive .ra_body {ldelim} padding: 1rem; font-size: .875rem; line-height: 1.6; {rdelim}
	.pkp_review_archive .ra_body h5 {ldelim} margin: 1.25rem 0 .5rem; font-size: .875rem; {rdelim}
	.pkp_review_archive .ra_statement {ldelim} border-left: 4px solid #006798; {rdelim}
	.pkp_review_archive .ra_statement_note {ldelim} margin-top: 1rem; padding-top: 1rem; border-top: 1px dashed #ddd; {rdelim}
	.pkp_review_archive .ra_statement_text a {ldelim} word-break: break-all; {rdelim}
	.pkp_review_archive .ra_certificates {ldelim} margin: 0; padding-left: 1.25rem; {rdelim}
	.pkp_review_archive .ra_muted {ldelim} color: #666; {rdelim}
	.pkp_review_archive .ra_small {ldelim} font-size: .8rem; margin-top: 1rem; {rdelim}
	.pkp_review_archive .ra_edit {ldelim} margin-top: 1rem; {rdelim}
	.pkp_review_archive .ra_edit summary {ldelim} cursor: pointer; color: #006798; font-weight: 700; {rdelim}
	.pkp_review_archive .ra_statement_form {ldelim} margin-top: .75rem; {rdelim}
	.pkp_review_archive .ra_statement_form label {ldelim} display: block; font-weight: 700; margin-bottom: .25rem; {rdelim}
	.pkp_review_archive .ra_statement_form textarea {ldelim} width: 100%; box-sizing: border-box; font: inherit; padding: .5rem; {rdelim}
	.pkp_review_archive .ra_save_status {ldelim} margin-left: .5rem; color: #666; {rdelim}

	/* Google Drive review files */
	.pkp_review_archive .ra_drive .ra_header p {ldelim} margin-top: .35rem; {rdelim}
	.pkp_review_archive .ra_dv_meta {ldelim} font-size: .8rem; color: #555; padding: 0 1rem; margin: .25rem 0 .75rem; {rdelim}
	.pkp_review_archive .ra_dv_badge {ldelim} display: inline-block; background: #e6f0f5; color: #006798; border-radius: 10px; padding: .02rem .5rem; font-size: .72rem; margin-left: .35rem; vertical-align: middle; {rdelim}
	.pkp_review_archive .ra_dv_rev {ldelim} background: #eaf6ea; color: #2a7a2a; {rdelim}
	.pkp_review_archive details.ra_dv_group {ldelim} border: 1px solid #e3e3e3; border-left: 4px solid #9aa7b1; border-radius: 5px; margin: 0 1rem .75rem; overflow: hidden; background: #fff; {rdelim}
	.pkp_review_archive details.ra_dv_group[open] {ldelim} box-shadow: 0 1px 3px rgba(0,0,0,.06); {rdelim}
	.pkp_review_archive details.ra_dv_group.is_rev {ldelim} border-left-color: #2a7a2a; {rdelim}
	.pkp_review_archive details.ra_dv_group.is_log {ldelim} border-left-color: #d98a00; {rdelim}
	.pkp_review_archive summary.ra_dv_gh {ldelim} list-style: none; cursor: pointer; margin: 0; padding: .55rem .75rem; background: #f7f9fa; font-size: .85rem; font-weight: 700; display: flex; align-items: center; gap: .45rem; user-select: none; {rdelim}
	.pkp_review_archive summary.ra_dv_gh::-webkit-details-marker {ldelim} display: none; {rdelim}
	.pkp_review_archive summary.ra_dv_gh::before {ldelim} content: "\25B8"; color: #8a99a5; font-size: .8rem; transition: transform .15s; {rdelim}
	.pkp_review_archive details.ra_dv_group[open] > summary.ra_dv_gh::before {ldelim} transform: rotate(90deg); {rdelim}
	.pkp_review_archive details.ra_dv_group.is_log > summary.ra_dv_gh {ldelim} background: #fff7e6; {rdelim}
	.pkp_review_archive details.ra_dv_group.is_rev > summary.ra_dv_gh {ldelim} background: #f1f8f1; {rdelim}
	.pkp_review_archive .ra_dv_gname {ldelim} flex: 1; {rdelim}
	.pkp_review_archive .ra_dv_n {ldelim} color: #999; font-weight: 400; {rdelim}
	.pkp_review_archive ul.ra_dv_files {ldelim} list-style: none; margin: 0; padding: 0; {rdelim}
	.pkp_review_archive li.ra_dv_file {ldelim} display: flex; align-items: center; gap: .5rem; padding: .45rem .75rem; border-top: 1px solid #f1f1f1; font-size: .85rem; {rdelim}
	.pkp_review_archive li.ra_dv_file:first-child {ldelim} border-top: 0; {rdelim}
	.pkp_review_archive .ra_dv_fname {ldelim} flex: 1; word-break: break-word; {rdelim}
	.pkp_review_archive .ra_dv_sz {ldelim} color: #999; font-size: .78rem; white-space: nowrap; {rdelim}
	.pkp_review_archive .ra_dv_act {ldelim} white-space: nowrap; {rdelim}
	.pkp_review_archive .ra_dv_act button, .pkp_review_archive .ra_dv_act a.dl {ldelim} font-size: .78rem; padding: .2rem .55rem; border-radius: 3px; border: 1px solid #c3d4de; background: #fff; color: #006798; cursor: pointer; text-decoration: none; margin-left: .25rem; {rdelim}
	.pkp_review_archive .ra_dv_note {ldelim} padding: .75rem 1rem; color: #555; font-size: .85rem; {rdelim}
	.pkp_review_archive .ra_dv_edit {ldelim} padding: .25rem 1rem 1rem; {rdelim}
	.pkp_review_archive .ra_dv_edit summary {ldelim} cursor: pointer; color: #006798; font-size: .82rem; {rdelim}
	.pkp_review_archive .ra_dv_edit input[type=text] {ldelim} width: 100%; box-sizing: border-box; padding: .4rem; margin: .4rem 0; font: inherit; {rdelim}
	.ra_modal_bg {ldelim} position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 99999; display: none; {rdelim}
	.ra_modal_bg.open {ldelim} display: block; {rdelim}
	.ra_modal_box {ldelim} position: absolute; top: 3%; left: 50%; transform: translateX(-50%); width: 90%; max-width: 920px; height: 90%; background: #fff; border-radius: 5px; display: flex; flex-direction: column; overflow: hidden; {rdelim}
	.ra_modal_hd {ldelim} display: flex; align-items: center; gap: .5rem; padding: .5rem .75rem; border-bottom: 1px solid #ddd; {rdelim}
	.ra_modal_hd .t {ldelim} flex: 1; font-size: .85rem; font-weight: 700; word-break: break-word; {rdelim}
	.ra_modal_hd a, .ra_modal_hd button {ldelim} font-size: .8rem; cursor: pointer; {rdelim}
	.ra_modal_box iframe {ldelim} flex: 1; border: 0; width: 100%; {rdelim}

	/* Review discussions (collapsible, colour-coded per stage) */
	.pkp_review_archive details.ra_disc_thread {ldelim} border: 1px solid #e3e3e3; border-left: 4px solid #9aa7b1; border-radius: 5px; margin: 0 1rem .75rem; overflow: hidden; background: #fff; {rdelim}
	.pkp_review_archive details.ra_disc_thread[open] {ldelim} box-shadow: 0 1px 3px rgba(0,0,0,.06); {rdelim}
	.pkp_review_archive details.ra_disc_thread.ra_stg_pre {ldelim} border-left-color: #d98a00; {rdelim}
	.pkp_review_archive details.ra_disc_thread.ra_stg_review {ldelim} border-left-color: #006798; {rdelim}
	.pkp_review_archive details.ra_disc_thread.ra_stg_copyedit {ldelim} border-left-color: #2a7a2a; {rdelim}
	.pkp_review_archive details.ra_disc_thread.ra_stg_prod {ldelim} border-left-color: #7b4ea8; {rdelim}
	.pkp_review_archive summary.ra_disc_sum {ldelim} list-style: none; cursor: pointer; display: flex; align-items: center; gap: .5rem; padding: .55rem .75rem; background: #f7f9fa; font-size: .86rem; user-select: none; {rdelim}
	.pkp_review_archive summary.ra_disc_sum::-webkit-details-marker {ldelim} display: none; {rdelim}
	.pkp_review_archive summary.ra_disc_sum::before {ldelim} content: "\25B8"; color: #8a99a5; font-size: .8rem; transition: transform .15s; {rdelim}
	.pkp_review_archive details.ra_disc_thread[open] > summary.ra_disc_sum::before {ldelim} transform: rotate(90deg); {rdelim}
	.pkp_review_archive .ra_disc_stage {ldelim} flex: none; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; color: #fff; background: #9aa7b1; border-radius: 3px; padding: .08rem .45rem; {rdelim}
	.pkp_review_archive .ra_stg_pre .ra_disc_stage {ldelim} background: #d98a00; {rdelim}
	.pkp_review_archive .ra_stg_review .ra_disc_stage {ldelim} background: #006798; {rdelim}
	.pkp_review_archive .ra_stg_copyedit .ra_disc_stage {ldelim} background: #2a7a2a; {rdelim}
	.pkp_review_archive .ra_stg_prod .ra_disc_stage {ldelim} background: #7b4ea8; {rdelim}
	.pkp_review_archive .ra_disc_name {ldelim} flex: 1; font-weight: 700; color: #002c40; word-break: break-word; {rdelim}
	.pkp_review_archive .ra_disc_count {ldelim} flex: none; color: #888; font-size: .76rem; {rdelim}
	.pkp_review_archive .ra_disc_bd {ldelim} border-top: 1px solid #eee; {rdelim}
	.pkp_review_archive .ra_disc_part {ldelim} margin: 0; padding: .5rem .75rem; font-size: .82rem; color: #555; border-bottom: 1px dashed #eee; {rdelim}
	.pkp_review_archive ul.ra_disc_msgs {ldelim} list-style: none; margin: 0; padding: 0; {rdelim}
	.pkp_review_archive li.ra_disc_msg {ldelim} padding: .6rem .75rem; border-top: 1px solid #f1f1f1; font-size: .85rem; {rdelim}
	.pkp_review_archive li.ra_disc_msg:first-child {ldelim} border-top: 0; {rdelim}
	.pkp_review_archive .ra_disc_metline {ldelim} display: flex; gap: .5rem; align-items: baseline; margin-bottom: .2rem; {rdelim}
	.pkp_review_archive .ra_disc_from {ldelim} font-weight: 700; color: #002c40; {rdelim}
	.pkp_review_archive .ra_disc_date {ldelim} color: #999; font-size: .78rem; {rdelim}
	.pkp_review_archive .ra_disc_subj {ldelim} font-weight: 700; margin: .1rem 0; {rdelim}
	.pkp_review_archive .ra_disc_body {ldelim} line-height: 1.55; white-space: normal; {rdelim}
	.pkp_review_archive .ra_disc_body a {ldelim} word-break: break-all; {rdelim}
	.pkp_review_archive .ra_disc_att {ldelim} margin-top: .4rem; display: flex; flex-wrap: wrap; gap: .4rem; {rdelim}
	.pkp_review_archive .ra_disc_att a.dl {ldelim} font-size: .78rem; padding: .2rem .55rem; border-radius: 3px; border: 1px solid #c3d4de; background: #fff; color: #006798; text-decoration: none; {rdelim}

	/* Activity log (collapsible table) */
	.pkp_review_archive details.ra_act {ldelim} border: 1px solid #e3e3e3; border-left: 4px solid #d98a00; border-radius: 5px; margin: 0 1rem .75rem; overflow: hidden; background: #fff; {rdelim}
	.pkp_review_archive details.ra_act[open] {ldelim} box-shadow: 0 1px 3px rgba(0,0,0,.06); {rdelim}
	.pkp_review_archive summary.ra_act_sum {ldelim} list-style: none; cursor: pointer; display: flex; align-items: center; gap: .5rem; padding: .55rem .75rem; background: #fff7e6; font-size: .86rem; font-weight: 700; user-select: none; {rdelim}
	.pkp_review_archive summary.ra_act_sum::-webkit-details-marker {ldelim} display: none; {rdelim}
	.pkp_review_archive summary.ra_act_sum::before {ldelim} content: "\25B8"; color: #8a99a5; font-size: .8rem; transition: transform .15s; {rdelim}
	.pkp_review_archive details.ra_act[open] > summary.ra_act_sum::before {ldelim} transform: rotate(90deg); {rdelim}
	.pkp_review_archive .ra_act_name {ldelim} flex: 1; color: #002c40; {rdelim}
	.pkp_review_archive .ra_act_wrap {ldelim} max-height: 440px; overflow: auto; {rdelim}
	.pkp_review_archive table.ra_act_tbl {ldelim} width: 100%; border-collapse: collapse; font-size: .8rem; {rdelim}
	.pkp_review_archive table.ra_act_tbl th {ldelim} position: sticky; top: 0; background: #f7f9fa; text-align: left; padding: .4rem .6rem; border-bottom: 1px solid #ddd; font-weight: 700; white-space: nowrap; {rdelim}
	.pkp_review_archive table.ra_act_tbl td {ldelim} padding: .35rem .6rem; border-bottom: 1px solid #f1f1f1; vertical-align: top; {rdelim}
	.pkp_review_archive table.ra_act_tbl tr:nth-child(even) td {ldelim} background: #fafbfc; {rdelim}
</style>

<script>
	// Save the editor statement without leaving the tab.
	$(document).off('submit.reviewArchive').on('submit.reviewArchive', 'form.ra_statement_form', function(e) {ldelim}
		e.preventDefault();
		var $form = $(this), $status = $form.find('.ra_save_status'), $box = $form.closest('.ra_statement');
		$status.text($form.data('saving'));
		$.post($form.attr('action'), $form.serialize(), function(response) {ldelim}
			if (response && response.status && response.content) {ldelim}
				$box.replaceWith(response.content);
			{rdelim} else {ldelim}
				$status.text((response && response.content) || $form.data('failed'));
			{rdelim}
		{rdelim}, 'json').fail(function() {ldelim}
			$status.text($form.data('failed'));
		{rdelim});
	{rdelim});
</script>

{literal}
<script>
	(function() {
		var $doc = $(document);

		// Preview a Drive file in a modal iframe.
		$doc.off('click.raDrive').on('click.raDrive', '.ra_dv_view', function() {
			var fid = $(this).data('fid'), name = $(this).data('name') || '';
			if (!fid) return;
			$('#raPreviewTitle').text(name);
			$('#raPreviewOpen').attr('href', 'https://drive.google.com/file/d/' + fid + '/view');
			$('#raPreviewFrame').attr('src', 'https://drive.google.com/file/d/' + fid + '/preview');
			$('#raPreviewBg').addClass('open');
		});
		function raClose() {
			$('#raPreviewBg').removeClass('open');
			$('#raPreviewFrame').attr('src', 'about:blank');
		}
		$doc.off('click.raDriveClose').on('click.raDriveClose', '#raPreviewClose, #raPreviewBg', function(e) {
			if (e.target === this) raClose();
		});
		$doc.off('keyup.raDrive').on('keyup.raDrive', function(e) { if (e.key === 'Escape') raClose(); });

		// Save the manual per-article folder link.
		$doc.off('submit.raDrive').on('submit.raDrive', 'form.ra_dv_form', function(e) {
			e.preventDefault();
			var $form = $(this), $status = $form.find('.ra_dv_status');
			$status.text($form.data('saving'));
			$.post($form.attr('action'), $form.serialize(), function(response) {
				$status.text((response && response.status) ? $form.data('saved') : ($form.data('failed')));
			}, 'json').fail(function() { $status.text($form.data('failed')); });
		});

		// Save the pasted discussion-HTML archive.
		$doc.off('submit.raDisc').on('submit.raDisc', 'form.ra_disc_form', function(e) {
			e.preventDefault();
			var $form = $(this), $status = $form.find('.ra_disc_status');
			$status.text($form.data('saving'));
			$.post($form.attr('action'), $form.serialize(), function(response) {
				$status.text((response && response.status) ? $form.data('saved') : ($form.data('failed')));
			}, 'json').fail(function() { $status.text($form.data('failed')); });
		});

		// Save the pasted activity-log HTML.
		$doc.off('submit.raAct').on('submit.raAct', 'form.ra_act_form', function(e) {
			e.preventDefault();
			var $form = $(this), $status = $form.find('.ra_act_status');
			$status.text($form.data('saving'));
			$.post($form.attr('action'), $form.serialize(), function(response) {
				$status.text((response && response.status) ? $form.data('saved') : ($form.data('failed')));
			}, 'json').fail(function() { $status.text($form.data('failed')); });
		});
	})();
</script>
{/literal}

{function name=reviewArchiveRows files=[] emptyKey="" dateFormat="%Y-%m-%d"}
	{foreach from=$files item=file}
		<tr>
			<td class="ra_name">
				<span class="pkp_screen_reader">#{$file.id}</span>
				{$file.name|escape}
			</td>
			<td>{$file.stage|escape}</td>
			<td>{if $file.date}{$file.date|date_format:$dateFormat}{/if}</td>
			<td class="ra_downloads">
				{foreach from=$file.revisions item=revision}
					<a href="{$revision.url|escape}" class="pkpButton">
						{if $revision.latest}
							{translate key="plugins.generic.reviewArchive.download.latest"}
						{else}
							{translate key="plugins.generic.reviewArchive.download.revision" number=$revision.number}
						{/if}
					</a>
				{/foreach}
			</td>
		</tr>
	{foreachelse}
		<tr><td class="ra_empty" colspan="4">{translate key=$emptyKey}</td></tr>
	{/foreach}
{/function}

<div class="pkp_review_archive">

	{include file=$statementTemplate}

	{if $driveEnabled || $driveCanEdit}
	<div class="ra_section ra_drive">
		<div class="ra_header">
			<h4>Berkas Review (Google Drive)</h4>
			{if $driveMatched}
				<p class="ra_muted">
					Diambil otomatis dari folder{if $driveFolderName} <strong>{$driveFolderName|escape}</strong>{/if}{if $driveReason} <span class="ra_dv_badge">cocok via {$driveReason|escape}</span>{/if}{if $driveFolderUrl} &middot; <a href="{$driveFolderUrl|escape}" target="_blank" rel="noopener">buka folder di Drive</a>{/if}
				</p>
			{/if}
		</div>

		{if $driveReviewers}
			<div class="ra_dv_meta">Reviewer terdeteksi:{foreach from=$driveReviewers item=rv}<span class="ra_dv_badge ra_dv_rev">{$rv|escape}</span>{/foreach}</div>
		{/if}

		{if $driveGroups}
			{foreach from=$driveGroups item=g name=dgrp}
				<details class="ra_dv_group{if $g.isLog} is_log{elseif $g.isReviewer} is_rev{/if}"{if $smarty.foreach.dgrp.first} open{/if}>
					<summary class="ra_dv_gh">
						<span class="ra_dv_gname">{$g.name|escape}{if $g.isReviewer}<span class="ra_dv_badge ra_dv_rev">reviewer</span>{/if}{if $g.isLog}<span class="ra_dv_badge">activity log</span>{/if}</span>
						<span class="ra_dv_n">{$g.files|@count} berkas</span>
					</summary>
					<ul class="ra_dv_files">
						{foreach from=$g.files item=f}
							<li class="ra_dv_file">
								<span class="ra_dv_fname">{$f.name|escape}{if $f.isCert}<span class="ra_dv_badge">sertifikat</span>{/if}{if $f.isLog}<span class="ra_dv_badge">log</span>{/if}</span>
								{if $f.size}<span class="ra_dv_sz">{$f.size|escape}</span>{/if}
								<span class="ra_dv_act">
									{if $f.canPreview}<button type="button" class="ra_dv_view" data-fid="{$f.id|escape}" data-name="{$f.name|escape}">Lihat</button>{/if}
									{if $f.isGoogle}<a class="dl" href="{$f.openUrl|escape}" target="_blank" rel="noopener">Buka di Drive</a>{else}<a class="dl" href="{$f.dlUrl|escape}" target="_blank" rel="noopener">Unduh</a>{/if}
								</span>
							</li>
						{/foreach}
					</ul>
				</details>
			{/foreach}
		{/if}

		{if $driveMessage}
			<div class="ra_dv_note">{$driveMessage|escape}</div>
		{elseif !$driveEnabled}
			<div class="ra_dv_note">Fitur Google Drive belum aktif. Isi <em>Google API Key</em> dan <em>Folder kumpulan Drive</em> di pengaturan plugin Review Archive.</div>
		{/if}

		{if $driveCanEdit}
			<details class="ra_dv_edit"{if $driveMessage && !$driveMatched} open{/if}>
				<summary>Tempel tautan subfolder artikel ini (manual)</summary>
				<form class="ra_dv_form" method="post" action="{$driveSaveUrl|escape}" data-saving="Menyimpan…" data-saved="Tersimpan. Buka tab lain lalu kembali ke sini untuk memuat berkasnya." data-failed="Gagal menyimpan.">
					<input type="hidden" name="csrfToken" value="{$csrfToken|escape}">
					<input type="text" name="reviewArchiveDriveFolder" value="{$driveOverrideUrl|escape}" placeholder="https://drive.google.com/drive/folders/XXXX">
					<button type="submit" class="pkpButton">Simpan tautan</button>
					<span class="ra_dv_status ra_muted"></span>
				</form>
				<p class="ra_dv_meta">Dipakai jika pencocokan otomatis salah/tak ketemu. Kosongkan lalu simpan untuk kembali ke otomatis.</p>
			</details>
		{/if}

		<div class="ra_modal_bg" id="raPreviewBg">
			<div class="ra_modal_box">
				<div class="ra_modal_hd">
					<span class="t" id="raPreviewTitle"></span>
					<a id="raPreviewOpen" href="#" target="_blank" rel="noopener">Buka di Drive</a>
					<button type="button" id="raPreviewClose">Tutup</button>
				</div>
				<iframe id="raPreviewFrame" src="about:blank" referrerpolicy="no-referrer"></iframe>
			</div>
		</div>
	</div>
	{/if}

	{if $discussions || $discussionCanEdit}
	<div class="ra_section ra_disc">
		<div class="ra_header">
			<h4>Diskusi Review</h4>
			<p>Percakapan editor, penulis, dan reviewer beserta lampirannya, diarsipkan dari OJS.</p>
		</div>
		{foreach from=$discussions item=d name=dloop}
			<details class="ra_disc_thread ra_stg_{$d.stageClass}"{if $smarty.foreach.dloop.first} open{/if}>
				<summary class="ra_disc_sum">
					{if $d.stage}<span class="ra_disc_stage">{$d.stage|escape}</span>{/if}
					<span class="ra_disc_name">{$d.title|escape}{if $d.indexOnly && $d.closed} <span class="ra_dv_badge">ditutup</span>{/if}</span>
					{if $d.indexOnly}<span class="ra_disc_count">daftar</span>{else}<span class="ra_disc_count">{$d.messages|@count} pesan</span>{/if}
				</summary>
				<div class="ra_disc_bd">
					{if $d.indexOnly}
						<p class="ra_disc_part">
							{if $d.from}<strong>Dibuat oleh:</strong> {$d.from|escape}{/if}{if $d.date} &middot; {$d.date|escape}{/if}{if $d.replies != ''} &middot; Balasan: {$d.replies|escape}{/if}
						</p>
						{if $d.link}<p class="ra_disc_part"><a href="{$d.link|escape}" target="_blank" rel="noopener">Buka diskusi di OJS</a> <span class="ra_muted">— daftar saja; isi pesan tidak termuat. Tempel panel diskusinya untuk pesan lengkap.</span></p>{/if}
					{else}
						{if $d.participants}
							<p class="ra_disc_part"><strong>Peserta:</strong> {foreach from=$d.participants item=p name=pp}{$p|escape}{if !$smarty.foreach.pp.last}, {/if}{/foreach}</p>
						{/if}
						<ul class="ra_disc_msgs">
							{foreach from=$d.messages item=m}
								<li class="ra_disc_msg">
									<div class="ra_disc_metline"><span class="ra_disc_from">{$m.from|escape}</span>{if $m.date}<span class="ra_disc_date">{$m.date|date_format:"%Y-%m-%d %H:%M"}</span>{/if}</div>
									{if $m.title}<div class="ra_disc_subj">{$m.title|escape}</div>{/if}
									{if $m.bodyHtml}<div class="ra_disc_body">{$m.bodyHtml}</div>{/if}
									{if $m.attachments}
										<div class="ra_disc_att">
											{foreach from=$m.attachments item=a}{if $a.url}<a class="dl" href="{$a.url|escape}">{$a.name|escape}</a>{else}<span class="ra_dv_badge" title="Lampiran lama — unduh dari Google Drive">{$a.name|escape}</span>{/if}{/foreach}
										</div>
									{/if}
								</li>
							{/foreach}
						</ul>
					{/if}
				</div>
			</details>
		{/foreach}

		{if !$discussions}
			<div class="ra_dv_note">Tidak ada diskusi di OJS untuk artikel ini. Jika artikel ini hasil migrasi, diskusinya mungkin tidak ikut terbawa — tempel HTML diskusi dari OJS lama di bawah, atau lihat folder Google Drive.</div>
		{/if}

		{if $discussionCanEdit}
			<details class="ra_dv_edit"{if !$discussions} open{/if}>
				<summary>Tempel diskusi dari OJS (HTML)</summary>
				<p class="ra_dv_meta">Buka diskusi di OJS (mis. "Revisi Kembali"), klik kanan &rarr; <em>Inspect</em> pada panel diskusi, salin elemen panelnya (yang memuat Participants + Messages), lalu tempel di sini. Bisa tempel <strong>beberapa diskusi sekaligus</strong> (mis. Review lalu Copyediting) — tempel panel-panelnya berurutan, tiap panel jadi thread sendiri. Plugin juga mengenali HTML <strong>daftar diskusi</strong> (tabel "Review Discussions") dan menampilkannya sebagai indeks (judul, pembuat, tanggal, tautan) — namun daftar tidak memuat isi pesan, jadi untuk pesan lengkap tempel panel tiap diskusinya. Kosongkan lalu simpan untuk menghapus.</p>
				<form class="ra_disc_form" method="post" action="{$discussionSaveUrl|escape}" data-saving="Menyimpan…" data-saved="Tersimpan. Buka tab lain lalu kembali ke sini untuk melihat hasilnya." data-failed="Gagal menyimpan.">
					<input type="hidden" name="csrfToken" value="{$csrfToken|escape}">
					<textarea name="reviewArchiveDiscussionText" rows="6" style="width:100%;box-sizing:border-box;font:inherit;padding:.5rem;" placeholder="Tempel HTML diskusi dari OJS di sini…">{$discussionText|escape}</textarea>
					<button type="submit" class="pkpButton">Simpan diskusi</button>
					<span class="ra_disc_status ra_muted"></span>
				</form>
			</details>
		{/if}
	</div>
	{/if}

	{if $activityRows || $activityCanEdit}
	<div class="ra_section ra_act_section">
		<div class="ra_header">
			<h4>Log Aktivitas</h4>
			<p>Riwayat aktivitas submission, diarsipkan dari OJS.</p>
		</div>
		{if $activityRows}
			<details class="ra_act" open>
				<summary class="ra_act_sum"><span class="ra_act_name">Riwayat aktivitas</span><span class="ra_disc_count">{$activityCount} entri</span></summary>
				<div class="ra_act_wrap">
					<table class="ra_act_tbl">
						<thead><tr>{foreach from=$activityColumns item=c}<th>{$c|escape}</th>{/foreach}</tr></thead>
						<tbody>
							{foreach from=$activityRows item=row}
								<tr>{foreach from=$row item=cell}<td>{$cell|escape}</td>{/foreach}</tr>
							{/foreach}
						</tbody>
					</table>
				</div>
			</details>
		{else}
			<div class="ra_dv_note">Belum ada activity log untuk artikel ini. Jika artikel migrasi, tempel HTML activity log dari OJS lama di bawah.</div>
		{/if}
		{if $activityCanEdit}
			<details class="ra_dv_edit"{if !$activityRows} open{/if}>
				<summary>Tempel Activity Log dari OJS (HTML)</summary>
				<p class="ra_dv_meta">Buka "Activity log" submission di OJS, klik kanan &rarr; <em>Inspect</em> pada tabelnya, salin elemen tabel (atau seluruh panelnya), lalu tempel di sini. Plugin membaca kolom dan barisnya otomatis. Kosongkan lalu simpan untuk menghapus.</p>
				<form class="ra_act_form" method="post" action="{$activitySaveUrl|escape}" data-saving="Menyimpan…" data-saved="Tersimpan. Buka tab lain lalu kembali ke sini untuk melihat hasilnya." data-failed="Gagal menyimpan.">
					<input type="hidden" name="csrfToken" value="{$csrfToken|escape}">
					<textarea name="reviewArchiveActivityLog" rows="6" style="width:100%;box-sizing:border-box;font:inherit;padding:.5rem;" placeholder="Tempel HTML activity log di sini…">{$activityText|escape}</textarea>
					<button type="submit" class="pkpButton">Simpan log</button>
					<span class="ra_act_status ra_muted"></span>
				</form>
			</details>
		{/if}
	</div>
	{/if}

	<div class="ra_section ra_sec_marked">
		<div class="ra_header">
			<h4>{translate key="plugins.generic.reviewArchive.marked.title"}</h4>
			<p>{translate key="plugins.generic.reviewArchive.marked.description" marker=$reviewMarker|escape}</p>
		</div>
		<table>
			<thead>
				<tr>
					<th>{translate key="plugins.generic.reviewArchive.column.file"}</th>
					<th>{translate key="plugins.generic.reviewArchive.column.stage"}</th>
					<th>{translate key="plugins.generic.reviewArchive.column.date"}</th>
					<th>{translate key="plugins.generic.reviewArchive.column.download"}</th>
				</tr>
			</thead>
			<tbody>
				{call name=reviewArchiveRows files=$markedFiles dateFormat=$dateFormatShort emptyKey="plugins.generic.reviewArchive.marked.empty"}
			</tbody>
		</table>
	</div>

	<div class="ra_section ra_sec_hidden">
		<div class="ra_header">
			<h4>{translate key="plugins.generic.reviewArchive.hidden.title"}</h4>
			<p>{translate key="plugins.generic.reviewArchive.hidden.description"}</p>
		</div>
		<table>
			<thead>
				<tr>
					<th>{translate key="plugins.generic.reviewArchive.column.file"}</th>
					<th>{translate key="plugins.generic.reviewArchive.column.stage"}</th>
					<th>{translate key="plugins.generic.reviewArchive.column.date"}</th>
					<th>{translate key="plugins.generic.reviewArchive.column.download"}</th>
				</tr>
			</thead>
			<tbody>
				{call name=reviewArchiveRows files=$hiddenFiles dateFormat=$dateFormatShort emptyKey="plugins.generic.reviewArchive.hidden.empty"}
			</tbody>
		</table>
	</div>

</div>
