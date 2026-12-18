{**
 * plugins/generic/cheesaFullText/templates/read.tpl
 * Reader full-screen (mandiri) + panel bookmark per bab.
 *}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{if $ftNotFound}Full Text{else}{$ftTitle|escape}{/if} — {$ftJournal|escape}</title>
{if !$ftNotFound}<link rel="stylesheet" href="{$ftCssUrl|escape}">{/if}
{literal}
<style>
	:root{--navy:#030271;--accent:#ed991f;--line:#e4e7f0;--muted:#5e6580;--ink:#1d2140;--bg:#f3f4f8;--sidebar:300px;}
	*{box-sizing:border-box;}html,body{margin:0;height:100%;}
	body{background:var(--bg);color:var(--ink);font:16px/1.65 Georgia,"Noto Serif",serif;}
	a{color:var(--navy);}
	.ftbar{position:fixed;top:0;left:0;right:0;height:52px;z-index:30;display:flex;align-items:center;gap:12px;padding:0 14px;background:var(--navy);color:#fff;box-shadow:0 2px 10px rgba(3,2,113,.18);}
	.ftbar .mb{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:8px;border:1px solid rgba(255,255,255,.3);background:transparent;color:#fff;cursor:pointer;font-size:17px;}
	.ftbar .ttl{font:600 14px/1.3 system-ui,-apple-system,"Segoe UI",sans-serif;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1;}
	.ftbar .j{font:500 12px/1 system-ui,sans-serif;color:rgba(255,255,255,.7);}
	.ftbar a.back{color:#fff;text-decoration:none;font:600 13px/1 system-ui,sans-serif;padding:7px 12px;border-radius:8px;border:1px solid rgba(255,255,255,.3);white-space:nowrap;}
	.ftbar .sz{display:flex;gap:4px;}
	.ftbar .sz button{width:32px;height:32px;border-radius:7px;border:1px solid rgba(255,255,255,.3);background:transparent;color:#fff;cursor:pointer;font:600 13px system-ui,sans-serif;}
	.ftwrap{position:fixed;top:52px;left:0;right:0;bottom:0;display:flex;}
	.ftnav{width:var(--sidebar);flex:0 0 var(--sidebar);background:#fff;border-right:1px solid var(--line);overflow-y:auto;padding:14px 10px 40px;transition:margin-left .22s ease;}
	.ftnav h2{font:700 11px/1 system-ui,sans-serif;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin:6px 10px 12px;display:flex;align-items:center;gap:6px;}
	.ftnav ol{list-style:none;margin:0;padding:0;}
	.ftnav li{margin:0;}
	.ftnav a{display:block;text-decoration:none;color:var(--ink);font:14px/1.35 system-ui,-apple-system,sans-serif;padding:7px 10px;border-radius:7px;border-left:3px solid transparent;}
	.ftnav a:hover{background:#f5f6fb;}
	.ftnav a.on{background:#eef0fb;border-left-color:var(--accent);color:var(--navy);font-weight:600;}
	.ftnav .l2{padding-left:22px;font-size:13px;}
	.ftnav .l3{padding-left:34px;font-size:12.5px;color:var(--muted);}
	.ftnav .l4{padding-left:46px;font-size:12px;color:var(--muted);}
	.ftmain{flex:1;overflow-y:auto;scroll-behavior:smooth;}
	.ftpage{max-width:50rem;margin:0 auto;padding:30px 28px 120px;background:#fff;min-height:100%;box-shadow:0 0 24px rgba(3,2,113,.05);}
	.ftpage h1.doc{font:700 26px/1.3 system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--navy);margin:0 0 6px;}
	.ftmeta{color:var(--muted);font:13px/1.4 system-ui,sans-serif;margin:0 0 20px;padding-bottom:16px;border-bottom:2px solid var(--line);}
	.ftcontent :target{scroll-margin-top:16px;}
	.prevbar{background:#fff6e6;border:1px solid #f0d49a;color:#8a5a00;border-radius:8px;padding:.55rem .85rem;margin:0 0 16px;font:13px/1.4 system-ui,sans-serif;}
	/* collapse bookmark panel */
	body.ftnav-hidden .ftnav{margin-left:calc(-1 * var(--sidebar));}
	@media (max-width:860px){
		.ftnav{position:absolute;z-index:20;height:100%;box-shadow:4px 0 18px rgba(0,0,0,.14);}
		body:not(.ftnav-open) .ftnav{margin-left:calc(-1 * var(--sidebar));}
		.ftpage{padding:20px 16px 100px;}
	}
	/* font-size scaling via data attr */
	.ftcontent{font-size:var(--ftfs,1em);}
	.notfound{max-width:40rem;margin:60px auto;padding:0 20px;font-family:system-ui,sans-serif;}
</style>
{/literal}
</head>
<body>
{if $ftNotFound}
	<div class="ftbar"><a class="back" href="{$ftBaseUrl|escape}">← Back</a><span class="ttl">Full Text</span></div>
	<div class="ftwrap"><div class="ftmain"><div class="notfound"><h1>Full text not available</h1><p>The full text you requested is not available.</p><p><a href="{$ftBaseUrl|escape}">← Back to {$ftJournal|escape}</a></p></div></div></div>
{else}
	<header class="ftbar">
		<button class="mb" id="ftToggle" aria-label="Toggle bookmarks" title="Bookmarks">☰</button>
		<span class="ttl">{$ftTitle|escape} <span class="j">· {$ftJournal|escape}</span></span>
		<div class="sz"><button type="button" id="ftMinus" aria-label="Smaller text">A−</button><button type="button" id="ftPlus" aria-label="Larger text">A+</button></div>
		<a class="back" href="{$ftArticleUrl|escape}">← Article</a>
	</header>
	<div class="ftwrap">
		<nav class="ftnav" id="ftNav" aria-label="Bookmarks">
			<h2>🔖 Bookmarks</h2>
			<ol>
				<li><a href="#ft-top" class="on">▸ {$ftTitle|truncate:48:"…"|escape}</a></li>
				{foreach from=$ftToc item=t}
					<li><a class="l{$t[2]}" href="#{$t[0]|escape}">{$t[1]|escape}</a></li>
				{/foreach}
			</ol>
		</nav>
		<main class="ftmain" id="ftMain">
			<article class="ftpage">
				<a id="ft-top"></a>
				{if $ftPreview}<div class="prevbar">Preview — this full text is <b>not active</b> yet, so the public cannot see it.</div>{/if}
				<h1 class="doc">{$ftTitle|escape}</h1>
				{if $ftStats}<p class="ftmeta">{$ftStats|escape}</p>{/if}
				<div class="ftcontent cft"{if $ftHasTex} data-cft-tex="1"{/if}>{$ftContent nofilter}</div>
			</article>
		</main>
	</div>
	{literal}
	<script>
	(function(){
		var body=document.body, nav=document.getElementById('ftNav'), main=document.getElementById('ftMain'),
			content=document.querySelector('.ftcontent'), toggle=document.getElementById('ftToggle');
		var narrow=function(){return window.matchMedia('(max-width:860px)').matches;};
		toggle.addEventListener('click',function(){ if(narrow()){body.classList.toggle('ftnav-open');} else {body.classList.toggle('ftnav-hidden');} });
		// font size
		var fs=1; try{fs=parseFloat(localStorage.getItem('cftFs'))||1;}catch(e){}
		function apply(){content.style.setProperty('--ftfs',fs+'em'); try{localStorage.setItem('cftFs',fs);}catch(e){}}
		document.getElementById('ftPlus').addEventListener('click',function(){fs=Math.min(1.6,fs+0.1);apply();});
		document.getElementById('ftMinus').addEventListener('click',function(){fs=Math.max(0.8,fs-0.1);apply();});
		apply();
		// close drawer on link tap (mobile), smooth scroll handled by CSS + anchor
		var links=[].slice.call(nav.querySelectorAll('a'));
		links.forEach(function(a){ a.addEventListener('click',function(){ if(narrow())body.classList.remove('ftnav-open'); }); });
		// scroll-spy: highlight current bookmark
		var targets=links.map(function(a){var id=a.getAttribute('href').slice(1);return {a:a,el:document.getElementById(id)||document.querySelector('[id="'+id+'"]')};}).filter(function(x){return x.el;});
		function spy(){
			var top=main.scrollTop, best=null, bestTop=-1e9;
			targets.forEach(function(t){ var y=t.el.offsetTop-80; if(y<=top+4 && y>bestTop){bestTop=y;best=t;} });
			if(!best&&targets.length)best=targets[0];
			links.forEach(function(a){a.classList.remove('on');});
			if(best)best.a.classList.add('on');
		}
		main.addEventListener('scroll',function(){window.requestAnimationFrame(spy);});
		spy();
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
