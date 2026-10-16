# CHANGELOG - KEUANGAN

Semua pembaruan, perbaikan bug, dan penambahan fitur pada proyek **Keuangan** dicatat secara rinci di file ini.

---

## [1.1.0] - 2026-10-16
### Ditambahkan
- **Cloud Database Shared Hosting**: Pembuatan database online `maonear1_keuangan` di JagoanHosting via cPanel UAPI dengan user `maonear1_admin`.
- **REST API Endpoints di `api.maoneart.my.id/keuangan/`**: Deploy API lengkap (transaksi, hutang, tabungan, kategori, status, sync, settings) aktif online 24/7.
- **Dedicated Tabungan API (`api/tabungan.php`)**: Endpoint CRUD target tabungan dan setoran tabungan.
- **Dashboard Cloud Sync di `profile.php`**: Kartu integrasi Cloud Database & REST API dengan tombol tes koneksi real-time via MaoneArt Glassmorphism Modal.

---

## [Ingatan Sistem Diaktifkan] - 2025-05-20
### Ditambahkan
- Penambahan file `MEMORY.md` untuk mengabadikan arsitektur dan struktur proyek Keuangan.
- Penambahan sistem tracking otomatis `CHANGELOG.md` untuk setiap pembaruan kode.
