{**
 * plugins/generic/cheesaRecap/templates/recap.tpl
 *
 * Halaman Rekap Kontributor (editor & reviewer) dengan filter tahun.
 * Gaya mengikuti CHEESA Control Panel.
 *}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{$pageTitle|escape} — {$journalName|escape}</title>
{literal}
<style>
	:root {
		--navy: #030271; --navy-2: #1b1a8f; --accent: #ed991f; --ok: #1f8a4c; --teal: #0d8a8f;
		--red: #c62828; --line: #e4e7f0; --soft: #f5f6fb; --muted: #5e6580; --ink: #1d2140;
	}
	html, body { margin: 0; }
	* , *::before, *::after { box-sizing: border-box; }
	body { min-height: 100vh; background: #eef0f7; color: var(--ink);
		font: 14px/1.5 "Noto Sans", Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }

	/* top bar sticky */
	.rcp-top { position: sticky; top: 0; z-index: 10; display: flex; align-items: center; justify-content: space-between;
		gap: 12px; flex-wrap: wrap; padding: 10px 24px; background: #fff; border-bottom: 1px solid #e1e4ef;
		box-shadow: 0 2px 10px rgba(3,2,113,.05); }
	.rcp-crumb { display: flex; align-items: center; gap: 10px; min-width: 0; font-weight: 600; }
	.rcp-crumb .dot { width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center;
		background: var(--navy); color: #fff; font-weight: 800; }
	.rcp-crumb .j { color: var(--muted); font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 42vw; }
	.rcp-nav { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
	.rcp-nav a { padding: 6px 12px; border-radius: 8px; color: var(--navy); text-decoration: none; font-weight: 600; font-size: 13px; border: 1px solid transparent; }
	.rcp-nav a:hover { background: #f1f2fb; border-color: #dfe2f2; }

	.rcp-wrap { max-width: 1680px; width: 100%; margin: 0 auto; padding: 24px 24px 60px; }

	/* kepala bergradasi */
	.rcp-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
		padding: 18px 22px; margin: 0 0 16px; border-radius: 14px; color: #fff;
		background: radial-gradient(120% 140% at 100% 0, rgba(237,153,31,.35) 0, rgba(237,153,31,0) 45%), linear-gradient(135deg, var(--navy) 0, var(--navy-2) 100%); }
	.rcp-brand { display: flex; align-items: center; gap: 14px; min-width: 0; }
	.rcp-logo { flex: 0 0 auto; width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center;
		background: var(--accent); color: #fff; font-weight: 800; font-size: 20px; box-shadow: 0 6px 16px rgba(0,0,0,.2); }
	.rcp-brand h1 { margin: 0; font-size: 18px; font-weight: 700; color: #fff; line-height: 1.25; }
	.rcp-brand p { margin: 2px 0 0; font-size: 12.5px; color: rgba(255,255,255,.80); }

	/* ringkasan */
	.rcp-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin: 0 0 16px; }
	.rcp-stat { padding: 12px 14px; border: 1px solid var(--line); border-radius: 12px; background: #fff; }
	.rcp-stat span { display: block; font-size: 11.5px; letter-spacing: .04em; text-transform: uppercase; color: var(--muted); font-weight: 600; }
	.rcp-stat b { display: block; margin-top: 2px; font-size: 22px; line-height: 1.2; color: var(--navy); }
	.rcp-stat b small { font-size: 12px; font-weight: 600; color: var(--muted); }
	.rcp-stat.ed { border-left: 4px solid var(--ok); }
	.rcp-stat.rv { border-left: 4px solid var(--teal); }

	/* filter bar */
	.rcp-bar { display: flex; flex-wrap: wrap; gap: 12px 18px; align-items: flex-end;
		background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; margin: 0 0 18px; }
	.rcp-bar .fld label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 600; margin: 0 0 4px; }
	.rcp-bar select, .rcp-bar input { font: inherit; font-size: 13px; padding: 8px 10px; border: 1px solid #cdd1e1; border-radius: 8px; background: #fff; color: var(--ink); }
	.rcp-bar select:focus, .rcp-bar input:focus { outline: 2px solid rgba(3,2,113,.22); border-color: var(--navy); }
	.rcp-bar .grow { flex: 1; min-width: 200px; }
	.rcp-bar .grow input { width: 100%; }
	.rcp-bar .act { margin-left: auto; }

	.btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; border: 1px solid var(--navy);
		background: var(--navy); color: #fff !important; font-weight: 600; font-size: 13px; line-height: 1.2; cursor: pointer;
		text-decoration: none !important; white-space: nowrap; transition: background .15s; }
	.btn:hover { background: var(--navy-2); }
	.btn.sec { background: #fff; color: var(--navy) !important; border-color: #c9cde3; }
	.btn.sec:hover { border-color: var(--navy); background: #f6f7fd; }

	/* kartu tabel */
	.card { background: #fff; border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 1px 3px rgba(3,2,113,.05);
		margin: 0 0 18px; overflow: hidden; }
	.card > h2 { display: flex; align-items: center; gap: 10px; margin: 0; padding: 14px 18px; font-size: 15px; color: #fff;
		background: linear-gradient(135deg, var(--navy) 0, var(--navy-2) 100%); }
	.card > h2 .ic { width: 26px; height: 26px; border-radius: 8px; display: grid; place-items: center; font-size: 13px; font-weight: 800; background: rgba(255,255,255,.16); }
	.card.editor { border-top: 3px solid var(--ok); }
	.card.reviewer { border-top: 3px solid var(--teal); }
	.card > h2 .count { margin-left: auto; font-weight: 500; font-size: 12.5px; color: rgba(255,255,255,.82); }

	.tblwrap { overflow-x: auto; }
	table { width: 100%; border-collapse: collapse; font-size: 13px; }
	th, td { padding: .5rem .7rem; border-bottom: 1px solid #f0f1f5; text-align: left; white-space: nowrap; }
	thead th { position: sticky; top: 0; background: var(--soft); border-bottom: 1px solid #dcdfea; font-weight: 700; color: var(--navy);
		font-size: 11.5px; letter-spacing: .02em; text-transform: uppercase; }
	td.num, th.num { text-align: center; padding-left: .4rem; padding-right: .4rem; }
	td.total, th.total { text-align: center; font-weight: 700; background: #fafbff; color: var(--navy); }
	tbody tr:hover td { background: #f7f8fe; }
	td .nm { font-weight: 600; color: var(--ink); }
	.src { font-size: 11px; font-weight: 700; color: #fff; background: #9aa7b1; border-radius: 99px; padding: .1rem .55rem; }
	.src.lama { background: var(--accent); }
	.src.baru { background: var(--ok); }
	.src.both { background: var(--navy); }
	.empty, .nomatch { padding: 1rem 1.1rem; color: #888; font-size: .88rem; }

	.err { background: #fdecec; border: 1px solid #f3c0c0; color: #7f1d1d; padding: .7rem 1rem; border-radius: 10px; margin: 0 0 14px; font-size: .88rem; }
	.foot { margin: 6px 2px 0; font-size: 12.5px; color: var(--muted); }

	@media (max-width: 560px) { .rcp-stats { grid-template-columns: 1fr; } .rcp-bar .act { margin-left: 0; } }
</style>
{/literal}
</head>
<body>
<header class="rcp-top">
	<div class="rcp-crumb"><span class="dot">C</span><span>CHEESA Editorial Recap</span><span class="j">· {$journalName|escape}</span></div>
	<nav class="rcp-nav">
		<a href="{$backUrl|escape}">← Kembali ke Dasbor</a>
	</nav>
</header>

<main class="rcp-wrap">
	<div class="rcp-head">
		<div class="rcp-brand">
			<div class="rcp-logo">C</div>
			<div>
				<h1>{$pageTitle|escape}</h1>
				<p>Rekap editor &amp; reviewer yang bekerja — termasuk data dari OJS lama</p>
			</div>
		</div>
	</div>

	{if $recapError}<div class="err">{$recapError|escape}</div>{/if}

	<div class="rcp-stats">
		<div class="rcp-stat ed"><span>Editor</span><b>{$editorTotal} <small>orang</small></b></div>
		<div class="rcp-stat rv"><span>Reviewer</span><b>{$reviewerTotal} <small>orang</small></b></div>
		<div class="rcp-stat"><span>Tahun</span><b style="font-size:18px;padding-top:4px">{if $selectedYear}{$selectedYear|escape}{else}Semua tahun{/if}</b></div>
	</div>

	<form class="rcp-bar" method="get" action="{$baseUrl|escape}">
		<div class="fld">
			<label for="year">Tahun</label>
			<select id="year" name="year" onchange="this.form.submit()">
				<option value="">Semua tahun</option>
				{foreach from=$allYears item=y}
					<option value="{$y|escape}"{if $selectedYear eq $y} selected{/if}>{$y|escape}</option>
				{/foreach}
			</select>
		</div>
		<div class="fld">
			<label for="role">Tampilkan</label>
			<select id="role" name="role" onchange="this.form.submit()">
				<option value=""{if $role eq ''} selected{/if}>Editor &amp; Reviewer</option>
				<option value="editor"{if $role eq 'editor'} selected{/if}>Editor saja</option>
				<option value="reviewer"{if $role eq 'reviewer'} selected{/if}>Reviewer saja</option>
			</select>
		</div>
		<div class="fld grow">
			<label for="searchName">Cari nama</label>
			<input type="text" id="searchName" placeholder="Ketik nama atau email&hellip;" autocomplete="off">
		</div>
		<div class="act">
			<a class="btn sec" href="{$baseUrl|escape}?format=csv&amp;year={$selectedYear|escape:'url'}&amp;role={$role|escape:'url'}">⬇ Ekspor CSV</a>
		</div>
	</form>

	{if $role neq 'reviewer'}
		<div class="card editor">
			<h2><span class="ic">E</span>Editor <span class="count">{$editorTotal} orang</span></h2>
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
								<td><span class="nm">{$r.name|escape}</span></td>
								<td>{$r.email|escape}</td>
								<td>{$r.affiliation|escape}</td>
								<td>{$r.country|escape}</td>
								<td><span class="src{if $r.source eq 'OJS lama'} lama{elseif $r.source eq 'OJS baru + lama'} both{elseif $r.source eq 'OJS baru'} baru{/if}">{$r.source|escape}</span></td>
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
			<h2><span class="ic">R</span>Reviewer <span class="count">{$reviewerTotal} orang</span></h2>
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
								<td><span class="nm">{$r.name|escape}</span></td>
								<td>{$r.email|escape}</td>
								<td>{$r.affiliation|escape}</td>
								<td>{$r.country|escape}</td>
								<td><span class="src{if $r.source eq 'OJS lama'} lama{elseif $r.source eq 'OJS baru + lama'} both{elseif $r.source eq 'OJS baru'} baru{/if}">{$r.source|escape}</span></td>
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

	<p class="foot">Reviewer dihitung hanya dari review yang diselesaikan (yang menolak/tak merespons tidak dihitung); editor dari jumlah artikel yang ditugaskan.</p>
</main>
{literal}
<script>
(function(){
	var inp = document.getElementById('searchName');
	if (!inp) return;
	function norm(s){ return (s||'').toLowerCase(); }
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
