{**
 * plugins/generic/cheesaEditorCertificate/templates/verify.tpl
 * Halaman verifikasi publik (tanpa login).
 *}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi Dokumen Editor — {$ecJournal|escape}</title>
{literal}
<style>
	:root { --navy:#030271; --navy-2:#1b1a8f; --accent:#ed991f; --ok:#1f8a4c; --red:#c62828; --line:#e4e7f0; --muted:#5e6580; --ink:#1d2140; }
	*{box-sizing:border-box;} html,body{margin:0;}
	body{min-height:100vh;background:#eef0f7;color:var(--ink);font:15px/1.6 "Noto Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;display:flex;align-items:flex-start;justify-content:center;padding:40px 16px;}
	.card{background:#fff;border:1px solid var(--line);border-radius:14px;max-width:620px;width:100%;overflow:hidden;box-shadow:0 6px 24px rgba(3,2,113,.08);}
	.hd{padding:18px 22px;color:#fff;background:linear-gradient(135deg,var(--navy),var(--navy-2));display:flex;align-items:center;gap:12px;}
	.hd .logo{width:40px;height:40px;border-radius:10px;background:var(--accent);display:grid;place-items:center;font-weight:800;}
	.hd h1{margin:0;font-size:17px;} .hd p{margin:2px 0 0;font-size:12px;color:rgba(255,255,255,.8);}
	.bd{padding:22px;}
	form{display:flex;gap:8px;margin:0 0 6px;flex-wrap:wrap;}
	input{flex:1;min-width:180px;font:inherit;padding:10px 12px;border:1px solid #cdd1e1;border-radius:9px;letter-spacing:1px;text-transform:uppercase;}
	button{padding:10px 18px;border:0;border-radius:9px;background:var(--navy);color:#fff;font-weight:700;cursor:pointer;}
	.res{margin-top:18px;border-radius:12px;padding:16px 18px;}
	.res.ok{background:#ecf8f1;border:1px solid #b9e4cb;}
	.res.no{background:#fdecec;border:1px solid #f3c0c0;color:#7f1d1d;}
	.res h2{margin:0 0 10px;font-size:16px;}
	.res.ok h2{color:var(--ok);}
	table{width:100%;border-collapse:collapse;font-size:14px;}
	td{padding:5px 0;vertical-align:top;} td.k{width:120px;color:var(--muted);}
	.muted{color:var(--muted);font-size:13px;}
	.badge{display:inline-block;background:var(--ok);color:#fff;border-radius:99px;padding:2px 10px;font-size:12px;font-weight:700;margin-left:6px;}
</style>
{/literal}
</head>
<body>
<div class="card">
	<div class="hd"><div class="logo">C</div><div><h1>Verifikasi Dokumen Editor</h1><p>{$ecJournal|escape}</p></div></div>
	<div class="bd">
		<form method="get" action="{$ecVerifyUrl|escape}">
			<input type="text" name="code" value="{$ecCode|escape}" placeholder="Masukkan kode verifikasi" autocomplete="off" autocapitalize="characters">
			<button type="submit">Verifikasi</button>
		</form>
		<p class="muted">Masukkan kode yang tertera di bagian bawah Surat Tugas / Certificate.</p>

		{if $ecSubmitted}
			{if $ecResult}
				<div class="res ok">
					<h2>✓ Dokumen sah <span class="badge">VALID</span></h2>
					<table>
						<tr><td class="k">Jenis</td><td>{$ecResult.docType|escape}</td></tr>
						<tr><td class="k">Nomor</td><td>{$ecResult.no|escape}</td></tr>
						<tr><td class="k">Nama</td><td><b>{$ecResult.name|escape}</b></td></tr>
						<tr><td class="k">Instansi</td><td>{$ecResult.instansi|escape}</td></tr>
						<tr><td class="k">Peran</td><td>{$ecResult.role|escape}</td></tr>
						<tr><td class="k">Artikel</td><td>{$ecResult.title|escape}</td></tr>
						<tr><td class="k">Tanggal</td><td>{$ecResult.date|escape}</td></tr>
					</table>
				</div>
			{else}
				<div class="res no"><h2>✗ Tidak ditemukan</h2><p style="margin:0">Kode <b>{$ecCode|escape}</b> tidak cocok dengan dokumen mana pun di jurnal ini. Periksa kembali kodenya.</p></div>
			{/if}
		{/if}
	</div>
</div>
</body>
</html>
