{**
 * plugins/generic/cheesaFullText/templates/layoutcheck.tpl — periksa peran paragraf di berkas referensi
 *}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Check reference — CHEESA</title>
<link rel="stylesheet" href="{$ftCssUrl|escape}">
</head>
<body>
<header class="top">
	<div class="crumb"><span class="dot">C</span><span>Check reference</span><span class="j">· {$ftJournal|escape}</span></div>
	<nav class="nav"><a href="{$ftLayoutUrl|escape}">← Article Layout</a></nav>
</header>
<main class="wrap">
	{foreach from=$ftWarnings item=w}<div class="note err">! {$w|escape}</div>{/foreach}
	<div class="card">
		<h2>{$ftRef.name|escape}</h2>
		<p class="muted">{$ftPage|escape}</p>
		{if $ftTokens}<p>Placeholders found: {$ftTokens|escape}. The first page is filled through these placeholders.</p>{/if}
		<p>Each part below shows the line in the reference whose style is copied. If a line is wrong, pick the right one.</p>
		<form method="post" action="{$ftSaveUrl|escape}">
			{csrf}
			<table class="roles"><tbody>
			{foreach from=$ftRoles item=r}
				<tr><td><label for="r-{$r.key|escape}">{$r.name|escape}</label></td><td><select id="r-{$r.key|escape}" name="roles[{$r.key|escape}]" data-v="{$r.value|escape}"></select><div class="muted" style="font-size:12px"></div></td></tr>
			{/foreach}
			</tbody></table>
			<br><button class="btn" type="submit">Save</button>
		</form>
	</div>
</main>
<script type="application/json" id="paras">{$ftParasJson}</script>
<script>
{literal}
(function(){
	var P=JSON.parse(document.getElementById('paras').textContent);
	document.querySelectorAll('.roles select').forEach(function(s){
		var v=+s.getAttribute('data-v'),d=s.nextElementSibling;
		s.add(new Option('(not in this file)','-1'));
		P.forEach(function(p){s.add(new Option((p.i+1)+'. '+p.text.slice(0,90),p.i));});
		s.value=String(v);
		function show(){var p=P.filter(function(x){return String(x.i)===s.value;})[0];d.textContent=p?p.desc:'';}
		s.addEventListener('change',show);show();
	});
})();
{/literal}
</script>
</body>
</html>
