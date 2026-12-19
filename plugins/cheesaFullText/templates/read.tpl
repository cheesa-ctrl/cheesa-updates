{**
 * plugins/generic/cheesaFullText/templates/read.tpl
 * Halaman baca teks lengkap, tata letak ala PLOS:
 *   kepala artikel (lencana, judul, penulis + afiliasi, tanggal, DOI) + tab Article/Authors/Metrics,
 *   daftar isi lengket di kiri, isi di tengah, panel aksi (PDF, sitasi, bagikan, statistik) di kanan,
 *   deretan gambar + lightbox, rujukan bernomor yang bisa diklik, kotak sitasi (salin/RIS/BibTeX).
 *}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{if $ftNotFound}Full Text{else}{$ftTitle|escape}{/if} — {$ftJournal|escape}</title>
{if !$ftNotFound}
<link rel="stylesheet" href="{$ftCssUrl|escape}">
{if $ftM}
<meta name="citation_title" content="{$ftM.title|escape}">
{foreach from=$ftM.authors item=a}<meta name="citation_author" content="{$a.name|escape}">
{/foreach}
<meta name="citation_journal_title" content="{$ftM.journal|escape}">
{if $ftM.doi}<meta name="citation_doi" content="{$ftM.doi|escape}">{/if}
{if $ftM.publishedIso}<meta name="citation_publication_date" content="{$ftM.publishedIso|escape}">{/if}
{if $ftM.pdfUrl}<meta name="citation_pdf_url" content="{$ftM.pdfUrl|escape}">{/if}
<link rel="canonical" href="{$ftM.articleUrl|escape}">
{/if}
{/if}
{literal}
<style>
:root{--navy:#030271;--navy2:#1b1a8c;--accent:#ed991f;--line:#e2e5ee;--muted:#5d6480;--ink:#1d2140;--bg:#f4f5f9;--soft:#f7f8fc;--sans:"Open Sans","Segoe UI",system-ui,-apple-system,Roboto,Arial,sans-serif;}
*{box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:70px}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.7 var(--sans)}
a{color:var(--navy2)}
button{font-family:inherit}
[hidden]{display:none!important}

/* bilah atas */
.jbar{position:sticky;top:0;z-index:40;height:54px;display:flex;align-items:center;gap:10px;padding:0 16px;background:var(--navy);color:#fff;box-shadow:0 2px 10px rgba(3,2,113,.2)}
.jbar .jname{flex:1;min-width:0;color:#fff;text-decoration:none;font:700 15px/1.2 var(--sans);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.jbar .jname small{display:block;font-weight:400;font-size:11.5px;opacity:.75}
.ib{display:inline-grid;place-items:center;min-width:34px;height:34px;padding:0 10px;border:1px solid rgba(255,255,255,.32);border-radius:8px;background:transparent;color:#fff;font:600 13px var(--sans);text-decoration:none;cursor:pointer;white-space:nowrap}
.ib:hover{background:rgba(255,255,255,.1)}
#tocBtn{display:none}

/* kepala artikel */
.hero{background:#fff;border-bottom:1px solid var(--line)}
.hero-in{max-width:1240px;margin:0 auto;padding:22px 24px 0}
.badges{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 12px}
.badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px;font:700 11.5px/1.5 var(--sans);letter-spacing:.02em;background:var(--soft);color:var(--muted);border:1px solid var(--line)}
.badge.oa{background:#fff4e3;color:#a35c00;border-color:#f6d7a8}
.badge.sec{background:var(--navy);color:#fff;border-color:var(--navy)}
h1.title{margin:0 0 12px;font:700 clamp(23px,3vw,32px)/1.25 var(--sans);color:#11123a;letter-spacing:-.01em}
.authors{margin:0;padding:0;list-style:none;font-size:15.5px;line-height:1.9}
.authors li{display:inline}
.authors li:not(:last-child)::after{content:", "}
.au{font-weight:600;color:var(--ink)}
.authors sup{font-size:.7em;color:var(--muted);margin-left:1px}
.orcid{display:inline-block;width:15px;height:15px;vertical-align:-2px;margin-left:3px}
.mail{margin-left:3px;text-decoration:none;font-size:.9em}
.affbtn{margin:6px 0 0;padding:0;border:0;background:none;color:var(--navy2);font:600 13.5px var(--sans);cursor:pointer}
.affs{margin:8px 0 0;padding:10px 14px;list-style:none;background:var(--soft);border-radius:8px;font-size:13.5px;line-height:1.55;color:#3a4060}
.affs li{margin:2px 0}.affs sup{color:var(--accent);font-weight:700;margin-right:4px}
.meta{display:flex;flex-wrap:wrap;gap:4px 16px;margin:14px 0 0;font-size:13.5px;color:var(--muted)}
.meta b{color:var(--ink);font-weight:600}
.tabs{display:flex;gap:2px;margin:18px 0 0;overflow-x:auto}
.tabs button{padding:11px 18px;border:0;border-bottom:3px solid transparent;background:none;color:var(--muted);font:700 14px var(--sans);cursor:pointer;white-space:nowrap}
.tabs button:hover{color:var(--navy)}
.tabs button[aria-selected=true]{color:var(--navy);border-bottom-color:var(--accent)}

/* tata letak 3 kolom */
.grid{max-width:1240px;margin:0 auto;padding:22px 24px 80px;display:grid;grid-template-columns:220px minmax(0,1fr) 270px;gap:28px;align-items:start}
.toc{position:sticky;top:76px;max-height:calc(100vh - 96px);overflow-y:auto;font-size:13.5px}
.toc h2{margin:0 0 8px;font:800 11px/1 var(--sans);letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.toc ol{list-style:none;margin:0;padding:0;border-left:2px solid var(--line)}
.toc a{display:block;margin-left:-2px;padding:5px 10px;border-left:2px solid transparent;color:#3a4060;text-decoration:none;line-height:1.35}
.toc a:hover{color:var(--navy)}
.toc a.on{border-left-color:var(--accent);color:var(--navy);font-weight:700}
.toc .l3 a{padding-left:22px;font-size:12.5px}.toc .l4 a{padding-left:34px;font-size:12px;color:var(--muted)}
main.col{min-width:0;background:#fff;border:1px solid var(--line);border-radius:12px;padding:26px 34px 40px}
.side{position:sticky;top:76px;display:flex;flex-direction:column;gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px}
.card h3{margin:0 0 10px;font:800 11px/1 var(--sans);letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:11px 14px;border-radius:9px;border:1px solid var(--line);background:#fff;color:var(--navy);font:700 14px var(--sans);text-decoration:none;cursor:pointer}
.btn:hover{border-color:var(--navy)}
.btn.pri{background:var(--accent);border-color:var(--accent);color:#fff}
.btn.pri:hover{filter:brightness(.95)}
.btn svg{width:17px;height:17px;flex:none}
.acts{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.acts .btn{flex-direction:column;gap:3px;padding:9px 4px;font-size:12px}
.mets{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.met{padding:10px;border-radius:9px;background:var(--soft);text-align:center}
.met b{display:block;font:800 22px/1.1 var(--sans);color:var(--navy)}
.met span{font-size:12px;color:var(--muted)}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{padding:3px 10px;border-radius:999px;background:var(--soft);border:1px solid var(--line);font-size:12.5px;color:#3a4060}
.issue a{font-weight:700;text-decoration:none}

/* isi artikel */
.prevbar{background:#fff6e6;border:1px solid #f0d49a;color:#8a5a00;border-radius:8px;padding:.55rem .85rem;margin:0 0 16px;font-size:13px}
.blk-h{margin:0 0 .6em;padding-bottom:.3em;font:700 1.3em/1.3 var(--sans);color:var(--navy);border-bottom:2px solid var(--line)}
.figstrip{margin:0 0 26px}
.figstrip .row{display:flex;gap:10px;overflow-x:auto;padding-bottom:6px}
.figstrip button{flex:0 0 auto;width:118px;padding:0;border:1px solid var(--line);border-radius:8px;background:#fff;cursor:zoom-in;overflow:hidden;text-align:left}
.figstrip img{display:block;width:100%;height:84px;object-fit:contain;background:var(--soft)}
.figstrip span{display:block;padding:4px 7px;font:700 11.5px var(--sans);color:var(--navy)}
.abstract p{margin:0 0 .8em}
.info{margin:22px 0 30px;padding:16px 18px;background:var(--soft);border:1px solid var(--line);border-radius:10px;font-size:13.5px;line-height:1.6}
.info p{margin:0 0 .45em}.info p:last-child{margin:0}
.info b{color:var(--ink)}
.ftcontent{font-size:var(--ftfs,1em)}
.ftcontent.cft h2,.ftcontent.cft h3,.ftcontent.cft h4{font-family:var(--sans);color:var(--navy);line-height:1.3;text-align:left}
.ftcontent.cft h2{margin:1.8em 0 .6em;padding-bottom:.3em;font-size:1.3em;border-bottom:2px solid var(--line)}
.ftcontent.cft h3{margin:1.4em 0 .5em;font-size:1.12em}
.ftcontent.cft h4{margin:1.2em 0 .4em;font-size:1em}
.ftcontent p{text-align:left}
.ftcontent .cft-fig img{cursor:zoom-in}
.figdl{margin:.4em 0 0;font:600 12.5px var(--sans);color:var(--muted)}
.figdl a{margin-left:6px}
.refx{display:inline-flex;gap:10px;margin-left:6px;font:600 12px var(--sans)}
.refx a{text-decoration:none;color:var(--navy2)}
.refx a:hover{text-decoration:underline}
a.cit{color:var(--navy2);font-weight:600;text-decoration:none;border-bottom:1px dotted currentColor}
.tip{position:absolute;z-index:60;max-width:400px;padding:10px 12px;border-radius:8px;background:#fff;border:1px solid var(--line);border-top:3px solid var(--accent);box-shadow:0 16px 34px -14px rgba(3,2,113,.45);font:13px/1.5 var(--sans)}
.tip p{margin:0 0 .4em}.tip p:last-child{margin:0}
.tip .cft-ref-label{position:static;margin-right:4px}

/* panel Authors / Metrics */
.aucard{display:flex;gap:12px;padding:14px 0;border-bottom:1px solid var(--line)}
.aucard:last-child{border:0}
.avatar{flex:none;width:42px;height:42px;border-radius:50%;display:grid;place-items:center;background:var(--navy);color:#fff;font:700 15px var(--sans)}
.aucard h3{margin:0;font:700 15.5px var(--sans)}
.aucard p{margin:2px 0 0;font-size:13.5px;color:#3a4060}
.bigmets{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:8px}
.bigmets .met{padding:18px}.bigmets .met b{font-size:30px}

/* lightbox & dialog */
.lb{position:fixed;inset:0;z-index:100;display:flex;flex-direction:column;background:rgba(10,12,30,.92);color:#fff}
.lb-top{display:flex;align-items:center;gap:10px;padding:10px 14px}
.lb-top .t{flex:1;font:700 14px var(--sans)}
.lb-img{flex:1;min-height:0;display:flex;align-items:center;justify-content:center;padding:0 56px}
.lb-img img{max-width:100%;max-height:100%;background:#fff;border-radius:4px}
.lb-cap{max-height:28vh;overflow:auto;padding:12px 20px 18px;font-size:13.5px;line-height:1.55;background:rgba(0,0,0,.35)}
.lb-cap b{color:var(--accent)}
.lb-cap a{color:#cfd3ff}
.lb-nav{position:absolute;top:50%;transform:translateY(-50%);width:42px;height:42px;border-radius:50%;border:0;background:rgba(255,255,255,.14);color:#fff;font-size:22px;cursor:pointer}
.lb-nav.p{left:10px}.lb-nav.n{right:10px}
.dlg{position:fixed;inset:0;z-index:100;display:grid;place-items:center;padding:16px;background:rgba(10,12,30,.55)}
.dlg-box{width:min(560px,100%);background:#fff;border-radius:14px;padding:20px 22px;box-shadow:0 20px 50px rgba(0,0,0,.3)}
.dlg-box h2{margin:0 0 12px;font:700 18px var(--sans);color:var(--navy)}
.cite-text{padding:12px 14px;background:var(--soft);border:1px solid var(--line);border-radius:8px;font-size:14px;line-height:1.55}
.dlg-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
.dlg-row .btn{width:auto;flex:1 1 auto;padding:9px 12px;font-size:13px}
.share-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:120;padding:9px 16px;border-radius:999px;background:#11123a;color:#fff;font:600 13px var(--sans)}
.notfound{max-width:40rem;margin:60px auto;padding:0 20px}

/* layar sedang: daftar isi jadi laci */
@media (max-width:1180px){
	.grid{grid-template-columns:minmax(0,1fr) 260px}
	#tocBtn{display:inline-grid}
	.toc{position:fixed;top:54px;left:0;bottom:0;z-index:35;width:290px;max-height:none;padding:18px 14px;background:#fff;border-right:1px solid var(--line);box-shadow:6px 0 24px rgba(0,0,0,.12);transform:translateX(-105%);transition:transform .22s ease}
	body.toc-open .toc{transform:none}
}
/* layar kecil: satu kolom, panel aksi di atas isi */
@media (max-width:860px){
	.hero-in{padding:18px 16px 0}
	.grid{grid-template-columns:minmax(0,1fr);padding:14px 12px 60px;gap:14px}
	.side{position:static;order:-1}
	.side .card.hide-sm{display:none}
	main.col{padding:18px 16px 30px;border-radius:10px}
	.jbar .sz{display:none}
	.lb-img{padding:0 8px}
}
@media print{
	.jbar,.tabs,.toc,.side,.figstrip,.affbtn,.refx,.figdl{display:none!important}
	.grid{display:block;padding:0}main.col{border:0;padding:0}
	body{background:#fff}
	.affs{display:block!important}
}
</style>
{/literal}
</head>
<body>
{if $ftNotFound}
	<div class="jbar"><a class="jname" href="{$ftBaseUrl|escape}">{$ftJournal|escape}</a></div>
	<div class="notfound"><h1>Full text not available</h1><p>The full text you requested is not available.</p><p><a href="{$ftBaseUrl|escape}">← Back to {$ftJournal|escape}</a></p></div>
{else}
<header class="jbar">
	<button class="ib" id="tocBtn" type="button" aria-label="Table of contents">☰</button>
	<a class="jname" href="{if $ftM}{$ftM.homeUrl|escape}{else}{$ftBaseUrl|escape}{/if}">{$ftJournal|escape}{if $ftM && $ftM.issueLabel}<small>{$ftM.issueLabel|escape}</small>{/if}</a>
	<span class="sz"><button class="ib" type="button" id="ftMinus" aria-label="Smaller text">A−</button> <button class="ib" type="button" id="ftPlus" aria-label="Larger text">A+</button></span>
	<a class="ib" href="{$ftArticleUrl|escape}">Article page</a>
</header>

<div class="hero"><div class="hero-in">
	<div class="badges">
		<span class="badge oa">🔓 Open Access</span>
		<span class="badge">Peer-reviewed</span>
		{if $ftM && $ftM.section}<span class="badge sec">{$ftM.section|escape}</span>{/if}
	</div>
	<h1 class="title" id="ft-top">{if $ftM}{$ftM.titleHtml nofilter}{else}{$ftTitle|escape}{/if}</h1>
	{if $ftM && $ftM.authors}
		<ul class="authors">
			{foreach from=$ftM.authors item=a}
				<li><span class="au">{$a.name|escape}</span>{if $a.aff}<sup>{$a.aff}</sup>{/if}{if $a.orcid}<a href="{$a.orcid|escape}" target="_blank" rel="noopener" title="ORCID"><svg class="orcid" viewBox="0 0 24 24" aria-label="ORCID"><circle cx="12" cy="12" r="12" fill="#a6ce39"/><path fill="#fff" d="M7.3 6.6a.9.9 0 1 1 0 1.8.9.9 0 0 1 0-1.8zM6.6 9.7h1.4v8H6.6zm3.4 0h3.7c3.5 0 5 2.5 5 4s-1.6 4-5 4H10zm1.4 1.3v5.4h2.3c3 0 3.6-2.2 3.6-2.7 0-.8-.5-2.7-3.6-2.7z"/></svg></a>{/if}{if $a.corr && $a.email}<a class="mail" href="mailto:{$a.email|escape}" title="Corresponding author">✉</a>{/if}</li>
			{/foreach}
		</ul>
		{if $ftM.affs}
			<button class="affbtn" id="affBtn" type="button" aria-expanded="false">Show affiliations ▾</button>
			<ol class="affs" id="affs" hidden>
				{foreach from=$ftM.affs item=af name=af}<li><sup>{$smarty.foreach.af.iteration}</sup>{$af|escape}</li>{/foreach}
				{foreach from=$ftM.authors item=a}{if $a.corr && $a.email}<li>✉ Corresponding author: <a href="mailto:{$a.email|escape}">{$a.email|escape}</a></li>{/if}{/foreach}
			</ol>
		{/if}
	{/if}
	{if $ftM}
		<div class="meta">
			{if $ftM.published}<span>Published: <b>{$ftM.published|escape}</b></span>{/if}
			{if $ftM.issueLabel}<span><a href="{$ftM.issueUrl|escape}">{$ftM.issueLabel|escape}</a></span>{/if}
			{if $ftM.pages}<span>Pages <b>{$ftM.pages|escape}</b></span>{/if}
			{if $ftM.doi}<span>DOI: <a href="https://doi.org/{$ftM.doi|escape}" target="_blank" rel="noopener">https://doi.org/{$ftM.doi|escape}</a></span>{/if}
		</div>
	{elseif $ftStats}<div class="meta">{$ftStats|escape}</div>{/if}
	<div class="tabs" role="tablist">
		<button type="button" role="tab" aria-selected="true" data-tab="article">Article</button>
		{if $ftM && $ftM.authors}<button type="button" role="tab" aria-selected="false" data-tab="authors">Authors</button>{/if}
		{if $ftM && $ftM.views !== null}<button type="button" role="tab" aria-selected="false" data-tab="metrics">Metrics</button>{/if}
		{if $ftM}<button type="button" role="tab" aria-selected="false" data-act="cite">Cite</button>{/if}
	</div>
</div></div>

<div class="grid">
	<nav class="toc" id="toc" aria-label="Table of contents">
		<h2>Jump to</h2>
		<ol>
			{if $ftM && $ftM.abstract}<li class="l2"><a href="#ft-abstract">Abstract</a></li>{/if}
			{foreach from=$ftToc item=t}<li class="l{$t[2]}"><a href="#{$t[0]|escape}">{$t[1]|escape}</a></li>{/foreach}
		</ol>
	</nav>

	<main class="col" id="ftMain">
		<div data-panel="article">
			{if $ftPreview}<div class="prevbar">Preview — this full text is <b>not active</b> yet, so the public cannot see it.</div>{/if}
			<div class="figstrip" id="figstrip" hidden><h2 class="blk-h">Figures</h2><div class="row"></div></div>
			{if $ftM && $ftM.abstract}
				<section id="ft-abstract" class="abstract"><h2 class="blk-h">Abstract</h2>{$ftM.abstract nofilter}</section>
			{/if}
			{if $ftM}
				<div class="info">
					<p><b>Citation:</b> {$ftM.citation|escape}</p>
					{if $ftM.received || $ftM.accepted || $ftM.published}<p>{if $ftM.received}<b>Received:</b> {$ftM.received|escape}; {/if}{if $ftM.accepted}<b>Accepted:</b> {$ftM.accepted|escape}; {/if}{if $ftM.published}<b>Published:</b> {$ftM.published|escape}{/if}</p>{/if}
					<p><b>Copyright:</b> © {$ftM.copyrightYear|escape} {if $ftM.copyrightHolder}{$ftM.copyrightHolder|escape}{else}The Authors{/if}.{if $ftM.licenseUrl} This is an open access article distributed under the terms of the <a href="{$ftM.licenseUrl|escape}" target="_blank" rel="noopener">{$ftM.licenseName|escape}</a> license.{/if}</p>
					{if $ftM.keywords}<p><b>Keywords:</b> {foreach from=$ftM.keywords item=k name=kw}{$k|escape}{if !$smarty.foreach.kw.last}; {/if}{/foreach}</p>{/if}
				</div>
			{/if}
			<div class="ftcontent cft"{if $ftHasTex} data-cft-tex="1"{/if}>{$ftContent nofilter}</div>
		</div>

		{if $ftM && $ftM.authors}
		<div data-panel="authors" hidden>
			<h2 class="blk-h">Authors</h2>
			{foreach from=$ftM.authors item=a}
				<div class="aucard">
					<div class="avatar">{$a.initials|escape}</div>
					<div>
						<h3>{$a.name|escape}{if $a.corr} <span class="badge" style="margin-left:6px">Corresponding author</span>{/if}</h3>
						{if $a.affText}<p>{$a.affText|escape}</p>{/if}
						{if $a.corr && $a.email}<p>✉ <a href="mailto:{$a.email|escape}">{$a.email|escape}</a></p>{/if}
						{if $a.orcid}<p>ORCID: <a href="{$a.orcid|escape}" target="_blank" rel="noopener">{$a.orcid|escape}</a></p>{/if}
					</div>
				</div>
			{/foreach}
		</div>
		{/if}

		{if $ftM && $ftM.views !== null}
		<div data-panel="metrics" hidden>
			<h2 class="blk-h">Metrics</h2>
			<div class="bigmets">
				<div class="met"><b>{$ftM.views|escape}</b><span>Article views</span></div>
				<div class="met"><b>{$ftM.downloads|escape}</b><span>Downloads</span></div>
			</div>
			<p style="font-size:13px;color:var(--muted)">Counts follow the journal's COUNTER statistics.</p>
			{if $ftM.doi}<p style="font-size:13.5px">Citations: <a href="https://badge.dimensions.ai/details/doi/{$ftM.doi|escape}" target="_blank" rel="noopener">Dimensions</a> · <a href="https://scholar.google.com/scholar?q={$ftM.doi|escape:'url'}" target="_blank" rel="noopener">Google Scholar</a></p>{/if}
		</div>
		{/if}
	</main>

	<aside class="side">
		{if $ftM && $ftM.pdfUrl}
			<a class="btn pri" href="{$ftM.pdfUrl|escape}"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 3v10.6l3.6-3.6 1.4 1.4-6 6-6-6 1.4-1.4 3.6 3.6V3zM5 19h14v2H5z"/></svg>Download PDF</a>
		{/if}
		<div class="acts">
			<button class="btn" type="button" data-act="print"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M7 3h10v4H7zM5 8h14a2 2 0 0 1 2 2v6h-4v4H7v-4H3v-6a2 2 0 0 1 2-2zm4 7v3h6v-3z"/></svg>Print</button>
			{if $ftM}<button class="btn" type="button" data-act="cite"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M6 7h5v5H8.5c0 2 1 3 2.5 3.4V18c-3.2-.4-5-2.7-5-6zm7 0h5v5h-2.5c0 2 1 3 2.5 3.4V18c-3.2-.4-5-2.7-5-6z"/></svg>Cite</button>{/if}
			<button class="btn" type="button" data-act="share"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M18 16a3 3 0 0 0-2.4 1.2l-6.7-3.4a3 3 0 0 0 0-1.6l6.7-3.4A3 3 0 1 0 15 7l-6.7 3.4a3 3 0 1 0 0 3.2L15 17a3 3 0 1 0 3-1z"/></svg>Share</button>
		</div>
		{if $ftM && $ftM.views !== null}
			<div class="card hide-sm"><h3>Metrics</h3><div class="mets">
				<div class="met"><b>{$ftM.views|escape}</b><span>Views</span></div>
				<div class="met"><b>{$ftM.downloads|escape}</b><span>Downloads</span></div>
			</div></div>
		{/if}
		{if $ftM && $ftM.keywords}
			<div class="card hide-sm"><h3>Keywords</h3><div class="chips">{foreach from=$ftM.keywords item=k}<span class="chip">{$k|escape}</span>{/foreach}</div></div>
		{/if}
		{if $ftM && $ftM.issueLabel}
			<div class="card hide-sm issue"><h3>Published in</h3><a href="{$ftM.issueUrl|escape}">{$ftM.journal|escape}</a><div style="font-size:13px;color:var(--muted)">{$ftM.issueLabel|escape}{if $ftM.issn} · ISSN {$ftM.issn|escape}{/if}</div></div>
		{/if}
	</aside>
</div>

<div class="lb" id="lb" hidden role="dialog" aria-modal="true" aria-label="Figure viewer">
	<div class="lb-top"><span class="t" id="lbT"></span><a class="ib" id="lbDl" href="#" target="_blank" rel="noopener">Open original</a><button class="ib" type="button" id="lbX" aria-label="Close">✕</button></div>
	<div class="lb-img"><img id="lbImg" alt=""></div>
	<div class="lb-cap" id="lbCap"></div>
	<button class="lb-nav p" type="button" id="lbP" aria-label="Previous figure">‹</button><button class="lb-nav n" type="button" id="lbN" aria-label="Next figure">›</button>
</div>

<div class="dlg" id="dlgCite" hidden role="dialog" aria-modal="true" aria-labelledby="citeH"><div class="dlg-box">
	<h2 id="citeH">Cite this article</h2>
	<div class="cite-text" id="citeText">{if $ftM}{$ftM.citation|escape}{/if}</div>
	<div class="dlg-row">
		<button class="btn" type="button" data-act="copycite">Copy</button>
		<button class="btn" type="button" data-act="ris">Download RIS</button>
		<button class="btn" type="button" data-act="bib">Download BibTeX</button>
		<button class="btn" type="button" data-close>Close</button>
	</div>
</div></div>

<div class="dlg" id="dlgShare" hidden role="dialog" aria-modal="true" aria-labelledby="shareH"><div class="dlg-box">
	<h2 id="shareH">Share this article</h2>
	<div class="share-grid" id="shareGrid"></div>
	<div class="dlg-row"><button class="btn" type="button" data-act="copylink">Copy link</button><button class="btn" type="button" data-close>Close</button></div>
</div></div>

<script>window.CFT_META={$ftMetaJson nofilter};</script>
{literal}
<script>
(function(){
	var D=document, B=D.body, M=window.CFT_META||{}, content=D.querySelector('.ftcontent');
	function $(s,r){return (r||D).querySelector(s);} function $$(s,r){return [].slice.call((r||D).querySelectorAll(s));}
	function toast(t){var e=D.createElement('div');e.className='toast';e.textContent=t;B.appendChild(e);setTimeout(function(){e.remove();},1800);}
	function copy(t){ if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t).then(function(){toast('Copied');});}
		else{var a=D.createElement('textarea');a.value=t;B.appendChild(a);a.select();try{D.execCommand('copy');toast('Copied');}catch(e){}a.remove();} }
	function save(name,type,text){var b=new Blob([text],{type:type});var a=D.createElement('a');a.href=URL.createObjectURL(b);a.download=name;B.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove();},500);}

	/* ukuran huruf */
	var fs=1; try{fs=parseFloat(localStorage.getItem('cftFs'))||1;}catch(e){}
	function applyFs(){content.style.setProperty('--ftfs',fs+'em');try{localStorage.setItem('cftFs',fs);}catch(e){}}
	var plus=$('#ftPlus'),minus=$('#ftMinus');
	if(plus)plus.onclick=function(){fs=Math.min(1.5,+(fs+.1).toFixed(2));applyFs();};
	if(minus)minus.onclick=function(){fs=Math.max(.8,+(fs-.1).toFixed(2));applyFs();};
	applyFs();

	/* afiliasi */
	var ab=$('#affBtn'); if(ab)ab.onclick=function(){var l=$('#affs');l.hidden=!l.hidden;ab.setAttribute('aria-expanded',!l.hidden);ab.textContent=l.hidden?'Show affiliations ▾':'Hide affiliations ▴';};

	/* tab */
	function showTab(name){
		$$('.tabs [data-tab]').forEach(function(b){b.setAttribute('aria-selected',b.getAttribute('data-tab')===name);});
		$$('[data-panel]').forEach(function(p){p.hidden=p.getAttribute('data-panel')!==name;});
		$('#toc').style.visibility=name==='article'?'':'hidden';
	}
	$$('.tabs [data-tab]').forEach(function(b){b.onclick=function(){showTab(b.getAttribute('data-tab'));var g=$('.grid');window.scrollTo({top:Math.max(0,g.offsetTop-60),behavior:'smooth'});};});

	/* daftar isi: laci + penanda bab aktif */
	var toc=$('#toc'), tb=$('#tocBtn');
	if(tb)tb.onclick=function(e){e.stopPropagation();B.classList.toggle('toc-open');};
	D.addEventListener('click',function(e){if(B.classList.contains('toc-open')&&!toc.contains(e.target))B.classList.remove('toc-open');});
	var links=$$('a',toc), targets=links.map(function(a){return {a:a,el:D.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)))};}).filter(function(t){return t.el;});
	links.forEach(function(a){a.addEventListener('click',function(){B.classList.remove('toc-open');showTab('article');});});
	function spy(){var y=window.scrollY+90,best=null;targets.forEach(function(t){if(t.el.getBoundingClientRect().top+window.scrollY<=y)best=t;});
		links.forEach(function(a){a.classList.remove('on');}); if(best){best.a.classList.add('on');}}
	window.addEventListener('scroll',function(){requestAnimationFrame(spy);},{passive:true}); spy();

	/* gambar: deretan thumbnail, tautan unduh, lightbox */
	var figs=$$('figure.cft-fig',content).filter(function(f){return $('img',f);});
	var strip=$('#figstrip');
	figs.forEach(function(f,i){
		var img=$('img',f), lab=$('figcaption b',f), name=lab?lab.textContent.trim().replace(/[.:]$/,''):'Figure '+(i+1);
		var b=D.createElement('button');b.type='button';b.innerHTML='<img alt="" loading="lazy"><span></span>';
		$('img',b).src=img.getAttribute('src'); $('span',b).textContent=name; b.onclick=function(){openLb(i);};
		$('.row',strip).appendChild(b);
		var zoom=img.closest('a')||img; zoom.addEventListener('click',function(e){e.preventDefault();openLb(i);});
		var cap=$('figcaption',f), dl=D.createElement('div');dl.className='figdl';
		dl.innerHTML='Download: <a target="_blank" rel="noopener">Full-size image</a>'; $('a',dl).href=img.getAttribute('src');
		if(cap)cap.appendChild(dl);else f.appendChild(dl);
	});
	if(figs.length)strip.hidden=false;
	var lb=$('#lb'),cur=0;
	function openLb(i){cur=(i+figs.length)%figs.length;var f=figs[cur],img=$('img',f),cap=$('figcaption',f),lab=$('figcaption b',f);
		$('#lbImg').src=img.getAttribute('src');$('#lbDl').href=img.getAttribute('src');
		$('#lbT').textContent=(lab?lab.textContent.trim():'Figure '+(cur+1))+'  ('+(cur+1)+'/'+figs.length+')';
		var c=cap?cap.cloneNode(true):null;if(c){var x=$('.figdl',c);if(x)x.remove();}$('#lbCap').innerHTML=c?c.innerHTML:'';
		lb.hidden=false;B.style.overflow='hidden';$('#lbP').hidden=$('#lbN').hidden=figs.length<2;}
	function closeLb(){lb.hidden=true;B.style.overflow='';}
	$('#lbX').onclick=closeLb;$('#lbP').onclick=function(){openLb(cur-1);};$('#lbN').onclick=function(){openLb(cur+1);};
	lb.addEventListener('click',function(e){if(e.target===lb||e.target.classList.contains('lb-img'))closeLb();});
	D.addEventListener('keydown',function(e){
		if(!lb.hidden){if(e.key==='Escape')closeLb();if(e.key==='ArrowLeft')openLb(cur-1);if(e.key==='ArrowRight')openLb(cur+1);}
		else if(e.key==='Escape')$$('.dlg').forEach(function(d){d.hidden=true;});
	});

	/* rujukan: tautan View Article / Google Scholar + nomor [n] di teks bisa diklik */
	$$('.cft-ref-list > li',content).forEach(function(li){if(!li.textContent.replace(/[\s\u00a0\u2000-\u200b\u2060\ufeff]+/g,'').replace(/^\[?\d+[\].)]?$/,''))li.remove();});
	var refs=$$('.cft-ref-list > li',content);
	refs.forEach(function(li){
		var txt=li.textContent.replace(/^\s*(\[\d+\]|\d+[.)])\s*/,'').replace(/\s+/g,' ').trim(), x=D.createElement('span');x.className='refx';
		var m=txt.match(/\b(10\.\d{4,9}\/[^\s"<>]+[^\s"<>.,;)\]])/), has=li.querySelector('a[href*="doi.org"]');
		if(m&&!has)x.innerHTML+='<a target="_blank" rel="noopener" href="https://doi.org/'+encodeURI(m[1])+'">View Article</a>';
		var q=txt.replace(/https?:\/\/\S+/g,'').slice(0,250);
		x.innerHTML+='<a target="_blank" rel="noopener" href="https://scholar.google.com/scholar?q='+encodeURIComponent(q)+'">Google Scholar</a>';
		li.appendChild(x);
	});
	if(refs.length){
		var byNum={};refs.forEach(function(li,i){var l=li.querySelector('.cft-ref-label'),n=l?parseInt(l.textContent.replace(/\D/g,''),10):i+1;byNum[n||i+1]=li;});
		var walker=D.createTreeWalker(content,NodeFilter.SHOW_TEXT,{acceptNode:function(n){
			if(!/\[\s*\d/.test(n.nodeValue))return NodeFilter.FILTER_REJECT;
			var p=n.parentNode;if(p.closest('.cft-refs,a,math,h2,h3,h4'))return NodeFilter.FILTER_REJECT;return NodeFilter.FILTER_ACCEPT;}});
		var nodes=[];while(walker.nextNode())nodes.push(walker.currentNode);
		nodes.forEach(function(n){
			var html=n.nodeValue.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/\[(\s*\d+(?:\s*[,;–—-]\s*\d+)*\s*)\]/g,function(all,inner){
				var nums=[];inner.split(/[,;]/).forEach(function(p){var r=p.split(/[–—-]/).map(function(s){return parseInt(s,10);});
					if(r.length===2&&r[1]>=r[0]&&r[1]-r[0]<50){for(var k=r[0];k<=r[1];k++)nums.push(k);}else nums.push(r[0]);});
				if(!nums.length||!nums.every(function(k){return byNum[k];}))return all;
				return '<a class="cit" href="#'+byNum[nums[0]].id+'" data-refs="'+nums.join(',')+'">'+all+'</a>';});
			if(html.indexOf('class="cit"')<0)return;
			var s=D.createElement('span');s.innerHTML=html;var fr=D.createDocumentFragment();while(s.firstChild)fr.appendChild(s.firstChild);n.parentNode.replaceChild(fr,n);
		});
		var tip=null;function hide(){if(tip){tip.remove();tip=null;}}
		function show(a){hide();tip=D.createElement('div');tip.className='tip';
			a.getAttribute('data-refs').split(',').forEach(function(k){var li=byNum[k],p=D.createElement('p'),c=li.cloneNode(true),x=c.querySelector('.refx');if(x)x.remove();p.innerHTML=c.innerHTML;tip.appendChild(p);});
			B.appendChild(tip);var r=a.getBoundingClientRect(),w=Math.min(400,window.innerWidth-20);tip.style.width=w+'px';
			tip.style.left=Math.max(10,Math.min(window.innerWidth-w-10,r.left+window.scrollX-20))+'px';tip.style.top=(r.bottom+window.scrollY+8)+'px';}
		content.addEventListener('mouseover',function(e){var a=e.target.closest('a.cit');if(a)show(a);});
		content.addEventListener('mouseout',function(e){if(e.target.closest('a.cit'))hide();});
		window.addEventListener('scroll',hide,{passive:true});
	}

	/* sitasi & bagikan */
	var url=M.url||location.href.split('#')[0];
	function ris(){var L=['TY  - JOUR','TI  - '+M.title];(M.authors||[]).forEach(function(a){L.push('AU  - '+a.family+(a.given&&a.given!==a.family?', '+a.given:''));});
		L.push('JO  - '+M.journal);if(M.abbr)L.push('J2  - '+M.abbr);if(M.year)L.push('PY  - '+M.year);if(M.volume)L.push('VL  - '+M.volume);if(M.number)L.push('IS  - '+M.number);
		if(M.pages){var p=M.pages.split(/[-–]/);L.push('SP  - '+p[0]);if(p[1])L.push('EP  - '+p[1]);}
		if(M.doi)L.push('DO  - '+M.doi);if(M.issn)L.push('SN  - '+M.issn);if(M.publisher)L.push('PB  - '+M.publisher);L.push('UR  - '+url);
		(M.keywords||[]).forEach(function(k){L.push('KW  - '+k);});if(M.abstract)L.push('AB  - '+M.abstract);L.push('ER  - ');return L.join('\r\n')+'\r\n';}
	function bib(){var a=(M.authors||[]),key=((a[0]&&a[0].family)||'article').replace(/[^A-Za-z]/g,'')+(M.year||'');
		function f(k,v){return v?'  '+k+' = {'+String(v).replace(/[{}]/g,'')+'},\n':'';}
		return '@article{'+key+',\n'+f('title',M.title)+f('author',a.map(function(x){return x.family+(x.given&&x.given!==x.family?', '+x.given:'');}).join(' and '))
			+f('journal',M.journal)+f('year',M.year)+f('volume',M.volume)+f('number',M.number)+f('pages',(M.pages||'').replace(/[-–]/,'--'))+f('doi',M.doi)+f('issn',M.issn)+f('publisher',M.publisher)+f('url',url)+f('keywords',(M.keywords||[]).join(', '))+'}\n';}
	function openDlg(id){$$('.dlg').forEach(function(d){d.hidden=true;});$(id).hidden=false;}
	$$('.dlg').forEach(function(d){d.addEventListener('click',function(e){if(e.target===d||e.target.hasAttribute('data-close'))d.hidden=true;});});
	var sg=$('#shareGrid'),t=encodeURIComponent(M.title||D.title),u=encodeURIComponent(url);
	[['X / Twitter','https://twitter.com/intent/tweet?text='+t+'&url='+u],['Facebook','https://www.facebook.com/sharer/sharer.php?u='+u],['LinkedIn','https://www.linkedin.com/sharing/share-offsite/?url='+u],
	 ['WhatsApp','https://wa.me/?text='+t+'%20'+u],['Telegram','https://t.me/share/url?url='+u+'&text='+t],['Email','mailto:?subject='+t+'&body='+u]].forEach(function(s){
		var a=D.createElement('a');a.className='btn';a.target='_blank';a.rel='noopener';a.href=s[1];a.textContent=s[0];sg.appendChild(a);});
	D.addEventListener('click',function(e){var b=e.target.closest('[data-act]');if(!b)return;var act=b.getAttribute('data-act');
		if(act==='print')window.print();
		else if(act==='cite')openDlg('#dlgCite');
		else if(act==='share'){if(navigator.share&&window.matchMedia('(max-width:860px)').matches){navigator.share({title:M.title||D.title,url:url}).catch(function(){});}else openDlg('#dlgShare');}
		else if(act==='copycite')copy(M.citation||$('#citeText').textContent.trim());
		else if(act==='copylink')copy(url);
		else if(act==='ris')save('citation.ris','application/x-research-info-systems',ris());
		else if(act==='bib')save('citation.bib','application/x-bibtex',bib());
	});
})();
</script>
{/literal}
{if $ftHasTex}{literal}
<script>window.MathJax={tex:{inlineMath:[['\\(','\\)']],displayMath:[['\\[','\\]'],['$$','$$']]},svg:{fontCache:'global'}};</script>
<script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js"></script>
{/literal}{/if}
{/if}
</body>
</html>
