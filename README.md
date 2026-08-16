# Aplikasi Pencatatan Keuangan Mobile (PHP Native)

Aplikasi Web Mobile-First Pencatatan Pemasukan & Pengeluaran Keuangan sederhana, cepat, modern, dan tanpa kerangka kerja (PHP Native).

## 🚀 Fitur Utama

- **Tampilan Mobile Native (Mobile-First UI)**: Dilengkapi *Bottom Navigation Bar*, kartu saldo interaktif, *Floating Action Button (+)*, serta desain responsif untuk ponsel & desktop.
- **Pencatatan Pemasukan & Pengeluaran**: Form cepat catat transaksi lengkap dengan tanggal, jumlah rupiah, kategori, dan catatan.
- **Manajemen Kategori**: Kelola kategori pemasukan & pengeluaran lengkap dengan pilihan ikon Bootstrap & warna label.
- **Laporan & Statistik**: Rekap bulanan, selisih *net cash flow*, persentase pengeluaran per kategori, dan rincian pemasukan.
- **Filter & Pencarian**: Cari transaksi berdasarkan kata kunci, filter tipe, kategori, dan periode bulan/tahun.
- **Export Data**: Ekspor seluruh atau hasil filter transaksi ke file **CSV / Excel**.

---

## 🛠️ Langkah-Langkah Import Database di phpMyAdmin

1. **Jalankan Apache & MySQL** (XAMPP / Laragon / Termux / Server Anda).
2. **Buka phpMyAdmin** di browser Anda (misalnya: `http://localhost/phpmyadmin`).
3. Klik tab **Import** (Impor).
4. Klik tombol **Choose File** (Pilih Berkas) dan pilih file **`db_keuangan.sql`** yang berada di dalam folder proyek ini.
5. Klik **Go** / **Kirim** di bagian bawah phpMyAdmin.
6. Database `db_keuangan` beserta tabel `kategori`, `transaksi`, dan sampel datanya akan otomatis dibuat dan siap digunakan!

---

## ⚙️ Konfigurasi Database (Jika Diperlukan)

Jika username / password MySQL Anda berbeda, sesuaikan di file `config/database.php`:

```php
$host = 'localhost';
$dbname = 'db_keuangan';
$username = 'root';
$password = ''; // Isikan password MySQL jika ada
```

---

## 📱 Cara Menjalankan Aplikasi

Buka browser dan akses alamat proyek Anda, contoh:
- `http://localhost/Keuangan/`
- atau jika menggunakan server PHP CLI: `php -S localhost:8000` lalu buka `http://localhost:8000`

---

## 📁 Struktur Folder

```text
/Keuangan
├── db_keuangan.sql         # Script SQL Siap Import ke phpMyAdmin
├── config/
│   └── database.php        # Koneksi Database PDO & Helper
├── assets/
│   ├── css/
│   │   └── style.css       # Style CSS Mobile-First Modern
│   └── js/
│       └── app.js          # Skrip Modal & Interaksi UI
├── includes/
│   ├── header.php          # Tag Head & Container App
│   ├── navbar.php          # Navigasi Bawah & Modal Tambah Transaksi
│   └── footer.php          # Closing Tags & JS Include
├── index.php               # Dashboard Ringkasan & Transaksi Terbaru
├── transaksi.php           # Halaman Kelola & Filter Transaksi
├── kategori.php            # Halaman Kelola Kategori Transaksi
├── laporan.php             # Halaman Laporan & Statistik Keuangan
├── proses_transaksi.php    # Backend Processor Transaksi (CRUD)
├── proses_kategori.php     # Backend Processor Kategori (CRUD)
├── export.php              # Downloader File CSV / Excel
└── README.md               # Dokumentasi Proyek
```
