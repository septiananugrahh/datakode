# Datakode Manager

Aplikasi PHP + MySQL sederhana untuk mengelola daftar kode.

## Isi
- `index.php` — endpoint JSON publik, menghasilkan `{"codes":["ABP","IPX"]}`
- `admin.php` — halaman manajemen (login, tambah, edit, hapus, cari, import massal)
- `config.php` — konfigurasi database dan akun admin
- `schema.sql` — pembuatan database dan tabel
- `.htaccess` — menonaktifkan directory listing dan melindungi file konfigurasi

## Instalasi
1. Buat database dan tabel dengan mengimpor `schema.sql` melalui phpMyAdmin.
2. Edit `config.php`: isi `DB_NAME`, `DB_USER`, `DB_PASS`.
3. Ganti `ADMIN_PASSWORD` dengan password yang kuat. Jangan biarkan `GANTI_PASSWORD_INI`.
4. Upload semua file ke folder web yang menjadi URL `https://test.my.id/datakode/`.
5. Pastikan hosting menggunakan PHP 8.0+ dan ekstensi PDO MySQL aktif.
6. Buka `https://test.my.id/datakode/admin.php` untuk login.
7. Endpoint userscript tetap `https://test.my.id/datakode/` dan mengembalikan JSON.

## Catatan
Jika URL `/datakode/` saat ini sudah digunakan oleh file JSON statis, backup file lama terlebih dahulu sebelum menggantinya. Endpoint baru membaca kode langsung dari tabel MySQL. Jangan menghapus data lama sebelum kode-kodenya diimpor ke aplikasi.
