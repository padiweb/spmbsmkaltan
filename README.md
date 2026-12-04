# SPMB SMK Alhikmah Tanon (Laravel)

Sistem penerimaan peserta didik baru. **Tidak ada yang perlu diubah di kode setiap tahun** — semua dikelola dari panel admin.

## Tiap tahun ajaran baru (± 2 menit, tanpa menyentuh kode)
1. Login `/admin/login` → **Tahun Ajaran & Gelombang** → isi nama (mis. `2028/2029`), pilih *Salin gelombang dari* tahun lalu, centang *aktif*.
   Tanggal semua gelombang otomatis bergeser +1 tahun.
2. Buka tahun baru → sesuaikan tanggal / biaya bila berubah.
3. Selesai. Beranda, formulir, dan penentuan gelombang otomatis mengikuti tanggal hari ini.
   Data tahun lama tetap tersimpan terpisah (filter tahun di daftar pendaftar).

Jurusan, beasiswa, teks beranda, kontak, dan template WhatsApp juga diubah dari panel admin.

## Instalasi (hosting / server)
Syarat: PHP ≥ 8.3 (ekstensi mbstring, pdo_mysql, fileinfo, gd/zip), MySQL/MariaDB, Composer.

```bash
composer install --no-dev --optimize-autoloader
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
- Peran: Administrator (penuh) dan Panitia (pendaftar & siaran saja). Tidak ada file reset/test di web.
- Ekspor CSV menetralkan formula Excel.

## Tes
`php artisan test` (21 tes: alur pendaftaran, hak akses, berkas privat, tahun ajaran, impor data lama, dll.)
