# CHEESA Novelty Theme (OJS 3.3)

Child theme dari Default Theme dengan tata letak 3 kolom bergaya Novelty dan warna CHEESA.

## Pasang
1. **Backup dulu**: salin isi *Journal style sheet*, *Header Content*, dan *Additional content in footer*
   (Settings > Website > Appearance > Advanced) ke file teks.
2. Settings > Website > Plugins > **Upload A New Plugin** → pilih `cheesaNovelty-1.0.0.tar.gz` → Save.
3. Aktifkan **CHEESA Novelty Theme** (kategori Theme Plugins).
4. Settings > Website > Appearance > **Theme** → pilih *CHEESA Novelty Theme* → Save.
5. Muat ulang beranda (Ctrl+F5).

## Kode lama
Stylesheet dan script CHEESA lama sudah dibawa di dalam tema (`styles/cheesa-legacy.css`, `js/cheesa-legacy.js`).
- Tema langsung bekerja walau kode lama masih ada di Appearance: script yang sama di tema otomatis dilewati.
- Setelah tampilan dicek, kode lama boleh dirapikan:
  - *Journal style sheet*: hapus file stylesheet (sudah ada di tema).
  - *Header Content*: hapus semua blok `<script>`/`<style>` CHEESA.
  - *Additional content in footer*: hapus blok `<script>`/`<style>`, **tetap simpan HTML footer** (alamat, kontak, ticker, View Statistic).
- Bila kode lama ingin tetap dipakai dari Appearance, set opsi *Kode CHEESA lama* = "Jangan muat".

## Opsi tema (CHEESA Plugin > Theme Dashboard)
- Warna utama & aksen
- Urutan blok kolom kiri / kanan (judul blok, dipisah koma)
- Tautan tombol *Submit Your Paper* dan *Become a Reviewer*
- Media sosial (`Nama|URL` per baris)
- Logo indeksasi (`Nama|URL logo|URL tautan` per baris; kosong = dibuat dari blok *CHEESA Profiles*)
- Tab *Upcoming Issue* (terbitan belum terbit berikutnya + artikel terjadwal)
- Daftar artikel Current Issue di beranda

## Copot / kembali
Pilih kembali *Default Theme* di Appearance > Theme, lalu tempel lagi backup kode lama bila sudah dihapus.

## Dashboard tema (1.13.0)
Buka dari dasbor OJS: **CHEESA Plugin > Theme Dashboard**, atau tombol *Theme dashboard* di kiri bawah situs saat login sebagai pengelola.
- Hanya untuk Journal Manager / Journal Editor.
- Sejak 1.14.0 semua isian Appearance (Theme, Setup, Advanced) ada di dashboard. Di Appearance > Theme hanya tersisa pilihan tema dan tautan ke dashboard;
  tab Setup dan Advanced disembunyikan selama tema ini aktif. Datanya tetap disimpan di tempat yang sama dengan OJS, jadi muncul lagi bila tema diganti.
- Pratinjau menampilkan perubahan sebelum disimpan. Pengunjung baru melihatnya setelah Save.

## Navigation, editor, dan reviewer (1.15.0)
- **Pages**: halaman dari Website > Setup > Navigation (Custom Page) dan Static Pages dalam satu daftar. Halaman baru disimpan sebagai halaman Navigation.
- **Menu**: urutan, submenu, judul, dan tautan pada menu utama dan menu pengguna. Membuat atau menghapus menu itu sendiri tetap di OJS.
- **Editors and reviewers**: dua daftar terpisah. *Import from a page* membaca daftar dari halaman yang sudah ada. Kartu menggantikan isi halaman yang dipilih;
  teks aslinya tetap tersimpan dan muncul lagi bila pilihan halaman dikembalikan ke None.

## Hero dan widget menjadi bagian tema (1.16.0)
Plugin Journal Hero dan Journal Widgets (Journal Portal Widgets) tidak diperlukan lagi.
- Urutan: perbarui tema dulu, buka beranda sekali, cek tampilannya, baru nonaktifkan dan hapus kedua plugin itu.
  Bila keduanya masih aktif, tema menahan tampilannya sehingga tidak muncul dua kali.
- Pengaturan hero, widget, dan data PDF Scopus dibaca dari tempat simpan yang sama (`journalheroplugin`, `journalwidgetsplugin`), jadi tidak perlu diisi ulang. Menghapus plugin lewat OJS tidak menghapus data itu.
- Isian yang dulu ganda kini satu: warna dan font (Colours and fonts), tombol cepat dan media sosial (Buttons and social media),
  daftar editor (Editors and reviewers), kartu Journal Issue dan Quick Actions (Sidebar).
- Bagian baru: **Widgets** (isi widget) dan **Citations** (Scopus dari PDF, Google Scholar). pdf.js 3.11.174 (`js/vendor`, Apache-2.0) hanya dimuat saat PDF dipilih.

## Kolom beranda di Sidebar (1.17.0)
Kolom kiri dan kanan beranda diatur di **Sidebar**, bersama sakelar hidup/mati blok; **Home page** hanya berisi isi beranda.
Susunan yang sudah ada dipakai sampai diubah dan disimpan dari dashboard. Setelah itu kolom mengikuti nama blok, bukan judulnya.

## Warna judul hero dan footer baru (1.18.0)
- **Hero > Title colour**: warna judul hero sendiri, lepas dari *Header and menu highlight*. Bawaannya putih.
- Footer: tulisan 15-19px, tata letak baru, HTML footer tidak perlu diubah. Bila *Footer background* dipilih terang, tulisannya otomatis gelap.

## Custom Block di dashboard (1.19.0)
Blok dari plugin **Custom Block Manager** disunting di **Sidebar**: klik *Edit* di bawah nama blok. Blok baru dan hapus blok juga di sana.
Plugin itu harus tetap aktif, karena isi blok disimpan dan ditampilkan olehnya. Isi yang sama tetap bisa dibuka dari plugin.

## Semua pengaturan tampilan (1.19.0)
Bagian baru di dashboard: **Journal details**, **Information and privacy**, **Announcements**, **Lists and dates**, dan kode plugin Custom Header di **Advanced** (bila plugin itu aktif).
Datanya disimpan di tempat yang sama dengan OJS (Journal > Masthead dan Website > Setup), jadi bisa diubah dari kedua tempat.

## Tampilan pengumuman dan letak logo indeksasi (1.20.0)
- **Announcements > Layout on the home page**: Slider, Highlight, Cards, atau List. Jumlahnya mengikuti *Announcements on the home page* (0 = tidak tampil).
- **Indexing > Place on the home page**: di atas informasi jurnal (bawaan), di bawah pengumuman, atau di bawah terbitan.
- Pratinjau dashboard sekarang menjalankan script yang sama dengan situsnya, termasuk slider.

## Peringkat artikel, Editorial Pick, dan hak akses (1.21.0)
- **Article rankings**: halaman `/rankings` dengan empat peringkat, lima tata letak, periode, dan saringan. Widget *Most Accessed* memakai hitungan yang sama.
- **Editorial Pick**: artikel pilihan di beranda, dipilih sendiri, terbaru, atau paling banyak dibaca.
- Dashboard hanya untuk kelompok **Journal Manager** dan **Journal Editor**. Production Editor, Section Editor, dan peran lain tidak bisa membukanya.
