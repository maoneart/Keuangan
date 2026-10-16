# MEMORY & SPESIFIKASI PROYEK: KEUANGAN

## 📌 Deskripsi Proyek
Aplikasi Web Manajemen Keuangan Pribadi/Usaha berbasis PHP Native & MySQL dengan antarmuka yang bersih, responsif, dan kaya fitur.

## 🛠️ Stack Teknologi
- **Backend**: PHP (Native)
- **Database**: MySQL (`db_keuangan.sql`)
- **Frontend**: HTML5, CSS (Custom & Bootstrap/Tailwind di `assets/`), JavaScript
- **Keamanan**: Session Management, Password Hashing, Prepared Statements/Sanitasi Data

## 📂 Struktur Utama Berkas & Modul
- `index.php` : Dashboard utama (Ringkasan saldo, statistik transaksi, grafik/ringkasan)
- `transaksi.php` & `proses_transaksi.php` : Manajemen pemasukan & pengeluaran
- `tabungan.php`, `proses_tabungan.php`, `riwayat_tabungan.php` : Manajemen target & simpanan tabungan
- `hutang.php`, `proses_hutang.php`, `riwayat_hutang.php` : Manajemen hutang & piutang
- `kategori.php` & `proses_kategori.php` : Pengaturan kategori transaksi
- `laporan.php` & `export.php` : Laporan keuangan & ekspor data (PDF/Excel/CSV)
- `login.php`, `register.php`, `logout.php`, `profile.php` : Otentikasi & manajemen profil pengguna
- `config/` & `includes/` : File koneksi database (`config/koneksi.php`) dan komponen reusable (header, navbar, sidebar, footer)

## 🎯 Aturan Pengembangan Proyek Keuangan
1. **Validasi Data Strict**: Setiap perubahan saldo/transaksi harus memverifikasi input angka, ID pengguna, dan sanitasi query SQL.
2. **Auto Check Syntax**: Setiap modifikasi file PHP harus diuji dengan `check_code_syntax` untuk memastikan 0 syntax error.
3. **Catat Perubahan**: Setiap penambahan/modifikasi fitur wajib dicatat di `CHANGELOG.md`.

## ☁️ Cloud Architecture & REST API (JagoanHosting)
- **Cloud Database**: `maonear1_keuangan` di JagoanHosting MariaDB (User: `maonear1_admin`).
- **Production API Base URL**: `https://api.maoneart.my.id/keuangan/`
- **Tersedia Endpoints**:
  - `status.php` : Healthcheck koneksi DB & hitung data real-time
  - `transaksi.php` : GET list, POST create, DELETE transaksi
  - `hutang.php` : GET list, POST create/pay cicilan
  - `tabungan.php` : GET list, POST target & setoran tabungan
  - `kategori.php` : Master kategori
  - `sync.php` : Batch offline-first sync
  - `settings.php` : Penyimpanan setting & Gemini API key
- **CORS**: Enabled `*` untuk integrasi client mobile / local web app.

