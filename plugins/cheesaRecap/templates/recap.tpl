{**
 * plugins/generic/cheesaRecap/templates/recap.tpl
 *
 * Halaman Rekap Kontributor (editor & reviewer) dengan filter tahun.
 *}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$pageTitle|escape} — {$journalName|escape}</title>
<style>
	body {ldelim} font-family: -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #eef1f4; color: #222; margin: 0; padding: 16px 20px; {rdelim}
	.wrap {ldelim} max-width: none; width: 100%; margin: 0 auto; {rdelim}
	h1 {ldelim} font-size: 1.3rem; margin: 0 0 .25rem; {rdelim}
	.sub {ldelim} color: #666; font-size: .9rem; margin: 0 0 1rem; {rdelim}
	.bar {ldelim} background: #fff; border: 1px solid #e0e3e6; border-radius: 8px; padding: .75rem 1rem; display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; align-items: flex-end; margin-bottom: 1.25rem; {rdelim}
	.bar label {ldelim} display: block; font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; color: #777; margin-bottom: .2rem; {rdelim}
	.bar select {ldelim} font: inherit; padding: .35rem .5rem; border: 1px solid #c7ccd1; border-radius: 5px; background: #fff; {rdelim}
	.bar .spacer {ldelim} flex: 1; {rdelim}
	.btn {ldelim} font: inherit; font-size: .85rem; padding: .4rem .8rem; border-radius: 5px; border: 1px solid #006798; background: #006798; color: #fff; text-decoration: none; cursor: pointer; {rdelim}
	.btn.sec {ldelim} background: #fff; color: #006798; {rdelim}
	.card {ldelim} background: #fff; border: 1px solid #e6e8ea; border-left: 5px solid #c7ccd1; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,.08); margin-bottom: 1.5rem; overflow: hidden; {rdelim}
	.card > h2 {ldelim} margin: 0; padding: .7rem 1rem; font-size: .98rem; border-bottom: 1px solid #eee; {rdelim}
	.card.editor {ldelim} border-left-color: #2a9d4a; {rdelim}
	.card.editor > h2 {ldelim} background: #ecf7ee; color: #1f7a38; {rdelim}
	.card.reviewer {ldelim} border-left-color: #0d8a8f; {rdelim}
	.card.reviewer > h2 {ldelim} background: #e6f5f5; color: #0b6e72; {rdelim}
	.tblwrap {ldelim} overflow-x: auto; {rdelim}
	table {ldelim} width: 100%; border-collapse: collapse; font-size: .84rem; {rdelim}
	th, td {ldelim} padding: .4rem .6rem; border-bottom: 1px solid #f0f0f0; text-align: left; white-space: nowrap; {rdelim}
	thead th {ldelim} position: sticky; top: 0; background: #f7f9fa; border-bottom: 1px solid #ddd; font-weight: 700; {rdelim}
	td.num, th.num {ldelim} text-align: center; padding-left: .35rem; padding-right: .35rem; {rdelim}
	td.total, th.total {ldelim} text-align: center; font-weight: 700; background: #fafbfc; {rdelim}
	tr:nth-child(even) td {ldelim} background: #fcfcfd; {rdelim}
	.src {ldelim} font-size: .72rem; color: #fff; background: #9aa7b1; border-radius: 3px; padding: .05rem .4rem; {rdelim}
	.src.lama {ldelim} background: #c9871b; {rdelim}
	.src.both {ldelim} background: #7b4ea8; {rdelim}
	.empty {ldelim} padding: 1rem; color: #888; font-size: .88rem; {rdelim}
	.err {ldelim} background: #fdecea; border: 1px solid #f5c6cb; color: #8a1c1c; padding: .6rem .9rem; border-radius: 6px; margin-bottom: 1rem; font-size: .85rem; {rdelim}
	.count {ldelim} color: #888; font-weight: 400; font-size: .8rem; {rdelim}
	.backlink {ldelim} display: inline-flex; align-items: center; gap: .35rem; margin-bottom: .75rem; font-size: .85rem; color: #006798; text-decoration: none; {rdelim}
	.backlink:hover {ldelim} text-decoration: underline; {rdelim}
</style>
</head>
<body>
<div class="wrap">
	<a class="backlink" href="{$backUrl|escape}">&larr; Kembali ke Dasbor</a>
	<h1>{$pageTitle|escape}</h1>
	<p class="sub">{$journalName|escape}</p>

	{if $recapError}<div class="err">{$recapError|escape}</div>{/if}

	<form class="bar" method="get" action="{$baseUrl|escape}">
		<div>
			<label for="year">Tahun</label>
			<select id="year" name="year" onchange="this.form.submit()">
				<option value="">Semua tahun</option>
				{foreach from=$allYears item=y}
					<option value="{$y|escape}"{if $selectedYear eq $y} selected{/if}>{$y|escape}</option>
				{/foreach}
			</select>
		</div>
		<div>
			<label for="role">Tampilkan</label>
			<select id="role" name="role" onchange="this.form.submit()">
				<option value=""{if $role eq ''} selected{/if}>Editor &amp; Reviewer</option>
				<option value="editor"{if $role eq 'editor'} selected{/if}>Editor saja</option>
				<option value="reviewer"{if $role eq 'reviewer'} selected{/if}>Reviewer saja</option>
			</select>
		</div>
		<div style="flex:1;min-width:180px;">
			<label for="searchName">Cari nama</label>
			<input type="text" id="searchName" placeholder="Ketik nama atau email&hellip;" autocomplete="off" style="width:100%;font:inherit;padding:.35rem .5rem;border:1px solid #c7ccd1;border-radius:5px;">
		</div>
		<div>
			<a class="btn sec" href="{$baseUrl|escape}?format=csv&amp;year={$selectedYear|escape:'url'}&amp;role={$role|escape:'url'}">Ekspor CSV</a>
		</div>
	</form>

	{if $role neq 'reviewer'}
		<div class="card editor">
			<h2>Editor <span class="count">({$editorTotal} orang)</span></h2>
			{if $editors}
				<div class="tblwrap"><table>
					<thead><tr>
						<th>Nama</th><th>Email</th><th>Afiliasi</th><th>Negara</th><th>Sumber</th>
						{foreach from=$yearsCols item=y}<th class="num">{$y|escape}</th>{/foreach}
						<th class="total">Total</th>
					</tr></thead>
					<tbody>
						{foreach from=$editors item=r}
							<tr>
								<td>{$r.name|escape}</td>
								<td>{$r.email|escape}</td>
								<td>{$r.affiliation|escape}</td>
								<td>{$r.country|escape}</td>
								<td><span class="src{if $r.source eq 'OJS lama'} lama{elseif $r.source eq 'OJS baru + lama'} both{/if}">{$r.source|escape}</span></td>
								{foreach from=$yearsCols item=y}<td class="num">{if $r.counts[$y]}{$r.counts[$y]}{else}&middot;{/if}</td>{/foreach}
								<td class="total">{$r.total}</td>
							</tr>
						{/foreach}
					</tbody>
				</table></div>
			{else}
				<div class="empty">Tidak ada data editor untuk filter ini.</div>
			{/if}
		</div>
	{/if}

	{if $role neq 'editor'}
		<div class="card reviewer">
			<h2>Reviewer <span class="count">({$reviewerTotal} orang)</span></h2>
			{if $reviewers}
				<div class="tblwrap"><table>
					<thead><tr>
						<th>Nama</th><th>Email</th><th>Afiliasi</th><th>Negara</th><th>Sumber</th>
						{foreach from=$yearsCols item=y}<th class="num">{$y|escape}</th>{/foreach}
						<th class="total">Total</th>
					</tr></thead>
					<tbody>
						{foreach from=$reviewers item=r}
							<tr>
								<td>{$r.name|escape}</td>
								<td>{$r.email|escape}</td>
								<td>{$r.affiliation|escape}</td>
								<td>{$r.country|escape}</td>
								<td><span class="src{if $r.source eq 'OJS lama'} lama{elseif $r.source eq 'OJS baru + lama'} both{/if}">{$r.source|escape}</span></td>
								{foreach from=$yearsCols item=y}<td class="num">{if $r.counts[$y]}{$r.counts[$y]}{else}&middot;{/if}</td>{/foreach}
								<td class="total">{$r.total}</td>
							</tr>
						{/foreach}
					</tbody>
				</table></div>
			{else}
				<div class="empty">Tidak ada data reviewer untuk filter ini.</div>
			{/if}
		</div>
	{/if}

	<p class="sub">Reviewer dihitung hanya dari review yang diselesaikan (yang menolak/tak merespons tidak dihitung); editor dari jumlah artikel yang ditugaskan.</p>
</div>
{literal}
<script>
(function(){
	var inp = document.getElementById('searchName');
	if (!inp) return;
	function norm(s){ return (s||'').toLowerCase(); }
	// Jangan submit form saat menekan Enter di kotak cari.
	inp.addEventListener('keydown', function(e){ if (e.key === 'Enter') e.preventDefault(); });
	inp.addEventListener('input', function(){
		var q = norm(inp.value).trim();
		var cards = document.querySelectorAll('.card');
		for (var c = 0; c < cards.length; c++){
			var rows = cards[c].querySelectorAll('tbody tr');
			var shown = 0;
			for (var i = 0; i < rows.length; i++){
				var tds = rows[i].querySelectorAll('td');
				var name = tds[0] ? norm(tds[0].textContent) : '';
				var email = tds[1] ? norm(tds[1].textContent) : '';
				var match = !q || name.indexOf(q) > -1 || email.indexOf(q) > -1;
				rows[i].style.display = match ? '' : 'none';
				if (match) shown++;
			}
			var none = cards[c].querySelector('.nomatch');
			if (shown === 0 && q){
				if (!none){
					none = document.createElement('div');
					none.className = 'nomatch';
					none.style.cssText = 'padding:.75rem 1rem;color:#888;font-size:.85rem;';
					none.textContent = 'Tidak ada yang cocok dengan pencarian.';
					var wrap = cards[c].querySelector('.tblwrap') || cards[c];
					wrap.parentNode.insertBefore(none, wrap.nextSibling);
				}
				none.style.display = '';
			} else if (none){
				none.style.display = 'none';
			}
		}
	});
})();
</script>
{/literal}
</body>
</html>
