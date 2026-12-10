# PANDUAN TAHAP 5 — FITUR TENANT

## 1. Memasang file
1. Ekstrak `food-loop-tahap5.zip`, salin isinya ke folder project (`C:\laragon\www\food-loop`), pilih **Timpa/Replace**.
2. Tidak ada migration baru, jadi **tidak perlu** `migrate`. Data Anda tetap aman.
3. Pastikan `php artisan storage:link` sudah pernah dijalankan (dari Tahap 3), supaya foto produk dan QRIS tampil.

File baru/diubah:
- `routes/web.php` (route Tenant bertambah)
- `app/Http/Controllers/Tenant/` : ProfileController, QrisController, ProductController, StockController, OrderController, PaymentController, SalesController, SettingsController, DashboardController (diubah), Concerns/ResolvesTenant
- `app/Models/Product.php`, `Order.php`, `Notification.php` (aturan stok, status, dan kedaluwarsa)
- `app/Console/Commands/ExpireOrders.php` (perintah `foodloop:expire`)
- `resources/views/tenant/` (semua halaman Tenant), `resources/views/layouts/dashboard.blade.php` (menu Tenant)
- `database/seeders/DemoOrderSeeder.php` (data uji coba, opsional)
- `tests/Feature/TenantTest.php`

## 2. Perintah terminal (folder project)
```
php artisan view:clear
php artisan route:clear
php artisan test
```
Hasil yang seharusnya muncul: **86 tes lulus**.

## 3. Cara menguji (login sebagai Tenant yang sudah DISETUJUI Admin)
Menu sidebar: Dashboard, Profil Toko, Kelola Produk, Tambah Produk, Kelola Stok, Pengaturan QRIS, Pesanan Masuk, Verifikasi Pembayaran, Riwayat Penjualan, Pengaturan Akun.
Tenant yang belum disetujui hanya melihat Status Toko dan Pengaturan Akun.

**A. Pengaturan QRIS**: unggah gambar QRIS apa saja (PNG/JPG, maks 2 MB), isi nama pemilik, simpan. Pratinjau tampil di kanan. Coba unggah PDF: harus ditolak. Matikan saklar "QRIS aktif" lalu simpan: label berubah Nonaktif.

**B. Profil Toko**: ubah nama/alamat lalu simpan. Unggah foto depan baru (menggantikan yang lama). Foto tambahan maksimal 5 dan boleh dihapus. Foto depan/dalam tidak bisa dihapus, hanya diganti.

**C. Tambah Produk**
1. Isi semua kolom, unggah 1 sampai 5 foto (foto pertama jadi foto utama).
2. Coba harga diskon sama atau lebih besar dari harga normal: harus muncul "Harga diskon harus lebih rendah dari harga normal."
3. Coba tanggal kedaluwarsa kemarin atau batas pengambilan yang sudah lewat: harus ditolak.
4. Simpan produk yang valid: muncul di **Kelola Produk** berstatus Aktif.
5. Klik **Ubah**: ganti foto utama, hapus foto, tambah foto. Produk tidak boleh kehilangan semua foto.
6. Matikan "Tampilkan produk kepada customer": status menjadi Nonaktif.

**D. Kelola Stok**: ubah stok jadi 0, status otomatis Habis. Isi lagi, status kembali Aktif. Stok negatif atau huruf harus ditolak.

**E. Pesanan dan pembayaran** (belum ada fitur checkout Customer sampai Tahap 6). Untuk mencoba sekarang, buat 3 pesanan contoh lewat terminal:
```
php artisan db:seed --class=DemoOrderSeeder
```
Seeder ini hanya jalan jika `APP_ENV=local`, dan hanya membuat pesanan untuk tenant pertama yang disetujui. Di akhir akan tercetak email dan password akun customer demo (catat). Jika dijalankan dua kali, tidak menambah lagi.

Lalu di akun Tenant:
1. **Pesanan Masuk**: ada 3 pesanan berstatus Menunggu. Buka satu per satu.
2. **Pesanan QRIS dengan bukti (Menunggu verifikasi)**: bukti pembayaran tampil. Coba tombol **Tolak Bukti** tanpa alasan (harus ditolak), lalu dengan alasan. Atau **Pembayaran Valid (Lunas)**. Setelah lunas, tombol **Konfirmasi Pesanan** aktif.
3. **Pesanan QRIS belum ada bukti**: tombol Konfirmasi nonaktif dengan penjelasan.
4. **Pesanan Cash**: klik **Uang Cash Sudah Diterima**, lalu proses: Konfirmasi, Mulai Siapkan, Tandai Siap Diambil, Selesaikan. Pesanan hanya bisa Selesai kalau pembayaran lunas.
5. **Batalkan Pesanan** (untuk yang belum lunas): stok produk kembali. Cek di Kelola Stok.
6. **Verifikasi Pembayaran**: tab "QRIS menunggu verifikasi", "Cash belum diterima", dan "Riwayat".
7. **Riwayat Penjualan**: menampilkan pesanan yang sudah Selesai pada rentang tanggal.
8. Dashboard: angka pesanan baru, menunggu verifikasi, dan pendapatan lunas ikut berubah.

**F. Keamanan antar-tenant**: daftar tenant kedua dan setujui lewat Admin. Salin alamat sebuah produk/pesanan tenant pertama (misal `/tenant/orders/1`) lalu buka saat login sebagai tenant kedua: harus muncul halaman **404**.

## 4. Pesanan kedaluwarsa (otomatis)
Pesanan yang belum dibayar dan melewati batas waktu otomatis menjadi **Kedaluwarsa** dan stoknya dikembalikan. Pengecekan terjadi setiap kali Tenant membuka dashboard, pesanan, atau verifikasi pembayaran. Bisa juga dijalankan manual:
```
php artisan foodloop:expire
```
Pesanan QRIS yang buktinya sedang menunggu verifikasi tidak ikut kedaluwarsa (menunggu keputusan Tenant).

## 5. Aturan yang perlu diketahui
- Pesanan yang **sudah lunas tidak bisa dibatalkan** dari akun Tenant (fitur refund memang tidak ada). Selesaikan pesanan.
- Produk yang pernah dipesan **tidak bisa dihapus**, cukup dinonaktifkan. Ini menjaga riwayat transaksi.
- Bukti pembayaran disimpan privat dan hanya bisa dilihat Tenant pemilik pesanan.

## 6. Jika error
- Foto tidak tampil → `php artisan storage:link` (di Windows kadang perlu terminal Laragon "Run as administrator").
- Menu lama masih tampil → `php artisan view:clear`.
- Seeder demo bilang "Belum ada tenant yang disetujui" → setujui dulu satu tenant lewat Admin.
Kirim teks error aslinya ke saya.
