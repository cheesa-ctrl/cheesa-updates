{**
 * plugins/generic/cheesaEditorCertificate/templates/mine.tpl
 * Dokumen milik editor sendiri.
 *}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Surat Tugas Saya — CHEESA</title>
{literal}
<style>
	:root { --navy:#030271; --navy-2:#1b1a8f; --accent:#ed991f; --ok:#1f8a4c; --teal:#0d8a8f; --line:#e4e7f0; --soft:#f5f6fb; --muted:#5e6580; --ink:#1d2140; }
	*{box-sizing:border-box;} html,body{margin:0;}
	body{min-height:100vh;background:#eef0f7;color:var(--ink);font:14px/1.5 "Noto Sans",Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;}
	a{color:var(--navy);}
	.top{position:sticky;top:0;z-index:10;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 24px;background:#fff;border-bottom:1px solid #e1e4ef;box-shadow:0 2px 10px rgba(3,2,113,.05);}
	.crumb{display:flex;align-items:center;gap:10px;font-weight:600;}
	.crumb .dot{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;background:var(--navy);color:#fff;font-weight:800;}
	.crumb .j{color:var(--muted);font-weight:500;}
	.nav{display:flex;gap:6px;flex-wrap:wrap;}
	.nav a{padding:6px 12px;border-radius:8px;color:var(--navy);text-decoration:none;font-weight:600;font-size:13px;}
	.nav a:hover{background:#f1f2fb;}
	.wrap{max-width:980px;width:100%;margin:0 auto;padding:22px 24px 60px;}
	.head{display:flex;align-items:center;gap:14px;padding:18px 22px;margin:0 0 16px;border-radius:14px;color:#fff;background:radial-gradient(120% 140% at 100% 0,rgba(237,153,31,.35) 0,rgba(237,153,31,0) 45%),linear-gradient(135deg,var(--navy) 0,var(--navy-2) 100%);}
	.head .logo{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:var(--accent);color:#fff;font-weight:800;font-size:20px;}
	.head h1{margin:0;font-size:18px;} .head p{margin:2px 0 0;font-size:12.5px;color:rgba(255,255,255,.82);}
	.card{background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden;}
	table{width:100%;border-collapse:collapse;font-size:13px;}
	th,td{padding:.6rem .8rem;border-bottom:1px solid #f0f1f5;text-align:left;vertical-align:middle;}
	thead th{background:#fafbff;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.03em;}
	.id{background:var(--navy);color:#fff;border-radius:6px;padding:1px 8px;font-size:12px;font-weight:700;}
	.pill{font-size:11px;font-weight:700;border-radius:99px;padding:.1rem .55rem;color:#fff;}
	.pill.yes{background:var(--ok);} .pill.no{background:#9aa7b1;}
	.btn{display:inline-flex;align-items:center;gap:6px;padding:7px 13px;border-radius:8px;border:1px solid var(--navy);background:var(--navy);color:#fff!important;font-weight:600;font-size:12.5px;text-decoration:none!important;white-space:nowrap;}
	.btn:hover{background:var(--navy-2);} .muted{color:var(--muted);} .empty{padding:1.2rem;color:#888;}
	code{font-family:ui-monospace,Menlo,Consolas,monospace;background:#f3f4fa;border-radius:5px;padding:1px 5px;font-size:12px;}
</style>
{/literal}
</head>
<body>
<header class="top">
	<div class="crumb"><span class="dot">C</span><span>Surat Tugas Saya</span><span class="j">· {$ecJournal|escape}</span></div>
	<nav class="nav">{if $ecIsApprover}<a href="{$ecManageUrl|escape}">Kelola</a>{/if}<a href="{$ecDashUrl|escape}">← Dasbor</a></nav>
</header>
<main class="wrap">
	<div class="head"><div class="logo">C</div><div><h1>Surat Tugas / Sertifikat Saya</h1><p>{$ecMyName|escape} — unduh dokumen untuk artikel yang Anda tangani (setelah disetujui editor utama).</p></div></div>
	<div class="card">
		<table>
			<thead><tr><th>Artikel</th><th>Peran</th><th>Jenis</th><th>Nomor</th><th>Status</th><th style="text-align:right">Dokumen</th></tr></thead>
			<tbody>
			{foreach from=$ecRows item=r}
				<tr>
					<td><span class="id">#{$r.id}</span> {$r.title|escape}</td>
					<td>{$r.role|escape}</td>
					<td>{$r.docType|escape}</td>
					<td>{if $r.no}<code>{$r.no|escape}</code>{else}<span class="muted">—</span>{/if}</td>
					<td>{if $r.approved}<span class="pill yes">Siap</span>{else}<span class="pill no">Menunggu approval</span>{/if}</td>
					<td style="text-align:right">{if $r.approved}<a class="btn" href="{$r.docUrl|escape}" target="_blank">Lihat / Unduh</a>{else}<span class="muted" style="font-size:12px">belum tersedia</span>{/if}</td>
				</tr>
			{foreachelse}
				<tr><td colspan="6"><div class="empty">Belum ada artikel yang Anda tangani sebagai editor/section editor.</div></td></tr>
			{/foreach}
			</tbody>
		</table>
	</div>
	<p class="muted" style="font-size:12.5px;margin-top:12px">Dokumen muncul di sini setelah editor utama menyetujuinya. Untuk menyimpan sebagai PDF: buka dokumen, lalu Cetak → “Simpan sebagai PDF”.</p>
</main>
</body>
</html>
