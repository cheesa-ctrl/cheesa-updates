# Journal Portal Widgets (OJS 3.3)

Plugin generic yang menambahkan 13 blok sidebar. Bisa dipakai dengan tema apa pun.

| Blok | Sumber data |
|---|---|
| Widget: Journal Issue (cover) | Terbitan terbaru (cover + tautan) |
| Widget: Quick Actions | Tombol Submit Your Paper, Become a Reviewer, ikon media sosial (Settings) |
| Widget: Journal Menu | Daftar `ikon|Label|URL` (Settings) |
| Widget: Author Diversity | Kolom *Country* penulis artikel terbit (otomatis) |
| Widget: News | Pengumuman jurnal (otomatis) |
| Widget: Keywords Cloud | Kata kunci artikel terbit (otomatis) |
| Widget: Most Accessed | Statistik abstrak OJS (otomatis; sepanjang waktu / 12 bulan) |
| Widget: Editorial Board | Daftar manual (Settings) |
| Widget: Published Volumes | Terbitan per tahun (otomatis) |
| Widget: Visitors | Statistik OJS per negara (perlu Geo Location di Usage Statistics) |
| Widget: Google Scholar Citation | Angka diisi manual dari profil Google Scholar |
| Widget: Scopus Citation | PDF dari Scopus (Settings); tautan "Scopus source" membuka halaman `/scopusCitedness` |
| Widget: Poster / Flyer | URL gambar + tautan (Settings) |

## Pasang
1. Settings > Website > Plugins > **Upload A New Plugin** → `journalWidgets-1.0.0.tar.gz`.
2. Aktifkan **Journal Portal Widgets** (kategori Generic Plugins), klik panah > **Settings**, isi, Save.
3. Settings > Website > Appearance > **Sidebar Management**: pindahkan blok berawalan **"Widget:"** ke Sidebar, atur urutan, Save.

Data statistik (Keywords, Most Accessed, Diversity, Visitors, Volumes) disimpan sementara sesuai pengaturan
"Simpan data statistik (jam)" agar tidak membebani server; menyimpan Settings akan menghitung ulang.
Isi `-` pada kolom tautan untuk menyembunyikan tombol (mis. Become a Reviewer).

## Scopus Citation dari PDF
Settings > bagian **Scopus Citation**: pilih PDF hasil *Print > Save as PDF* dari Scopus, periksa ringkasannya, lalu klik **Simpan data Scopus**.
- Daftar dokumen CHEESA: tabel artikel dan jumlah dokumen.
- Halaman *View cited by*: total sitasi dan grafik per tahun. Semua dokumen harus tampil sebelum dicetak (ubah *Display … results*); bila tidak lengkap, grafik lama dipertahankan.

Halaman `/scopusCitedness` memuat kartu angka, artikel paling banyak disitir, sitasi per tahun, sitasi menurut tahun terbit, sebaran sitasi, dan tabel artikel. Semuanya dihitung dari PDF.

PDF dibaca di browser dengan pdf.js 3.11.174 (`js/vendor`, Apache-2.0) dan tidak disimpan di server. Tautan "Source" di bawah tabel memakai link Google Drive yang diisi di Settings.

## Dengan Portal Theme
Portal Theme otomatis menaruh Journal Issue, Author Diversity, News, Keywords, Most Accessed, dan Poster
di kolom kiri, sisanya di kolom kanan. Urutan bisa diubah di Appearance > Theme (opsi Blok kolom KIRI/KANAN).
Dengan tema lain, blok tampil di sidebar biasa sesuai urutan di Sidebar Management.
