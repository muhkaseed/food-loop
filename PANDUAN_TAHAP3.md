# PANDUAN TAHAP 3 — AUTENTIKASI, ROLE, DAN VERIFIKASI TENANT

## 1. Memasang file
1. Ekstrak `food-loop-tahap3.zip`, salin isinya ke folder project (`C:\laragon\www\food-loop`), pilih **Timpa/Replace**.
2. Hapus file bawaan yang tidak dipakai lagi: `resources\views\welcome.blade.php` (boleh dibiarkan, tidak mengganggu).
3. File `.env` dan folder `vendor` tidak ikut dan tidak berubah.

File baru/diubah:
- `bootstrap/app.php` : alias middleware `role` dan `tenant.approved`, arah redirect login
- `routes/web.php` : semua route (publik, auth, admin, tenant, customer)
- `app/Http/Middleware/EnsureRole.php`, `EnsureTenantApproved.php`
- `app/Http/Controllers/Auth/` : LoginController, RegisterController
- `app/Http/Controllers/Admin/` : DashboardController, TenantVerificationController
- `app/Http/Controllers/Tenant/` : DashboardController, StoreStatusController
- `app/Http/Controllers/Customer/DashboardController.php`
- `app/Providers/AppServiceProvider.php` : pagination Bootstrap 5
- `resources/views/` : layouts, components, auth, home, customer, tenant, admin
- `public/assets/css/foodloop.css`, `public/assets/js/foodloop.js`
- `tests/Feature/AuthRoleTest.php`

## 2. Perintah terminal (di folder project)
```
php artisan storage:link
php artisan config:clear
php artisan route:clear
php artisan view:clear
```
`storage:link` agar foto toko yang diunggah bisa tampil. Hasil: `The [public\storage] link has been connected...`
Jika muncul error izin/symlink: tutup terminal Laragon, buka lagi dengan **Run as administrator**, ulangi.
Jika link sudah ada, pesannya "link already exists" (aman).

## 3. Jalankan website
Pilih salah satu:
- Laragon: buka `http://food-loop.test` (Laragon membuat alamat ini otomatis; jika belum, klik kanan Laragon > Apache > Reload).
- Atau: `php artisan serve` lalu buka `http://localhost:8000`.

Halaman ini butuh internet (Bootstrap, ikon, dan font diambil dari CDN).

## 4. Cara menguji (ikuti urutan)
**A. Admin**
1. Buka `/login`, masuk dengan `ADMIN_EMAIL` dan `ADMIN_PASSWORD` dari `.env`.
2. Seharusnya masuk ke **Dashboard Admin** dengan 3 kartu (0 tenant menunggu, 0 tenant disetujui, 0 customer). Klik Keluar.

**B. Daftar Tenant**
1. Buka `/register/tenant`, isi semua data, unggah 2 foto (JPG/PNG/WEBP maks 2 MB).
2. Seharusnya masuk ke halaman **Status Toko** dengan label kuning "Menunggu verifikasi" dan foto tampil.
3. Coba buka `/tenant/dashboard` : harus dialihkan kembali ke Status Toko dengan peringatan.
4. Keluar.

**C. Verifikasi oleh Admin**
1. Login sebagai Admin. Menu **Verifikasi Tenant** punya badge angka 1.
2. Klik **Periksa** pada toko tadi, cek data dan foto.
3. Coba **Tolak** tanpa alasan : harus muncul pesan alasan wajib diisi. Lalu tolak dengan alasan.
4. Login lagi sebagai Tenant : Status Toko menampilkan label merah beserta alasan, dan ada form **Ajukan Ulang**. Perbaiki data lalu ajukan ulang : status kembali "Menunggu".
5. Admin kini **Setujui** toko. Tenant login lagi : masuk ke **Dashboard Tenant** dengan label hijau "Disetujui".

**D. Customer dan keamanan role**
1. Daftar customer di `/register`. Seharusnya masuk ke halaman Customer.
2. Saat login sebagai customer, buka `/admin/dashboard` dan `/tenant/dashboard` : harus muncul **403** (akses ditolak).
3. Saat login sebagai tenant, buka `/admin/dashboard` : harus 403.
4. Saat belum login, buka `/customer/dashboard` : harus dialihkan ke `/login`.

**E. Responsif**
Perkecil lebar jendela browser (atau tekan F12 lalu ikon ponsel). Menu berubah menjadi tombol hamburger dan sidebar dashboard pindah ke atas.

## 5. Tes otomatis
```
php artisan test
```
Hasil yang seharusnya muncul: **27 tes lulus** (`Tests: 27 passed`) .
Tes ini memakai SQLite di memori, jadi tidak menyentuh database MySQL Anda. Jika muncul error `could not find driver`, aktifkan ekstensi `pdo_sqlite` di Laragon (Menu > PHP > Extensions).

## 6. Jika error
- Gambar toko tidak tampil → jalankan `php artisan storage:link`.
- Tampilan polos tanpa gaya → pastikan terhubung internet dan `public/assets/css/foodloop.css` ada.
- `Class ... not found` → jalankan `composer dump-autoload`.
- `419 Page Expired` → muat ulang halaman form lalu coba lagi.
Kirim teks error aslinya ke saya.
