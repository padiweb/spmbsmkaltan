# SPMB SMK Alhikmah Tanon (Laravel)

Sistem penerimaan peserta didik baru. **Tidak ada yang perlu diubah di kode setiap tahun** — semua dikelola dari panel admin.

## Tiap tahun ajaran baru (± 2 menit, tanpa menyentuh kode)
1. Login di `/masuk` (satu form untuk calon siswa & admin; admin memakai username) → **Tahun Ajaran & Gelombang** → isi nama (mis. `2028/2029`), pilih *Salin gelombang dari* tahun lalu. Tanggal gelombang bergeser +1 tahun otomatis; pilihan pendaftaran (FIKS/CADANGAN/voucher) ikut tersalin.
2. **Kelola** tahun baru: sesuaikan tanggal & komponen biaya tiap gelombang (tambah/ubah/hapus), strategi pilihan pendaftaran, dan **periode buka–tutup pendaftaran** (tanggal opsional + saklar manual). Halaman memberi peringatan bila jadwal gelombang tumpang tindih atau ada celah.
3. **Jadikan aktif** saat siap diumumkan: beranda memakai tahun baru dan pendaftaran tahun sebelumnya otomatis ditutup. Dashboard mengingatkan bila tahun berikutnya belum dibuat.
4. Data tahun lama tetap tersimpan (filter tahun di daftar pendaftar); siswa lama tetap bisa login untuk cetak bukti / daftar ulang.

Jurusan (dengan foto), **fasilitas (dengan foto)**, beasiswa, teks beranda, kontak, catatan bukti pendaftaran, dan template WhatsApp juga diubah dari panel admin. Foto yang diunggah disimpan di `public/uploads/` (tidak ikut git) — cadangkan folder ini bersama database.

### Strategi pendaftaran (tanpa ubah kode)
Di **Tahun Ajaran & Gelombang → Pilihan pendaftaran** admin mengatur apa saja yang bisa dipilih calon siswa (bawaan: FIKS masuk Gelombang Khusus/pertama, CADANGAN masuk gelombang saat mendaftar):
- **Masuk gelombang mana** saat mendaftar: gelombang saat mendaftar (wajib / jika ada), gelombang sebelum yang berjalan, selalu gelombang pertama, gelombang termurah, gelombang tertentu yang dipilih admin, atau ditetapkan panitia nanti.
- **Masa berlaku** pilihan (mulai/sampai tanggal) — mis. voucher yang hanya berlaku sampai tanggal tertentu.
- **Potongan** nominal (Rp) atau persen, **beasiswa** terkait, dan **kode voucher** opsional.
- Pilihan ikut tersalin ke tahun ajaran baru. Panitia tetap bisa mengubah gelombang/potongan per pendaftar.

### QR pada bukti pendaftaran
Setiap bukti cetak punya QR unik. Publik yang memindai melihat halaman **keaslian dokumen** (nama disamarkan). Panitia yang sedang login otomatis dibawa ke halaman **Daftar Ulang** untuk menandai pendaftar sudah daftar ulang — bisa dengan kamera HP atau alat pemindai USB (menu *Daftar Ulang (Scan QR)*).

## Instalasi (hosting / server)
Syarat: PHP ≥ 8.3 (ekstensi mbstring, pdo_mysql, fileinfo, gd/zip), MySQL/MariaDB, Composer.

```bash
composer install --no-dev --optimize-autoloader   # sudah termasuk library QR (chillerlan/php-qrcode)
cp .env.example .env            # lalu isi APP_URL, DB_*, FONNTE_TOKEN
php artisan key:generate
php artisan migrate --force
php artisan spmb:install        # buat admin + data awal + tahun ajaran pertama (password ditampilkan SEKALI)
php artisan storage:link        # tidak wajib; berkas pendaftar sengaja TIDAK publik
```
- **Document root harus folder `public/`** (bukan root proyek). Di cPanel: arahkan domain/subdomain ke `.../public`.
- Aset frontend ter-build ada di `public/build` (ikut repo, jadi hosting tidak perlu Node). Bila mengubah tampilan: `npm install && npm run build`.
- Satu cron saja (untuk siaran WhatsApp bertahap):
  `* * * * * cd /path/aplikasi && php artisan schedule:run >> /dev/null 2>&1`
- Produksi: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`.

## Terhubung ke website sekolah (tanpa digabung)
Aplikasi ini sengaja terpisah dari website utama (`daftar.smkaltan.sch.id`) karena menyimpan data pribadi & ijazah.
Agar tulisan "Dibuka Pendaftaran ..." di website utama ikut otomatis tiap tahun, website utama cukup membaca
endpoint publik read-only `GET /api/status` (JSON, tanpa data pendaftar, di-cache 5 menit, CORS terbuka):

```json
{"school":"...","year":"2027/2028","registration_open":true,
 "current_wave":{"name":"Gelombang 1","state":"open","period":"1 Maret – 31 Maret 2027","total_fee":1500000},
 "waves":[...],"urls":{"register":"https://daftar.../buat-akun"}}
```

Contoh di website utama (JavaScript, tempel di halaman beranda):
```html
<span id="spmb-badge">Pendaftaran Siswa Baru</span>
<script>
fetch('https://daftar.smkaltan.sch.id/api/status')
  .then(r => r.json())
  .then(d => {
    document.getElementById('spmb-badge').textContent =
      (d.registration_open ? 'Dibuka Pendaftaran Siswa Baru ' : 'Informasi Pendaftaran ') + (d.year || '');
  }).catch(() => {});
</script>
```

## Memperbarui aplikasi yang sudah berjalan
`composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan view:clear` — migrasi menambah pilihan pendaftaran bawaan (FIKS/CADANGAN) dan token QR untuk pendaftar lama.

## Pindah data dari aplikasi lama
Isi `LEGACY_DB_*` di `.env`, lalu:
```bash
php artisan spmb:import-legacy 2026/2027 --uploads=/path/ke/uploads-lama --dry-run   # cek dulu
php artisan spmb:import-legacy 2026/2027 --uploads=/path/ke/uploads-lama
```
Password siswa lama tetap berlaku (hash dipakai apa adanya). Berkas disalin ke penyimpanan privat.

## Keamanan (ringkas)
- Kredensial hanya di `.env` (tidak ada di kode). Token Fonnte: `FONNTE_TOKEN`.
- Query via Eloquent (anti SQL injection), output Blade ter-escape (anti XSS), CSRF di semua form.
- Password di-hash; **tidak dikirim lewat WhatsApp**. Login dibatasi percobaan (pendaftar & admin).
- Berkas ijazah/foto di `storage/app/private`, hanya bisa dibuka lewat controller yang cek hak akses.
- Gelombang & status ditentukan server (tidak bisa dimanipulasi dari form).
- Peran: Administrator (penuh) dan Panitia (pendaftar, daftar ulang & siaran saja). Tidak ada file reset/test di web.
- Ekspor CSV menetralkan formula Excel.

## Tes
`php artisan test` (43 tes: alur pendaftaran, hak akses, berkas privat, tahun ajaran, impor data lama, dll.)
