# PANDUAN TAHAP 4 — FITUR ADMIN

## 1. Memasang file
1. Ekstrak `food-loop-tahap4.zip`, salin isinya ke folder project (`C:\laragon\www\food-loop`), pilih **Timpa/Replace**.
2. Tidak ada migration baru, jadi **tidak perlu** `migrate`. Data Anda tetap aman.

File baru/diubah:
- `routes/web.php` (route Admin bertambah)
- `app/Http/Controllers/Admin/` : DashboardController (diubah), TenantController, CustomerController, CategoryController, ProductController, OrderController, ReportController, SettingsController
- `resources/views/admin/` : dashboard, tenants/all, tenants/show (diubah), customers/*, categories/*, products/*, orders/*, reports/*, settings
- `resources/views/components/badge.blade.php`
- `resources/views/layouts/dashboard.blade.php` (menu sidebar Admin lengkap)
- `public/assets/css/foodloop.css` (gaya badge dan filter)
- `tests/Feature/AdminTest.php`

## 2. Perintah terminal (folder project)
```
php artisan view:clear
php artisan route:clear
php artisan test
```
Hasil yang seharusnya muncul untuk `php artisan test`: **43 tes lulus** (27 tes Tahap 3 + 16 tes Admin).

## 3. Cara menguji (login sebagai Admin)
Menu sidebar sekarang: Dashboard, Verifikasi Tenant, Data Tenant, Data Customer, Kategori Produk, Data Produk, Data Pesanan, Laporan, Pengaturan.

**A. Dashboard**: ada 5 kartu (menunggu verifikasi, tenant disetujui, customer, produk aktif, pesanan hari ini), daftar pendaftaran tenant terbaru dan pesanan terbaru.

**B. Data Tenant**
1. Buka **Data Tenant**, coba kotak cari dan filter status.
2. Klik **Detail** pada tenant yang sudah disetujui, lalu **Tangguhkan Toko**. Status berubah menjadi "Ditangguhkan".
3. Login sebagai tenant itu di jendela lain (mode incognito): buka `/tenant/dashboard`, harus dialihkan ke Status Toko.
4. Kembali ke Admin, klik **Aktifkan Kembali**. Tenant bisa membuka dashboard lagi.

**C. Data Customer**
1. Daftarkan 1 akun customer baru, lalu buka **Data Customer** dan klik **Detail**.
2. **Nonaktifkan Akun**. Customer itu tidak bisa login (muncul pesan "Akun Anda dinonaktifkan").
3. **Aktifkan Akun** untuk mengembalikan.

**D. Kategori Produk**
1. Seharusnya sudah ada 8 kategori dari seeder.
2. Tambah kategori baru, ubah namanya, lalu hapus.
3. Tambah nama yang sudah ada: harus muncul pesan "Nama kategori sudah ada."
4. Kategori yang sudah dipakai produk tidak bisa dihapus (tombol hapus nonaktif). Ini akan terlihat setelah Tenant bisa menambah produk di Tahap 5.

**E. Data Produk dan Data Pesanan**: saat ini masih kosong ("Belum ada produk" dan "Belum ada pesanan"). Itu normal, karena produk baru bisa dibuat Tenant di Tahap 5 dan pesanan oleh Customer di Tahap 6. Halamannya hanya untuk memantau, Admin tidak mengubah produk atau pesanan.

**F. Laporan**: buka **Laporan**, pilih rentang tanggal. Kartu bernilai 0 itu normal sebelum ada transaksi. Isi tanggal akhir lebih awal dari tanggal awal: harus muncul pesan error.

**G. Pengaturan**: ubah nama/telepon, lalu ganti password (butuh password saat ini). Coba login ulang dengan password baru. Catatan: ini mengganti password Admin di database, bukan `ADMIN_PASSWORD` di `.env` (nilai di `.env` hanya dipakai saat seeder dijalankan).

## 4. Jika error
- Menu atau halaman lama masih tampil → `php artisan view:clear`.
- `Route [...] not defined` → `php artisan route:clear`.
- Halaman 403 → pastikan login sebagai Admin.
Kirim teks error aslinya ke saya.
