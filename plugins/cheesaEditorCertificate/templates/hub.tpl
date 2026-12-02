{**
 * plugins/generic/cheesaEditorCertificate/templates/hub.tpl
 * Halaman menu verifikasi (publik) — di dalam tema jurnal.
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated="Verify Certificate"}

<div class="page page_verify_hub">
	<div class="container">
		<h1>Certificate Authenticity Verification</h1>
		<p>Choose the type of certificate you want to check, then enter the verification code printed on the document.</p>

		<div class="cec-hub">
			<a class="cec-hub-card cec-rev" href="{$ecReviewerUrl|escape}">
				<span class="cec-hub-badge">&#128100;</span>
				<span class="cec-hub-title">Reviewer Certificate</span>
				<span class="cec-hub-desc">Verify the Assignment Letter / Certificate issued to article reviewers. Codes start with <b>RC-</b>.</span>
				<span class="cec-hub-btn">Verify Reviewer &rarr;</span>
			</a>
			<a class="cec-hub-card cec-edi" href="{$ecEditorUrl|escape}">
				<span class="cec-hub-badge">&#9998;</span>
				<span class="cec-hub-title">Editor Certificate</span>
				<span class="cec-hub-desc">Verify the Assignment Letter / Certificate issued to editors &amp; section editors. Codes start with <b>EC-</b>.</span>
				<span class="cec-hub-btn">Verify Editor &rarr;</span>
			</a>
		</div>

		<p class="cec-hub-note">The verification code is printed at the bottom of each Assignment Letter / Certificate.</p>
	</div>
</div>

{literal}
<style>
	.page_verify_hub .container { max-width: 880px; }
	.cec-hub { display: flex; flex-wrap: wrap; gap: 16px; margin: 18px 0 8px; }
	.cec-hub-card { flex: 1 1 320px; display: block; background: #fff; border: 1px solid #e4e7f0; border-radius: 16px;
		padding: 24px 22px; text-decoration: none; color: #1d2140; box-shadow: 0 1px 3px rgba(3,2,113,.06); transition: transform .15s, box-shadow .15s, border-color .15s; }
	.cec-hub-card:hover { transform: translateY(-3px); box-shadow: 0 12px 26px rgba(3,2,113,.14); border-color: #c9cde3; }
	.cec-hub-badge { display: inline-block; width: 50px; height: 50px; line-height: 50px; text-align: center; border-radius: 13px; color: #fff; font-size: 24px; margin-bottom: 14px; }
	.cec-rev .cec-hub-badge { background: #0d8a8f; }
	.cec-edi .cec-hub-badge { background: #ed991f; }
	.cec-hub-title { display: block; font-size: 18px; font-weight: 700; color: #030271; margin-bottom: 6px; }
	.cec-hub-desc { display: block; font-size: 14px; color: #5e6580; line-height: 1.55; margin-bottom: 18px; }
	.cec-hub-btn { display: inline-block; padding: 10px 18px; border-radius: 10px; background: #030271; color: #fff; font-weight: 700; font-size: 14px; }
	.cec-hub-card:hover .cec-hub-btn { background: #1b1a8f; }
	.cec-hub-note { text-align: center; color: #777; font-size: 13px; margin-top: 14px; }
</style>
{/literal}

{include file="frontend/components/footer.tpl"}
