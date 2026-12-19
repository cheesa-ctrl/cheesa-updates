{**
 * plugins/themes/cheesaNovelty/templates/frontend/pages/article.tpl
 * Halaman artikel CHEESA (satu aturan untuk semua artikel): tata letak ala PLOS bernuansa CHEESA.
 * - Metadata ($ftM) disiapkan tema (CheesaNoveltyThemePlugin::prepareArticlePage).
 * - Isi teks lengkap ($ftContent, $ftToc) ditambahkan plugin CHEESA Full Text bila DOCX sudah dikonversi;
 *   tanpa itu halaman tetap sama, hanya tanpa isi teks lengkap.
 * - Bila metadata gagal dibaca, dipakai tampilan bawaan OJS (article_details.tpl).
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$publication->getLocalizedFullTitle()|escape}
{if !$ftM}
<div class="page page_article">
	{if $section}
		{include file="frontend/components/breadcrumbs_article.tpl" currentTitle=$section->getLocalizedTitle()}
	{else}
		{include file="frontend/components/breadcrumbs_article.tpl" currentTitleKey="article.article"}
	{/if}
	{include file="frontend/objects/article_details.tpl"}
	{call_hook name="Templates::Article::Footer::PageFooter"}
</div>
{else}

{literal}
<style>
.cfa{--navy:#030271;--navy2:#1b1a8c;--accent:#ed991f;--line:#e4e7f1;--muted:#5d6480;--ink:#1d2140;--soft:#f6f7fc;
	container-type:inline-size;color:var(--ink);font-size:16px;line-height:1.7;margin:0 0 30px}
.cfa *{box-sizing:border-box}
/* netralkan gaya tema di dalam halaman ini */
.cfa h1,.cfa h2,.cfa h3,.cfa h4,.cfa h5{font-family:inherit;text-transform:none;letter-spacing:normal;text-shadow:none;background:none}
.cfa h1::after,.cfa h2::after,.cfa h3::after{display:none}
.cfa h1{border:0!important;padding:0!important;text-decoration:none}
.cfa h2,.cfa h3,.cfa h4,.cfa h5{text-align:left!important}
.cfa ul,.cfa ol{margin:0;padding:0}
.cfa li{list-style:none;margin:0;padding:0}
.cfa li::before{content:none}
.cfa .ftcontent ol.cft-ref-list>li{list-style:none}
.cfa .ftcontent ul:not([class]),.cfa .ftcontent ol:not([class]){padding-left:1.4em}
.cfa .ftcontent ul:not([class])>li{list-style:disc}.cfa .ftcontent ol:not([class])>li{list-style:decimal}
.cfa button{margin:0;min-height:0;min-width:0;box-shadow:none;text-transform:none;letter-spacing:normal;font-family:inherit;line-height:1.3;width:auto;height:auto}
.cfa img{max-width:100%;height:auto}
.cfa figure{margin-left:0;margin-right:0}
.cfa table{margin:0}
.cfa p{margin-top:0}
.cfa [hidden]{display:none!important}
.cfa a{color:var(--navy2)}
/* jurnal: halaman artikel memakai lebar penuh (tanpa blok sidebar jurnal) */
body:has(.cfa) .pkp_structure_sidebar,body:has(.cfa) .ch-sb-left,body:has(.cfa) .ch-sb-right{display:none!important}
.cfa{position:relative;z-index:31}
.pkp_structure_content:has(.cfa) .pkp_structure_main{width:100%!important;max-width:none!important;float:none!important;padding-left:0;padding-right:0}
.pkp_structure_content:has(.cfa) .pkp_structure_main::before,.pkp_structure_content:has(.cfa) .pkp_structure_main::after{display:none}

/* ---------- navigasi (breadcrumb) ---------- */
.cfa-crumbs{display:flex;flex-wrap:wrap;align-items:center;gap:4px 2px;margin:0 0 14px;padding:10px 16px;background:#fff;border:1px solid var(--line);border-radius:12px;font-size:12.5px;font-weight:600;letter-spacing:.06em;text-transform:uppercase}
.cfa-crumbs a{display:inline-flex;align-items:center;gap:6px;color:var(--navy)!important;text-decoration:none!important;padding:3px 6px;border-radius:6px}
.cfa-crumbs a:hover{background:var(--soft)}
.cfa-crumbs svg{width:15px;height:15px;flex:none}
.cfa-crumbs .sep{color:#b7bccd;font-weight:400;padding:0 2px}
.cfa-crumbs .cur{color:var(--muted);padding:3px 6px}

/* ---------- kepala artikel: navy + pola heksagon khas CHEESA ---------- */
.cfa-hero{position:relative;overflow:hidden;border-radius:18px;padding:26px 28px 0;color:#fff;
	background:radial-gradient(120% 140% at 100% 0%,#3b3bd1 0%,rgba(59,59,209,0) 55%),linear-gradient(135deg,#030271 0%,#14138a 60%,#1f1fa6 100%);
	box-shadow:0 18px 40px -24px rgba(3,2,113,.65)}
.cfa-hero::before{content:"";position:absolute;inset:0;opacity:.13;pointer-events:none;
	background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='98' viewBox='0 0 56 98'%3E%3Cpath d='M28 66L0 50V17L28 1l28 16v33L28 66zm0 32L0 82V66l28 16 28-16v16L28 98z' fill='none' stroke='%23ffffff' stroke-width='1.2'/%3E%3C/svg%3E");background-size:56px 98px}
.cfa-hero::after{content:"";position:absolute;right:-60px;bottom:-60px;width:220px;height:220px;opacity:.12;pointer-events:none;
	background:#fff;clip-path:polygon(25% 6%,75% 6%,100% 50%,75% 94%,25% 94%,0 50%)}
.cfa-hero>*{position:relative;z-index:1}
.cfa-top{display:flex;align-items:flex-start;gap:12px;margin:0 0 12px}
.cfa-badges{display:flex;flex-wrap:wrap;gap:6px;margin:0;flex:1}
.cfa-cm{flex:none;align-self:flex-start;display:flex;align-items:center;justify-content:center;padding:5px 7px;background:transparent;border:1.5px solid rgba(255,255,255,.55);border-radius:10px;backdrop-filter:blur(2px);transition:border-color .15s,background .15s}
.cfa-cm:hover{border-color:var(--accent);background:rgba(255,255,255,.08)}
.cfa .cfa-cm img{max-width:none!important;width:auto!important;height:28px!important;max-height:none;display:block}
.cfa .cfa-cm a{min-width:0;display:block;line-height:0}
.cfa-cm a{display:inline-flex;align-items:center}
.cfa-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 11px;border-radius:999px;font-size:11.5px;font-weight:700;letter-spacing:.02em;line-height:1.6;
	background:rgba(255,255,255,.12);color:#fff;border:1px solid rgba(255,255,255,.28)}
.cfa-badge.oa{background:var(--accent);border-color:var(--accent);color:#fff}
.cfa-hero h1{margin:0 0 14px;color:#fff;font-size:clamp(22px,3.2cqi,31px);line-height:1.28;font-weight:800;letter-spacing:-.01em}
.cfa-authorsbox{padding:12px 16px;border-radius:12px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.18)}
.cfa-authors{margin:0;padding:0;list-style:none;font-size:15px;line-height:2}
.cfa-authors li{display:inline}
.cfa-authors li:not(:last-child)::after{content:", "}
.cfa-au{font-weight:700;color:#fff}
.cfa-authors sup{font-size:.68em;opacity:.8;margin-left:1px}
.cfa-flag{width:18px;height:13px;margin-left:5px;vertical-align:-1px;border-radius:2px;box-shadow:0 0 0 1px rgba(255,255,255,.4)}
.cfa-orcid{display:inline-block;width:16px;height:16px;vertical-align:-3px;margin-left:4px}
.cfa-mail{display:inline-grid;place-items:center;width:18px;height:18px;margin-left:4px;border-radius:50%;background:rgba(255,255,255,.2);color:#fff!important;font-size:11px;text-decoration:none;vertical-align:1px}
.cfa-affs{margin:6px 0 0;padding:0;list-style:none;font-size:13px;line-height:1.55;color:rgba(255,255,255,.85)}
.cfa-affs sup{color:var(--accent);font-weight:700;margin-right:4px}
.cfa-dates{display:flex;flex-wrap:wrap;align-items:stretch;margin:18px -28px 0;padding:14px 28px;background:#fff;color:var(--ink);gap:10px 0;border-top:3px solid var(--accent)}
.cfa-step{display:flex;flex-direction:column;padding-right:18px;margin-right:18px;border-right:1px solid var(--line)}
.cfa-step:last-of-type{border-right:0}
.cfa-step small{font-size:10.5px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--muted)}
.cfa-step b{font-size:14px;color:var(--navy)}
.cfa-doi{display:flex;flex-direction:column;margin-left:auto;font-size:13.5px}
.cfa-doi small{font-size:10.5px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:var(--muted)}
.cfa-doi a{font-weight:700;text-decoration:none;word-break:break-all}

/* ---------- tab ---------- */
.cfa-tabs{display:flex;gap:2px;margin:14px 0 0;padding:0 6px;overflow-x:auto;background:#fff;border:1px solid var(--line);border-radius:12px}
.cfa .cfa-tabs button{padding:12px 16px;border:0;border-radius:0;border-bottom:3px solid transparent;background:none;color:var(--muted);font:inherit;font-size:14px;font-weight:700;cursor:pointer;white-space:nowrap}
.cfa .cfa-tabs button:hover{color:var(--navy);background:none}
.cfa .cfa-tabs button[aria-selected=true]{color:var(--navy);border-bottom-color:var(--accent)}

/* ---------- tata letak 3 kolom (menyesuaikan lebar kolom tema) ---------- */
.cfa-grid{display:grid;grid-template-columns:205px minmax(0,1fr) 265px;gap:22px;align-items:start;margin-top:18px}
.cfa-toc{position:sticky;top:90px;max-height:calc(100vh - 110px);overflow-y:auto;font-size:13.5px;padding:14px 12px;background:#fff;border:1px solid var(--line);border-radius:12px}
.cfa-toc h2,.cfa-card h3{margin:0 0 10px!important;padding:0!important;border:0!important;font-size:11px!important;font-weight:800;line-height:1!important;letter-spacing:.08em;text-transform:uppercase;color:var(--navy)!important}
.cfa-toc ol{list-style:none;margin:0;padding:0;border-left:2px solid var(--line)}
.cfa-toc li{margin:0}
.cfa-toc a{display:block;margin-left:-2px;padding:5px 10px;border-left:2px solid transparent;color:#3a4060;text-decoration:none;line-height:1.35}
.cfa-toc a:hover{color:var(--navy)}
.cfa-toc a.on{border-left-color:var(--accent);color:var(--navy);font-weight:700;background:linear-gradient(90deg,rgba(237,153,31,.1),transparent)}
.cfa-toc .l3 a{padding-left:20px;font-size:12.5px}.cfa-toc .l4 a{padding-left:30px;font-size:12px;color:var(--muted)}
.cfa-tocbtn{display:none}
.cfa-toci{display:none;margin:0 0 22px;border:1px solid var(--line);border-left:4px solid var(--accent);border-radius:10px;background:#fff}
.cfa-toci summary{cursor:pointer;padding:11px 14px;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--navy);list-style:none}
.cfa-toci summary::-webkit-details-marker{display:none}
.cfa-toci summary::after{content:"▾";float:right;transition:transform .2s}
.cfa-toci:not([open]) summary::after{transform:rotate(-90deg)}
.cfa-toci ol{padding:0 14px 12px!important;columns:2;column-gap:24px}
.cfa-toci li{break-inside:avoid}
.cfa-toci a{display:block;padding:4px 0;color:#2b3152;text-decoration:none;font-size:14px;line-height:1.35}
.cfa-toci a:hover{color:var(--navy)}
.cfa-toci .l3 a{padding-left:14px;font-size:13px}.cfa-toci .l4 a{padding-left:26px;font-size:12.5px;color:var(--muted)}
.cfa-main{min-width:0;background:#fff;border:1px solid var(--line);border-radius:14px;padding:26px 30px 36px}
.cfa-side{position:sticky;top:90px;display:flex;flex-direction:column;gap:12px}
.cfa-card{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px}
.cfa-card.crossmark{text-align:center}
.cfa .cfa-btn,.cfa-dlg .cfa-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:11px 14px;border-radius:10px;border:1px solid var(--line);background:#fff;color:var(--navy)!important;font:inherit;font-size:14px;font-weight:700;text-decoration:none!important;cursor:pointer;line-height:1.3}
.cfa .cfa-btn:hover{border-color:var(--navy);background:#fff}
.cfa .cfa-btn.pri{background:var(--navy);border-color:var(--navy);color:#fff!important;box-shadow:0 8px 18px -10px rgba(3,2,113,.7)}
.cfa .cfa-btn.pri:hover{background:var(--navy2)}
.cfa-btn svg{width:17px;height:17px;flex:none}
.cfa-acts{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.cfa .cfa-acts .cfa-btn{flex-direction:column;gap:3px;padding:9px 4px;font-size:12px}
.cfa-mets{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.cfa-met{padding:10px;border-radius:10px;background:var(--soft);text-align:center}
.cfa-met b{display:block;font-size:22px;font-weight:800;line-height:1.1;color:var(--navy)}
.cfa-met span{font-size:12px;color:var(--muted)}
.cfa-dimb{display:flex;align-items:center;gap:12px;margin-top:10px;padding:10px 12px;border-radius:10px;background:var(--soft);text-decoration:none!important;color:var(--ink)!important;transition:background .15s}
.cfa-dimb:hover{background:#eef0fa}
.cfa-ring{position:relative;flex:none;display:grid;place-items:center;width:46px;height:46px;border-radius:50%;
	background:conic-gradient(#4f6bed 0 25%,#ed991f 0 45%,#2bb673 0 65%,#e0457b 0 80%,#7c5cd6 0 100%);transition:filter .2s}
.cfa-ring::before{content:"";position:absolute;inset:5px;border-radius:50%;background:#fff}
.cfa-ring b{position:relative;font-size:15px;font-weight:800;color:var(--navy)}
.cfa-ring.zero{filter:grayscale(1);opacity:.55}
.cfa-dimt{display:flex;flex-direction:column;line-height:1.3;min-width:0}
.cfa-dimt b{font-size:14px;color:var(--navy)}
.cfa-dimt small{font-size:11.5px;color:var(--muted)}
.cfa-dimb.big{margin:14px 0 10px;padding:14px 16px}
.cfa-dimb.big .cfa-ring{width:64px;height:64px}.cfa-dimb.big .cfa-ring::before{inset:7px}.cfa-dimb.big .cfa-ring b{font-size:20px}
.cfa-dimb.big .cfa-dimt b{font-size:16px}
.cfa-chips{display:flex;flex-wrap:wrap;gap:6px}
.cfa-chip{display:inline-block;padding:3px 10px;border-radius:999px;background:var(--soft);border:1px solid var(--line);font-size:12.5px;color:#3a4060}
.cfa-lic img{display:block;margin:0 auto 6px}
.cfa-more{margin-top:28px;border:1px solid var(--line);border-radius:10px;padding:10px 14px;font-size:14px}
.cfa-more summary{cursor:pointer;font-weight:700;color:var(--navy)}
.cfa-lic p{margin:0;font-size:12.5px;line-height:1.5;color:#3a4060;text-align:center}

/* ---------- isi ---------- */
.cfa-h{margin:0 0 .6em!important;padding:0 0 .3em 12px!important;position:relative;font-size:1.3em!important;line-height:1.3!important;font-weight:800;color:var(--navy)!important;border-bottom:2px solid var(--line)!important}
.cfa-h::before{content:"";position:absolute;left:0;top:.15em;bottom:.45em;width:4px;border-radius:2px;background:var(--navy)}
.cfa-ga{margin:0 0 24px;padding:14px;border:1px solid var(--line);border-radius:12px;background:var(--soft)}
.cfa-ga img{display:block;max-width:100%;height:auto;margin:0 auto;border-radius:8px;cursor:zoom-in;background:#fff}
.cfa-figstrip{margin:0 0 24px}
.cfa-figrow{display:flex;gap:10px;overflow-x:auto;padding-bottom:6px}
.cfa-figrow button{flex:0 0 auto;width:118px;padding:0;border:1px solid var(--line);border-radius:9px;background:#fff;cursor:zoom-in;overflow:hidden;text-align:left;font:inherit}
.cfa-figrow img{display:block;width:100%;height:84px;object-fit:contain;background:var(--soft)}
.cfa-figrow span{display:block;padding:4px 7px;font-size:11.5px;font-weight:700;color:var(--navy)}
.cfa-abs p{margin:0 0 .8em}
.cfa-dlg-cite{width:min(640px,100%)!important}
.cfa-cstyles{display:grid;grid-template-columns:repeat(5,1fr);gap:6px;margin:0 0 12px}
.cfa .cfa-cstyle{padding:8px 4px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--navy);font:inherit;font-size:12.5px;font-weight:700;cursor:pointer;line-height:1.2}
.cfa .cfa-cstyle:hover{border-color:var(--navy);background:#fff}
.cfa .cfa-cstyle.on{background:var(--navy);border-color:var(--navy);color:#fff}
@container (max-width:760px){.cfa-cstyles{grid-template-columns:repeat(3,1fr)}}
@media (max-width:560px){.cfa-cstyles{grid-template-columns:repeat(3,1fr)}}
.cfa-csl{margin:22px 0 0;padding:16px 18px 14px;border:1px solid var(--line);border-radius:12px;background:#fff;box-shadow:0 8px 22px -18px rgba(3,2,113,.5)}
.cfa-csl-head{display:flex;align-items:baseline;justify-content:space-between;gap:10px}
.cfa-csl-head .cfa-h{flex:1;margin-bottom:.5em!important}
.cfa-csl-style{flex:none;padding:2px 10px;border-radius:999px;background:var(--navy);color:#fff;font-size:11.5px;font-weight:700;letter-spacing:.04em}
.cfa-csl-out{padding:12px 14px;border-radius:9px;background:var(--soft);border-left:4px solid var(--accent);font-size:14px;line-height:1.6;word-break:break-word;transition:opacity .2s}
.cfa-csl-out.loading{opacity:.45}
.cfa-csl-out .csl-bib-body,.cfa-csl-out .csl-entry{margin:0;padding:0}
.cfa-csl-out .csl-left-margin{display:inline;margin-right:.4em}.cfa-csl-out .csl-right-inline{display:inline}
.cfa-csl-bar{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.cfa .cfa-csl-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 13px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--navy);font:inherit;font-size:13px;font-weight:700;cursor:pointer;line-height:1.2}
.cfa .cfa-csl-btn:hover{border-color:var(--navy);background:#fff}
.cfa .cfa-csl-btn svg{width:15px;height:15px;flex:none}
.cfa .cfa-dd-btn[aria-expanded=true]{background:var(--navy);border-color:var(--navy);color:#fff}
.cfa-chev{transition:transform .2s}.cfa-dd-btn[aria-expanded=true] .cfa-chev{transform:rotate(180deg)}
.cfa-dd{position:relative}
.cfa-dd-list{position:absolute;z-index:50;top:calc(100% + 6px);left:0;width:min(300px,80vw);max-height:60vh;overflow:auto;padding:8px;background:#fff;border:1px solid var(--line);border-top:3px solid var(--accent);border-radius:12px;box-shadow:0 18px 40px -14px rgba(3,2,113,.45)}
.cfa-dd-styles{display:grid;grid-template-columns:1fr 1fr;gap:2px}
.cfa-dd-list a{display:flex;align-items:center;gap:7px;padding:7px 10px;border-radius:7px;color:#2b3152!important;text-decoration:none!important;font-size:13.5px;font-weight:600}
.cfa-dd-list a:hover{background:var(--soft);color:var(--navy)!important}
.cfa-dd-list a.on{background:var(--navy);color:#fff!important}
.cfa-dd-list a svg{width:15px;height:15px;flex:none;color:var(--accent)}
.cfa-dd-label{margin:8px 10px 4px;padding-top:8px;border-top:1px solid var(--line);font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.cfa-info{margin:20px 0 28px;padding:16px 18px;background:var(--soft);border:1px solid var(--line);border-left:4px solid var(--accent);border-radius:10px;font-size:13.5px;line-height:1.6}
.cfa-info p{margin:0 0 .45em}.cfa-info p:last-child{margin:0}
.cfa .ftcontent{font-size:var(--ftfs,1em)}
.cfa .ftcontent.cft h2,.cfa .ftcontent.cft h3,.cfa .ftcontent.cft h4{color:var(--navy);line-height:1.3;text-align:left}
.cfa .ftcontent.cft h2{margin:1.8em 0 .6em;padding:0 0 .3em 12px;position:relative;font-size:1.3em;border-bottom:2px solid var(--line)}
.cfa .ftcontent.cft h2::before{content:"";position:absolute;left:0;top:.15em;bottom:.45em;width:4px;border-radius:2px;background:var(--navy)}
.cfa .ftcontent.cft h3{margin:1.4em 0 .5em;font-size:1.12em}
.cfa .ftcontent.cft h4{margin:1.2em 0 .4em;font-size:1em}
.cfa .ftcontent p{text-align:justify;hyphens:auto}
.cfa .ftcontent .cft-fig img{cursor:zoom-in}
.cfa-figdl{margin:.4em 0 0;font-size:12.5px;font-weight:600;color:var(--muted)}
.cfa-figdl a{margin-left:6px}
.cfa-refx{display:inline-flex;gap:10px;margin-left:6px;font-size:12px;font-weight:600}
.cfa-refx a{text-decoration:none!important;color:var(--navy2)!important}
.cfa-refx a:hover{text-decoration:underline!important}
.cfa a.cit{color:var(--navy2);font-weight:600;text-decoration:none;border-bottom:1px dotted currentColor}
.cfa-tip{position:absolute;z-index:9999;max-width:400px;padding:10px 12px;border-radius:9px;background:#fff;border:1px solid var(--line,#e4e7f1);border-top:3px solid #ed991f;box-shadow:0 16px 34px -14px rgba(3,2,113,.45);font-size:13px;line-height:1.5;color:#1d2140}
.cfa-tip p{margin:0 0 .4em}.cfa-tip p:last-child{margin:0}
.cfa-tip .cft-ref-label{position:static;margin-right:4px}
.cfa-aucard{display:flex;gap:12px;padding:14px 0;border-bottom:1px solid var(--line)}
.cfa-aucard:last-child{border:0}
.cfa-avatar{flex:none;width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:linear-gradient(135deg,#030271,#2626b8);color:#fff;font-weight:800}
.cfa-aucard h3{margin:0!important;font-size:15.5px!important;color:var(--ink)!important}
.cfa-aucard p{margin:2px 0 0;font-size:13.5px;color:#3a4060}
.cfa-pill{display:inline-block;margin-left:6px;padding:1px 8px;border-radius:999px;background:#fff4e3;color:#a35c00;font-size:11px;font-weight:700;vertical-align:2px}
.cfa-bigmets{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:8px}
.cfa-bigmets .cfa-met{padding:18px}.cfa-bigmets .cfa-met b{font-size:30px}

/* daftar pustaka (juga untuk artikel tanpa teks lengkap: dari metadata OJS) */
.cfa .cft-refs h2{margin:1.8em 0 .6em;padding:0 0 .3em 12px;position:relative;font-size:1.3em;border-bottom:2px solid var(--line);color:var(--navy)}
.cfa .cft-refs h2::before{content:"";position:absolute;left:0;top:.15em;bottom:.45em;width:4px;border-radius:2px;background:var(--navy)}
.cfa ol.cft-ref-list{margin:0;padding:0;list-style:none;counter-reset:cftref}
.cfa .cft-ref-list>li{counter-increment:cftref;position:relative;margin:0;padding:.55em .6em .55em 2.8em;border-bottom:1px solid var(--line);font-size:.9em;line-height:1.55;text-align:left;word-break:break-word}
.cfa .cft-ref-list>li:not(:has(.cft-ref-label))::before{content:counter(cftref) ".";position:absolute;left:.6em;color:var(--accent);font-weight:700}
.cfa .cft-ref-label{position:absolute;left:.4em;color:var(--accent);font-weight:700}
.cfa-nofull{margin-top:6px;padding:14px 16px;border:1px dashed var(--line);border-radius:10px;background:var(--soft);font-size:14px;color:var(--muted)}
.cfa-nofull a{font-weight:700}

/* ---------- lightbox & dialog ---------- */
.cfa-lb{position:fixed;inset:0;z-index:100000;display:flex;flex-direction:column;background:rgba(6,6,40,.94);color:#fff}
.cfa-lb-top{display:flex;align-items:center;gap:10px;padding:10px 14px}
.cfa-lb-top .t{flex:1;font-weight:700;font-size:14px}
.cfa-ib{display:inline-grid;place-items:center;min-width:34px;height:34px;padding:0 10px;border:1px solid rgba(255,255,255,.35);border-radius:8px;background:transparent;color:#fff!important;font:inherit;font-size:13px;font-weight:600;text-decoration:none!important;cursor:pointer}
.cfa-lb-img{flex:1;min-height:0;display:flex;align-items:center;justify-content:center;padding:0 56px}
.cfa-lb-img img{max-width:100%;max-height:100%;background:#fff;border-radius:4px}
.cfa-lb-cap{max-height:28vh;overflow:auto;padding:12px 20px 18px;font-size:13.5px;line-height:1.55;background:rgba(0,0,0,.35)}
.cfa-lb-cap b{color:var(--accent)}
.cfa-lb-nav{position:absolute;top:50%;transform:translateY(-50%);width:42px;height:42px;border-radius:50%;border:0;background:rgba(255,255,255,.15);color:#fff;font-size:22px;cursor:pointer}
.cfa-lb-nav.p{left:10px}.cfa-lb-nav.n{right:10px}
.cfa-dlg{position:fixed;inset:0;z-index:100000;display:grid;place-items:center;padding:16px;background:rgba(6,6,40,.55)}
.cfa-dlg-box{width:min(560px,100%);background:#fff;border-radius:16px;padding:20px 22px;box-shadow:0 20px 50px rgba(0,0,0,.3);border-top:4px solid var(--accent)}
.cfa-dlg-box h2{margin:0 0 12px!important;font-size:18px!important;color:var(--navy)!important}
.cfa-cite{padding:12px 14px;background:var(--soft);border:1px solid var(--line);border-radius:8px;font-size:14px;line-height:1.55}
.cfa-dlg-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
.cfa .cfa-dlg-row .cfa-btn{width:auto;flex:1 1 auto;padding:9px 12px;font-size:13px}
.cfa-share{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.cfa-toast{position:fixed;left:50%;bottom:70px;transform:translateX(-50%);z-index:100001;padding:9px 16px;border-radius:999px;background:#030271;color:#fff;font-size:13px;font-weight:600}

/* ---------- kolom tema sempit / layar sedang: daftar isi jadi laci ---------- */
@container (max-width:1000px){
	.cfa-grid{grid-template-columns:minmax(0,1fr) 250px}
	.cfa-toc{position:fixed;top:0;left:0;bottom:0;z-index:99990;width:290px;max-height:none;border-radius:0 14px 14px 0;box-shadow:6px 0 24px rgba(0,0,0,.18);transform:translateX(-105%);transition:transform .22s ease;padding:22px 14px}
	.cfa.toc-open .cfa-toc{transform:none}
	.cfa-toci{display:block}
	.cfa-tocbtn{display:inline-flex;align-items:center;gap:6px;position:fixed;left:14px;bottom:70px;z-index:99980;padding:10px 16px;border:0;border-radius:999px;background:var(--navy);color:#fff;font:inherit;font-size:13.5px;font-weight:700;box-shadow:0 10px 24px -8px rgba(3,2,113,.6);cursor:pointer}
}
@container (max-width:760px){
	.cfa-hero{padding:20px 18px 0;border-radius:14px}
	.cfa-dates{margin:16px -18px 0;padding:12px 18px}
	.cfa-dates{display:grid;grid-template-columns:1fr 1fr;gap:12px 14px}
	.cfa-step{padding:0;margin:0;border:0}
	.cfa-doi{margin-left:0;grid-column:1/-1}
	.cfa-grid{grid-template-columns:minmax(0,1fr);gap:14px}
	.cfa-side{position:static;order:-1}
	.cfa-side .hide-sm{display:none}
	.cfa-main{padding:18px 16px 28px}
	.cfa-toci ol{columns:1}
	.cfa-top{flex-direction:column-reverse}
	.cfa-crumbs{font-size:11.5px;padding:8px 10px}
	.cfa .ftcontent p{text-align:left}
	.cfa-lb-img{padding:0 8px}
}
@media print{
	.pkp_structure_head,.pkp_structure_footer_wrapper,.cfa-tabs,.cfa-toc,.cfa-side,.cfa-figstrip,.cfa-refx,.cfa-figdl,.cfa-tocbtn{display:none!important}
	.cfa-grid{display:block}.cfa-main{border:0;padding:0}
	.cfa-hero{color:#000;background:none;box-shadow:none}.cfa-hero h1,.cfa-au{color:#000}
}
/* ---------- bilah CONTENTS melayang (menggantikan tombol bulat) ---------- */
.cfa .cfa-tocbtn{display:none!important}
.cfa-tocf{position:fixed;top:12px;z-index:60;display:none;background:#fff;border:1px solid var(--line);border-left:4px solid var(--accent);border-radius:10px;box-shadow:0 12px 28px -12px rgba(3,2,113,.45)}
.cfa-tocf.on{display:block}
.cfa-tocf>button{display:flex;align-items:center;gap:10px;width:100%;padding:11px 14px;border:0;background:none;font:inherit;cursor:pointer;text-align:left;color:var(--navy)}
.cfa-tocf>button b{flex:none;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.cfa-tocf>button span{flex:1;min-width:0;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;font-size:13.5px;color:#3a4060;border-left:1px solid var(--line);padding-left:10px}
.cfa-tocf>button i{flex:none;font-style:normal;transition:transform .2s}
.cfa-tocf.open>button i{transform:rotate(180deg)}
.cfa-tocf ol{display:none;max-height:min(60vh,460px);overflow-y:auto;margin:0!important;padding:4px 14px 12px!important;list-style:none!important;border-top:1px solid var(--line)}
.cfa-tocf.open ol{display:block}
.cfa-tocf li{margin:0!important;padding:0!important;list-style:none!important}
.cfa-tocf li::before{display:none!important}
.cfa-tocf a{display:block;padding:5px 8px;border-radius:6px;color:#2b3152;text-decoration:none;font-size:14px;line-height:1.35}
.cfa-tocf a:hover{background:var(--soft);color:var(--navy)}
.cfa-tocf a.on{color:var(--navy);font-weight:700;background:linear-gradient(90deg,rgba(237,153,31,.14),transparent)}
.cfa-tocf .l3 a{padding-left:20px;font-size:13px}.cfa-tocf .l4 a{padding-left:32px;font-size:12.5px;color:var(--muted)}
@media (max-width:699px){.cfa-tocf>button{padding:10px 12px}.cfa-tocf>button span{font-size:13px}.cfa-tocf ol{max-height:65vh}}
@media print{.cfa-tocf{display:none!important}}
</style>
{/literal}

<div class="cfa" id="cfa">
	<nav class="cfa-crumbs" aria-label="Breadcrumb">
		<a href="{$ftM.homeUrl|escape}"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 3 2 11.5h3V21h5.5v-6h3v6H19v-9.5h3z"/></svg>Home</a><span class="sep">/</span>
		<a href="{$ftM.archiveUrl|escape}">Archives</a>
		{if $ftM.issueLabel}<span class="sep">/</span><a href="{$ftM.issueUrl|escape}">{$ftM.issueLabel|escape}</a>{/if}
		{if $ftM.section}<span class="sep">/</span><span class="cur" aria-current="page">{$ftM.section|escape}</span>{/if}
	</nav>

	<header class="cfa-hero">
		<div class="cfa-top">
		<div class="cfa-badges">
			<span class="cfa-badge oa">🔓 Open Access</span>
			<span class="cfa-badge">Peer-reviewed</span>
			{if $ftM.section}<span class="cfa-badge">{$ftM.section|escape}</span>{/if}
			{if $ftM.pages}<span class="cfa-badge">Pages {$ftM.pages|escape}</span>{/if}
			{if $ftContent}<span class="cfa-badge">📖 Full Text</span>{/if}
		</div>
		<div class="cfa-cm" id="cfaCrossmark" hidden></div>
		</div>
		<h1>{$ftM.titleHtml nofilter}</h1>
		{if $ftM.authors}
		<div class="cfa-authorsbox">
			<ul class="cfa-authors">
				{foreach from=$ftM.authors item=a}
					<li><span class="cfa-au">{$a.name|escape}</span>{if $a.aff && $ftM.affs|@count > 1}<sup>{$a.aff}</sup>{/if}{if $a.country}<img class="cfa-flag" src="https://flagcdn.com/w40/{$a.country|escape}.png" alt="{$a.country|upper|escape}" loading="lazy">{/if}{if $a.orcid}<a href="{$a.orcid|escape}" target="_blank" rel="noopener" title="ORCID"><svg class="cfa-orcid" viewBox="0 0 24 24" aria-label="ORCID"><circle cx="12" cy="12" r="12" fill="#a6ce39"/><path fill="#fff" d="M7.3 6.6a.9.9 0 1 1 0 1.8.9.9 0 0 1 0-1.8zM6.6 9.7h1.4v8H6.6zm3.4 0h3.7c3.5 0 5 2.5 5 4s-1.6 4-5 4H10zm1.4 1.3v5.4h2.3c3 0 3.6-2.2 3.6-2.7 0-.8-.5-2.7-3.6-2.7z"/></svg></a>{/if}{if $a.corr && $a.email}<a class="cfa-mail" href="mailto:{$a.email|escape}" title="Corresponding author: {$a.email|escape}">✉</a>{/if}</li>
				{/foreach}
			</ul>
			{if $ftM.affs}
				<ol class="cfa-affs">
					{foreach from=$ftM.affs item=af name=af}<li>{if $ftM.affs|@count > 1}<sup>{$smarty.foreach.af.iteration}</sup>{/if}{$af|escape}</li>{/foreach}
				</ol>
			{/if}
		</div>
		{/if}
		<div class="cfa-dates">
			{if $ftM.received}<div class="cfa-step"><small>Received</small><b>{$ftM.received|escape}</b></div>{/if}
			{if $ftM.accepted}<div class="cfa-step"><small>Accepted</small><b>{$ftM.accepted|escape}</b></div>{/if}
			{if $ftM.published}<div class="cfa-step"><small>Published</small><b>{$ftM.published|escape}</b></div>{/if}
			{if $ftM.issueLabel}<div class="cfa-step"><small>Issue</small><b><a href="{$ftM.issueUrl|escape}" style="text-decoration:none">{$ftM.issueLabel|escape}</a></b></div>{/if}
			{if $ftM.doi}<div class="cfa-doi"><small>DOI</small><a href="https://doi.org/{$ftM.doi|escape}" target="_blank" rel="noopener">https://doi.org/{$ftM.doi|escape}</a></div>{/if}
		</div>
	</header>

	<div class="cfa-tabs" role="tablist">
		<button type="button" role="tab" aria-selected="true" data-tab="article">Article</button>
		{if $ftM.authors}<button type="button" role="tab" aria-selected="false" data-tab="authors">Authors</button>{/if}
		{if $ftM.views !== null}<button type="button" role="tab" aria-selected="false" data-tab="metrics">Metrics</button>{/if}
		<button type="button" role="tab" aria-selected="false" data-act="cite">Cite</button>
		{if $ftRefs || $cfaCitations}<button type="button" role="tab" aria-selected="false" data-jump="cft-references">References</button>{/if}
	</div>

	<div class="cfa-grid">
		<nav class="cfa-toc" id="cfaToc" aria-label="Table of contents">
			<h2>Jump to</h2>
			<ol>
				{if $ftM.abstract}<li class="l2"><a href="#cfa-abstract">Abstract</a></li>{/if}
				{foreach from=$ftToc item=t}<li class="l{$t[2]}"><a href="#{$t[0]|escape}">{$t[1]|escape}</a></li>{/foreach}
{if !$ftRefs && $cfaCitations}<li class="l2"><a href="#cft-references">References</a></li>{/if}
			</ol>
		</nav>

		<div class="cfa-main">
			<div data-panel="article">
				<details class="cfa-toci" open><summary>Contents</summary><ol>
					{if $ftM.abstract}<li class="l2"><a href="#cfa-abstract">Abstract</a></li>{/if}
					{foreach from=$ftToc item=t}<li class="l{$t[2]}"><a href="#{$t[0]|escape}">{$t[1]|escape}</a></li>{/foreach}
{if !$ftRefs && $cfaCitations}<li class="l2"><a href="#cft-references">References</a></li>{/if}
				</ol></details>
				{if $ftM.cover}
					<figure class="cfa-ga" id="cfa-ga"><h2 class="cfa-h">Graphical Abstract</h2><img src="{$ftM.cover|escape}" alt="{$ftM.coverAlt|default:'Graphical abstract'|escape}"></figure>
				{/if}
				<div class="cfa-figstrip" id="cfaStrip" hidden><h2 class="cfa-h">Figures</h2><div class="cfa-figrow"></div></div>
				{if $ftM.abstract}
					<section class="cfa-abs" id="cfa-abstract"><h2 class="cfa-h">Abstract</h2>{$ftM.abstract nofilter}</section>
				{/if}
				<div class="cfa-info">
					{if !$citation}<p><b>Citation:</b> {$ftM.citation|escape}</p>{/if}
					{if $ftM.keywords}<p><b>Keywords:</b> {foreach from=$ftM.keywords item=k name=kw}{$k|escape}{if !$smarty.foreach.kw.last}; {/if}{/foreach}</p>{/if}
					<p><b>Copyright:</b> © {$ftM.copyrightYear|escape} {if $ftM.copyrightHolder}{$ftM.copyrightHolder|escape}{else}The Authors{/if}.{if $ftM.licenseUrl} This is an open access article distributed under the terms of the <a href="{$ftM.licenseUrl|escape}" target="_blank" rel="noopener">{$ftM.licenseName|escape}</a> license.{/if}</p>
				</div>
				<div class="ftcontent cft"{if $ftHasTex} data-cft-tex="1"{/if}>
					{if $ftContent}{$ftContent nofilter}{/if}
					{if !$ftContent && $ftM.pdfUrl}
						<p class="cfa-nofull">The full text of this article is available as a <a href="{$ftM.pdfViewUrl|default:$ftM.pdfUrl|escape}">PDF</a>.</p>
					{/if}
					{if !$ftRefs && $cfaCitations}
						<section class="cft-refs" id="cft-references"><h2>References</h2><ol class="cft-ref-list">
							{foreach from=$cfaCitations item=c name=cit}<li id="cft-ref-{$smarty.foreach.cit.iteration}">{$c nofilter}</li>{/foreach}
						</ol></section>
					{/if}
				</div>
				{capture assign=cfaMainHooks}{call_hook name="Templates::Article::Main"}{/capture}
				{capture assign=cfaDetailHooks}{call_hook name="Templates::Article::Details"}{/capture}
				<details class="cfa-more" id="cfaMore" hidden><summary>More information</summary><div id="cfaHooks">{$cfaMainHooks nofilter}{$cfaDetailHooks nofilter}</div></details>
			</div>

			{if $ftM.authors}
			<div data-panel="authors" hidden>
				<h2 class="cfa-h">Authors</h2>
				{foreach from=$ftM.authors item=a}
					<div class="cfa-aucard">
						<div class="cfa-avatar">{$a.initials|escape}</div>
						<div>
							<h3>{$a.name|escape}{if $a.corr}<span class="cfa-pill">Corresponding author</span>{/if}</h3>
							{if $a.affText}<p>{$a.affText|escape}{if $a.country} <img class="cfa-flag" style="box-shadow:0 0 0 1px #ddd" src="https://flagcdn.com/w40/{$a.country|escape}.png" alt="" loading="lazy">{/if}</p>{/if}
							{if $a.corr && $a.email}<p>✉ <a href="mailto:{$a.email|escape}">{$a.email|escape}</a></p>{/if}
							{if $a.orcid}<p>ORCID: <a href="{$a.orcid|escape}" target="_blank" rel="noopener">{$a.orcid|escape}</a></p>{/if}
							{if $a.bio}<p>{$a.bio|escape}</p>{/if}
						</div>
					</div>
				{/foreach}
			</div>
			{/if}

			{if $ftM.views !== null}
			<div data-panel="metrics" hidden>
				<h2 class="cfa-h">Metrics</h2>
				<div class="cfa-bigmets">
					<div class="cfa-met"><b>{$ftM.views|escape}</b><span>Article views</span></div>
					<div class="cfa-met"><b>{$ftM.downloads|escape}</b><span>PDF downloads</span></div>
				</div>
				{if $ftM.doi}
				<a class="cfa-dimb big" href="https://badge.dimensions.ai/details/doi/{$ftM.doi|escape}" target="_blank" rel="noopener">
					<span class="cfa-ring" data-dim="ring"><b data-dim="n">–</b></span>
					<span class="cfa-dimt"><b><span data-dim="n">–</span> <span data-dim="lab">Citations</span></b><small data-dim="sub">Dimensions</small></span>
				</a>
				{/if}
				<p style="font-size:13px;color:#5d6480">Views and downloads follow the journal's COUNTER statistics. Citation counts are provided by Dimensions{if $ftM.doi} · <a href="https://scholar.google.com/scholar?q={$ftM.doi|escape:'url'}" target="_blank" rel="noopener">Google Scholar</a>{/if}.</p>
			</div>
			{/if}
		</div>

		<aside class="cfa-side">
			{if $ftM.pdfUrl}
				<a class="cfa-btn pri" href="{$ftM.pdfViewUrl|default:$ftM.pdfUrl|escape}"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 3v10.6l3.6-3.6 1.4 1.4-6 6-6-6 1.4-1.4 3.6 3.6V3zM5 19h14v2H5z"/></svg>Download PDF</a>
			{/if}
			<div class="cfa-acts">
				<button class="cfa-btn" type="button" data-act="print"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M7 3h10v4H7zM5 8h14a2 2 0 0 1 2 2v6h-4v4H7v-4H3v-6a2 2 0 0 1 2-2zm4 7v3h6v-3z"/></svg>Print</button>
				<button class="cfa-btn" type="button" data-act="cite"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M6 7h5v5H8.5c0 2 1 3 2.5 3.4V18c-3.2-.4-5-2.7-5-6zm7 0h5v5h-2.5c0 2 1 3 2.5 3.4V18c-3.2-.4-5-2.7-5-6z"/></svg>Cite</button>
				<button class="cfa-btn" type="button" data-act="share"><svg viewBox="0 0 24 24"><path fill="currentColor" d="M18 16a3 3 0 0 0-2.4 1.2l-6.7-3.4a3 3 0 0 0 0-1.6l6.7-3.4A3 3 0 1 0 15 7l-6.7 3.4a3 3 0 1 0 0 3.2L15 17a3 3 0 1 0 3-1z"/></svg>Share</button>
			</div>
			{if $ftM.views !== null}
				<div class="cfa-card"><h3>Metrics</h3><div class="cfa-mets">
					<div class="cfa-met"><b>{$ftM.views|escape}</b><span>Views</span></div>
					<div class="cfa-met"><b>{$ftM.downloads|escape}</b><span>Downloads</span></div>
				</div>{if $ftM.doi}<a class="cfa-dimb" href="https://badge.dimensions.ai/details/doi/{$ftM.doi|escape}" target="_blank" rel="noopener" title="Citations on Dimensions">
					<span class="cfa-ring" data-dim="ring"><b data-dim="n">–</b></span>
					<span class="cfa-dimt"><b><span data-dim="n">–</span> <span data-dim="lab">Citations</span></b><small data-dim="sub">Dimensions</small></span>
				</a>{/if}</div>
			{/if}
			{if $ftM.keywords}
				<div class="cfa-card hide-sm"><h3>Keywords</h3><div class="cfa-chips">{foreach from=$ftM.keywords item=k}<span class="cfa-chip">{$k|escape}</span>{/foreach}</div></div>
			{/if}
			{if $ftM.licenseUrl}
				<div class="cfa-card cfa-lic hide-sm"><h3>License</h3>{if $ftM.licenseBadge}<a href="{$ftM.licenseUrl|escape}" target="_blank" rel="noopener"><img src="{$ftM.licenseBadge|escape}" alt="{$ftM.licenseName|escape}" width="88" height="31" loading="lazy"></a>{/if}<p>{$ftM.licenseName|escape}</p></div>
			{/if}
			{if $ftM.issueLabel}
				<div class="cfa-card hide-sm"><h3>Published in</h3><a href="{$ftM.issueUrl|escape}" style="font-weight:700;text-decoration:none">{$ftM.journal|escape}</a><div style="font-size:13px;color:#5d6480">{$ftM.issueLabel|escape}{if $ftM.issn} · e-ISSN {$ftM.issn|escape}{/if}</div></div>
			{/if}
		</aside>
	</div>

	<button type="button" class="cfa-tocbtn" id="cfaTocBtn">☰ Contents</button>

	<div class="cfa-lb" id="cfaLb" hidden role="dialog" aria-modal="true" aria-label="Figure viewer">
		<div class="cfa-lb-top"><span class="t" id="cfaLbT"></span><a class="cfa-ib" id="cfaLbDl" href="#" target="_blank" rel="noopener">Open original</a><button class="cfa-ib" type="button" id="cfaLbX" aria-label="Close">✕</button></div>
		<div class="cfa-lb-img"><img id="cfaLbImg" alt=""></div>
		<div class="cfa-lb-cap" id="cfaLbCap"></div>
		<button class="cfa-lb-nav p" type="button" id="cfaLbP" aria-label="Previous figure">‹</button><button class="cfa-lb-nav n" type="button" id="cfaLbN" aria-label="Next figure">›</button>
	</div>

	<div class="cfa-dlg" id="cfaCite" hidden role="dialog" aria-modal="true" aria-labelledby="cfaCiteH"><div class="cfa-dlg-box cfa-dlg-cite">
		<h2 id="cfaCiteH">Cite this article</h2>
		{if $citation}
			<div class="cfa-cstyles" role="group" aria-label="Citation format">
				{foreach from=$citationStyles item=cs}
					<button type="button" class="cfa-cstyle{if $cs.isPrimary} on{/if}" aria-pressed="{if $cs.isPrimary}true{else}false{/if}" data-cfa-csl="{$cs.title|escape}" data-href="{url page="citationstylelanguage" op="get" path=$cs.id params=$citationArgs}" data-json-href="{url page="citationstylelanguage" op="get" path=$cs.id params=$citationArgsJson}">{$cs.title|escape}</button>
				{/foreach}
			</div>
			<div class="cfa-cite cfa-csl-out" id="citationOutput" role="region" aria-live="polite">{$citation nofilter}</div>
			<div class="cfa-dlg-row">
				<button class="cfa-btn" type="button" data-act="copycsl">Copy</button>
				{foreach from=$citationDownloads item=cd}
					<a class="cfa-btn" href="{url page="citationstylelanguage" op="download" path=$cd.id params=$citationArgs}">{if $cd.id == 'ris'}Download RIS{elseif $cd.id == 'bibtex'}Download BibTeX{else}{$cd.title|escape}{/if}</a>
				{/foreach}
				<button class="cfa-btn" type="button" data-close>Close</button>
			</div>
		{else}
			<div class="cfa-cite">{$ftM.citation|escape}</div>
			<div class="cfa-dlg-row">
				<button class="cfa-btn" type="button" data-act="copycite">Copy</button>
				<button class="cfa-btn" type="button" data-act="ris">Download RIS</button>
				<button class="cfa-btn" type="button" data-act="bib">Download BibTeX</button>
				<button class="cfa-btn" type="button" data-close>Close</button>
			</div>
		{/if}
	</div></div>

	<div class="cfa-dlg" id="cfaShare" hidden role="dialog" aria-modal="true" aria-labelledby="cfaShareH"><div class="cfa-dlg-box">
		<h2 id="cfaShareH">Share this article</h2>
		<div class="cfa-share" id="cfaShareGrid"></div>
		<div class="cfa-dlg-row"><button class="cfa-btn" type="button" data-act="copylink">Copy link</button><button class="cfa-btn" type="button" data-close>Close</button></div>
	</div></div>
</div>

<script>window.CFT_META={$ftMetaJson nofilter};</script>
{literal}
<script>
(function(){
	var D=document, R=D.getElementById('cfa'), M=window.CFT_META||{}, content=R.querySelector('.ftcontent');
	function $(s,r){return (r||R).querySelector(s);} function $$(s,r){return [].slice.call((r||R).querySelectorAll(s));}
	function toast(t){var e=D.createElement('div');e.className='cfa-toast';e.textContent=t;D.body.appendChild(e);setTimeout(function(){e.remove();},1800);}
	function copy(t){ if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t).then(function(){toast('Copied');});}
		else{var a=D.createElement('textarea');a.value=t;D.body.appendChild(a);a.select();try{D.execCommand('copy');toast('Copied');}catch(e){}a.remove();} }
	function save(name,type,text){var b=new Blob([text],{type:type});var a=D.createElement('a');a.href=URL.createObjectURL(b);a.download=name;D.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove();},500);}
	function topOffset(){var h=0;[].forEach.call(D.querySelectorAll('header,.pkp_structure_head,.pkp_navigation_primary_row'),function(e){var s=getComputedStyle(e);if((s.position==='fixed'||s.position==='sticky')&&e.getBoundingClientRect().top<=0)h=Math.max(h,e.offsetHeight);});return h+14;}
	function goTo(el){if(!el)return;window.scrollTo({top:el.getBoundingClientRect().top+window.scrollY-topOffset(),behavior:'smooth'});el.classList.remove('cft-flash');void el.offsetWidth;el.classList.add('cft-flash');}

	/* kolom tema: lebar penuh, blok sidebar jurnal disembunyikan */
	function widen(){var el=R;while(el.parentElement&&el.parentElement!==D.body){var p=el.parentElement;
		var sib=[].filter.call(p.children,function(s){return s!==el&&s.nodeType===1&&!s.contains(R)&&(s.tagName==='ASIDE'||/sidebar/i.test(s.className||'')||/sidebar/i.test(s.id||'')||s.getAttribute('role')==='complementary');});
		if(sib.length){sib.forEach(function(s){s.style.display='none';});el.style.setProperty('width','100%','important');el.style.setProperty('max-width','none','important');el.style.setProperty('flex','1 1 100%','important');el.style.setProperty('float','none','important');el.style.setProperty('grid-column','1 / -1','important');break;}
		el=p;}}
	[].forEach.call(D.querySelectorAll('.pkp_structure_sidebar,.ch-sb-left,.ch-sb-right'),function(x){if(!x.contains(R))x.style.setProperty('display','none','important');});
	if(D.readyState==='loading')D.addEventListener('DOMContentLoaded',widen);else widen();
	window.addEventListener('load',widen);

	/* keluaran plugin lain: logo Crossmark ke kolom kanan, sisanya ke "More information" */
	(function(){var h=$('#cfaHooks'),cm=$('#cfaCrossmark'),more=$('#cfaMore');if(!h)return;
		var q='a[href*="crossmark"],img[src*="crossmark"],[data-target*="crossmark"],[class*="crossmark"],[id*="crossmark"]';
		[].slice.call(h.children).forEach(function(c){if(c.matches(q)||c.querySelector(q)){cm.appendChild(c);}});
		if(!cm.children.length){[].slice.call(h.querySelectorAll(q)).forEach(function(n){var t=n.closest('a')||n;if(h.contains(t))cm.appendChild(t);});}
		cm.hidden=!cm.children.length;
		more.hidden=!h.textContent.replace(/\s+/g,'').length&&!h.querySelector('img,iframe');})();

	/* tab */
	function showTab(name){
		$$('.cfa-tabs [data-tab]').forEach(function(b){b.setAttribute('aria-selected',b.getAttribute('data-tab')===name);});
		$$('[data-panel]').forEach(function(p){p.hidden=p.getAttribute('data-panel')!==name;});
		$('#cfaToc').style.visibility=name==='article'?'':'hidden';
	}
	$$('.cfa-tabs [data-tab]').forEach(function(b){b.onclick=function(){showTab(b.getAttribute('data-tab'));goTo($('.cfa-grid'));};});
	$$('.cfa-tabs [data-jump]').forEach(function(b){b.onclick=function(){showTab('article');goTo(D.getElementById(b.getAttribute('data-jump')));};});

	/* daftar isi: gulir halus, laci (kolom sempit), penanda bab aktif */
	var toc=$('#cfaToc'), tb=$('#cfaTocBtn');
	tb.onclick=function(e){e.stopPropagation();R.classList.toggle('toc-open');};
	D.addEventListener('click',function(e){if(R.classList.contains('toc-open')&&!toc.contains(e.target))R.classList.remove('toc-open');});
	var links=$$('a',toc), targets=links.map(function(a){return {a:a,el:D.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)))};}).filter(function(t){return t.el;});
	links.forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();R.classList.remove('toc-open');showTab('article');goTo(D.getElementById(decodeURIComponent(a.getAttribute('href').slice(1))));});});
	$$('.cfa-toci a').forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();goTo(D.getElementById(decodeURIComponent(a.getAttribute('href').slice(1))));});});
	content.addEventListener('click',function(e){var a=e.target.closest('a[href^="#"]');if(!a)return;var t=D.getElementById(a.getAttribute('href').slice(1));if(t&&R.contains(t)){e.preventDefault();goTo(t);}});
	function spy(){var y=window.scrollY+topOffset()+20,best=null;targets.forEach(function(t){if(t.el.getBoundingClientRect().top+window.scrollY<=y)best=t;});
		links.forEach(function(a){a.classList.remove('on');});if(best)best.a.classList.add('on');
		var g=$('.cfa-grid').getBoundingClientRect();tb.style.display=(g.top<window.innerHeight*.5&&g.bottom>0)?'':'none';}
	window.addEventListener('scroll',function(){requestAnimationFrame(spy);},{passive:true});spy();

	/* bilah CONTENTS melayang: muncul setelah kotak CONTENTS tergulir lewat */
	(function(){var ti=$('.cfa-toci');if(!ti)return;
		var bar=D.createElement('div');bar.className='cfa-tocf';
		bar.innerHTML='<button type="button" aria-expanded="false"><b>Contents</b><span></span><i>▾</i></button>';
		bar.appendChild($('ol',ti).cloneNode(true));R.appendChild(bar);
		var btn=$('button',bar),cur=$('span',bar),bl=$$('a',bar),panel=$('[data-panel="article"]');
		function setOpen(o){bar.classList.toggle('open',o);btn.setAttribute('aria-expanded',o);}
		btn.onclick=function(e){e.stopPropagation();setOpen(!bar.classList.contains('open'));};
		D.addEventListener('click',function(e){if(!bar.contains(e.target))setOpen(false);});
		bl.forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();setOpen(false);goTo(D.getElementById(decodeURIComponent(a.getAttribute('href').slice(1))));});});
		function upd(){var top=topOffset()-4,tr=ti.getBoundingClientRect(),pr=panel.getBoundingClientRect(),m=$('.cfa-main').getBoundingClientRect();
			var anchor=ti.offsetParent!==null?tr.bottom:pr.top+60;
			var show=!panel.hidden&&anchor<top&&pr.bottom>top+120;
			bar.classList.toggle('on',show);if(!show){setOpen(false);return;}
			bar.style.top=top+'px';var sm=window.innerWidth<700;bar.style.left=(sm?8:Math.max(8,m.left))+'px';bar.style.width=(sm?window.innerWidth-16:Math.min(m.width,window.innerWidth-16))+'px';
			var on=$('a.on',toc),h=on?on.getAttribute('href'):'';cur.textContent=on?on.textContent:'';
			bl.forEach(function(a){a.classList.toggle('on',a.getAttribute('href')===h);});}
		window.addEventListener('scroll',function(){requestAnimationFrame(upd);},{passive:true});
		window.addEventListener('resize',upd);D.addEventListener('click',function(){setTimeout(upd,50);});upd();
	})();

	/* gambar: deretan thumbnail, unduh, lightbox (termasuk graphical abstract) */
	var figs=$$('figure.cft-fig',content).filter(function(f){return $('img',f);});
	var strip=$('#cfaStrip');
	figs.forEach(function(f,i){
		var img=$('img',f), lab=$('figcaption b',f), name=lab?lab.textContent.trim().replace(/[.:]$/,''):'Figure '+(i+1);
		var b=D.createElement('button');b.type='button';b.innerHTML='<img alt="" loading="lazy"><span></span>';
		$('img',b).src=img.getAttribute('src');$('span',b).textContent=name;b.onclick=function(){openLb(i);};
		$('.cfa-figrow',strip).appendChild(b);
		(img.closest('a')||img).addEventListener('click',function(e){e.preventDefault();openLb(i);});
		var cap=$('figcaption',f), dl=D.createElement('div');dl.className='cfa-figdl';
		dl.innerHTML='Download: <a target="_blank" rel="noopener">Full-size image</a>';$('a',dl).href=img.getAttribute('src');
		(cap||f).appendChild(dl);
	});
	if(figs.length)strip.hidden=false;
	var ga=$('#cfa-ga img');
	var lb=$('#cfaLb'),cur=0,list=figs.slice();
	if(ga){var gf={ga:ga};list.unshift(gf);ga.addEventListener('click',function(){openLb(-1);});}
	function openLb(i){var off=ga?1:0;cur=((i+off)%list.length+list.length)%list.length;var f=list[cur];
		var img=f.ga||$('img',f),cap=f.ga?null:$('figcaption',f),lab=f.ga?null:$('figcaption b',f);
		$('#cfaLbImg').src=img.getAttribute('src');$('#cfaLbDl').href=img.getAttribute('src');
		$('#cfaLbT').textContent=(f.ga?'Graphical Abstract':(lab?lab.textContent.trim():'Figure'))+'  ('+(cur+1)+'/'+list.length+')';
		var c=cap?cap.cloneNode(true):null;if(c){var x=$('.cfa-figdl',c);if(x)x.remove();}$('#cfaLbCap').innerHTML=c?c.innerHTML:'';$('#cfaLbCap').hidden=!c;
		lb.hidden=false;D.documentElement.style.overflow='hidden';$('#cfaLbP').hidden=$('#cfaLbN').hidden=list.length<2;}
	function closeLb(){lb.hidden=true;D.documentElement.style.overflow='';}
	function step(d){openLb(cur-(ga?1:0)+d);}
	$('#cfaLbX').onclick=closeLb;$('#cfaLbP').onclick=function(){step(-1);};$('#cfaLbN').onclick=function(){step(1);};
	lb.addEventListener('click',function(e){if(e.target===lb||e.target.classList.contains('cfa-lb-img'))closeLb();});
	D.addEventListener('keydown',function(e){
		if(!lb.hidden){if(e.key==='Escape')closeLb();if(e.key==='ArrowLeft')step(-1);if(e.key==='ArrowRight')step(1);}
		else if(e.key==='Escape')$$('.cfa-dlg').forEach(function(d){d.hidden=true;});
	});

	/* rujukan: buang yang kosong, tambah View Article / Google Scholar, nomor [n] di teks bisa diklik */
	$$('.cft-ref-list > li',content).forEach(function(li){if(!li.textContent.replace(/[\s\u00a0\u2000-\u200b\u2060\ufeff]+/g,'').replace(/^\[?\d+[\].)]?$/,''))li.remove();});
	$$('.cft-ref-list > li',content).forEach(function(li){if(li.querySelector('.cft-ref-label'))return;var w=D.createTreeWalker(li,NodeFilter.SHOW_TEXT),n=w.nextNode();while(n&&!n.nodeValue.trim())n=w.nextNode();
		var m=n&&n.nodeValue.match(/^\s*(\[\d+\]|\d+[.)])\s*/);if(m){n.nodeValue=n.nodeValue.slice(m[0].length);var s=D.createElement('span');s.className='cft-ref-label';s.textContent=m[1];li.insertBefore(s,li.firstChild);li.insertBefore(D.createTextNode(' '),s.nextSibling);}});
	var refs=$$('.cft-ref-list > li',content);
	refs.forEach(function(li){
		var txt=li.textContent.replace(/^\s*(\[\d+\]|\d+[.)])\s*/,'').replace(/\s+/g,' ').trim(), x=D.createElement('span');x.className='cfa-refx';
		var m=txt.match(/\b(10\.\d{4,9}\/[^\s"<>]+[^\s"<>.,;)\]])/), has=li.querySelector('a[href*="doi.org"]');
		if(m&&!has)x.innerHTML+='<a target="_blank" rel="noopener" href="https://doi.org/'+encodeURI(m[1])+'">View Article</a>';
		x.innerHTML+='<a target="_blank" rel="noopener" href="https://scholar.google.com/scholar?q='+encodeURIComponent(txt.replace(/https?:\/\/\S+/g,'').slice(0,250))+'">Google Scholar</a>';
		li.appendChild(x);
	});
	if(refs.length){
		var byNum={};refs.forEach(function(li,i){var l=li.querySelector('.cft-ref-label'),n=l?parseInt(l.textContent.replace(/\D/g,''),10):i+1;byNum[n||i+1]=li;});
		var w=D.createTreeWalker(content,NodeFilter.SHOW_TEXT,{acceptNode:function(n){
			if(!/\[\s*\d/.test(n.nodeValue))return NodeFilter.FILTER_REJECT;
			return n.parentNode.closest('.cft-refs,a,math,h2,h3,h4')?NodeFilter.FILTER_REJECT:NodeFilter.FILTER_ACCEPT;}});
		var nodes=[];while(w.nextNode())nodes.push(w.currentNode);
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
		function show(a){hide();tip=D.createElement('div');tip.className='cfa-tip';
			(a.getAttribute('data-refs')||'').split(',').forEach(function(k){var li=byNum[k];if(!li)return;var p=D.createElement('p'),c=li.cloneNode(true),x=c.querySelector('.cfa-refx');if(x)x.remove();p.innerHTML=c.innerHTML;tip.appendChild(p);});
			D.body.appendChild(tip);var r=a.getBoundingClientRect(),wd=Math.min(400,window.innerWidth-20);tip.style.width=wd+'px';
			tip.style.left=Math.max(10,Math.min(window.innerWidth-wd-10,r.left))+window.scrollX+'px';tip.style.top=(r.bottom+window.scrollY+8)+'px';}
		content.addEventListener('mouseover',function(e){var a=e.target.closest('a.cit');if(a)show(a);});
		content.addEventListener('mouseout',function(e){if(e.target.closest('a.cit'))hide();});
		window.addEventListener('scroll',hide,{passive:true});
	}

	/* ukuran huruf mengikuti pilihan pembaca sebelumnya */
	try{var fs=parseFloat(localStorage.getItem('cftFs'));if(fs)content.style.setProperty('--ftfs',fs+'em');}catch(e){}

	/* sitasi Dimensions: jumlah dari metrics-api.dimensions.ai (DOI belum terindeks = 0) */
	(function(){if(!M.doi||!R.querySelector('[data-dim]'))return;
		function fill(n,recent,fcr){
			$$('[data-dim="n"]').forEach(function(e){e.textContent=n;});
			$$('[data-dim="lab"]').forEach(function(e){e.textContent=n===1?'Citation':'Citations';});
			$$('[data-dim="ring"]').forEach(function(e){e.classList.toggle('zero',!n);});
			var sub=[];if(recent)sub.push(recent+' in last 2 years');if(fcr)sub.push('FCR '+fcr);sub.push('Dimensions');
			$$('[data-dim="sub"]').forEach(function(e){e.textContent=sub.join(' · ');});
		}
		var key='cfaDim:'+M.doi,c=null;try{c=JSON.parse(sessionStorage.getItem(key));}catch(e){}
		if(c){fill(c.n,c.r,c.f);return;}
		fetch('https://metrics-api.dimensions.ai/doi/'+encodeURIComponent(M.doi).replace(/%2F/g,'/'))
			.then(function(r){return r.ok?r.json():{times_cited:0};})
			.then(function(j){var v={n:+j.times_cited||0,r:+j.recent_citations||0,f:j.field_citation_ratio||0};fill(v.n,v.r,v.f);try{sessionStorage.setItem(key,JSON.stringify(v));}catch(e){}})
			.catch(function(){fill(0,0,0);});
	})();

	/* Cite (plugin Citation Style Language): pilih gaya di popup, teks sitasi dimuat tanpa pindah halaman */
	(function(){var out=$('#citationOutput'),btns=$$('.cfa-cstyle');if(!out||!btns.length)return;
		btns.forEach(function(b){b.addEventListener('click',function(){
			if(b.classList.contains('on'))return;out.classList.add('loading');
			fetch(b.getAttribute('data-json-href'),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
				if(!j||!j.content)throw 0;out.innerHTML=j.content;
				btns.forEach(function(x){var on=x===b;x.classList.toggle('on',on);x.setAttribute('aria-pressed',on);});
			}).catch(function(){location.href=b.getAttribute('data-href');}).then(function(){out.classList.remove('loading');});
		});});
	})();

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
	function openDlg(id){$$('.cfa-dlg').forEach(function(d){d.hidden=true;});$(id).hidden=false;}
	$$('.cfa-dlg').forEach(function(d){d.addEventListener('click',function(e){if(e.target===d||e.target.hasAttribute('data-close'))d.hidden=true;});});
	var sg=$('#cfaShareGrid'),t=encodeURIComponent(M.title||D.title),u=encodeURIComponent(url);
	[['X / Twitter','https://twitter.com/intent/tweet?text='+t+'&url='+u],['Facebook','https://www.facebook.com/sharer/sharer.php?u='+u],['LinkedIn','https://www.linkedin.com/sharing/share-offsite/?url='+u],
	 ['WhatsApp','https://wa.me/?text='+t+'%20'+u],['Telegram','https://t.me/share/url?url='+u+'&text='+t],['Email','mailto:?subject='+t+'&body='+u]].forEach(function(s){
		var a=D.createElement('a');a.className='cfa-btn';a.target='_blank';a.rel='noopener';a.href=s[1];a.textContent=s[0];sg.appendChild(a);});
	R.addEventListener('click',function(e){var b=e.target.closest('[data-act]');if(!b)return;var act=b.getAttribute('data-act');
		if(act==='print')window.print();
		else if(act==='cite')openDlg('#cfaCite');
		else if(act==='copycsl')copy(($('#citationOutput')||{}).innerText||'');
		else if(act==='share'){if(navigator.share&&window.matchMedia('(max-width:760px)').matches){navigator.share({title:M.title||D.title,url:url}).catch(function(){});}else openDlg('#cfaShare');}
		else if(act==='copycite')copy(M.citation||'');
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
{include file="frontend/components/footer.tpl"}
