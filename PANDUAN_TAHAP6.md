# PANDUAN TAHAP 6 — Customer (Marketplace, Keranjang, Checkout, Pesanan)

## Yang dikerjakan di tahap ini
- Beranda (kategori, produk diskon terbesar, toko tersedia), katalog dengan pencarian, filter kategori & harga, dan urutan.
- Detail produk dan detail toko (bisa dibuka tanpa login).
- Keranjang: tamu memakai session, customer memakai database. Saat login/daftar, keranjang tamu digabung (dibatasi stok).
- Checkout **per toko** (satu pesanan = satu toko), pilih jadwal ambil, bayar QRIS atau Cash di toko.
- Pesanan Saya (Aktif / Riwayat), detail pesanan, unggah bukti QRIS, kode pengambilan.
- Ringkasan akun, profil + ganti password, notifikasi (badge di navbar).

## Cara memasang
1. Ekstrak `food-loop-tahap6.zip` ke folder proyek `food-loop` (timpa file yang sama).
2. Tidak ada migration baru. Jalankan di terminal Laragon:
   ```
   cd C:\laragon\www\food-loop
   php artisan optimize:clear
   php artisan storage:link
   ```
   (`storage:link` cukup sekali; abaikan jika sudah ada.)
3. Jalankan `php artisan serve` atau buka lewat Laragon.

## Cara menguji
Siapkan data: login Admin → setujui satu Tenant → login Tenant → isi profil, unggah QRIS, tambah produk (stok, jadwal ambil).
1. Buka `/` tanpa login: produk muncul. Coba `/products?q=roti`, filter kategori, harga, urutan.
2. Buka detail produk, klik **Tambah ke Keranjang** sebagai tamu → badge keranjang naik.
3. Login sebagai Customer → keranjang tamu tetap ada. Coba jumlah melebihi stok → ditolak.
4. **Checkout toko ini** → pilih jadwal & metode.
   - Cash: pesanan terbuat, stok berkurang, kode ambil tampil.
   - QRIS: scan QRIS → unggah bukti → status "Menunggu verifikasi".
5. Login Tenant → Pembayaran: setujui bukti → proses pesanan sampai Selesai. Customer melihat notifikasi.
6. Keranjang berisi 2 toko → checkout satu per satu (dua pesanan terpisah).
7. Produk Tenant yang dinonaktifkan/habis/kedaluwarsa tidak muncul di katalog dan tidak bisa dibeli.

## Hasil yang diharapkan
`php artisan test` → **117 tes lulus** (86 sebelumnya + 30 tes Customer + ExampleTest).

## Keamanan yang diterapkan
- Harga, total, status pesanan/pembayaran, dan user_id dari browser **diabaikan**; semua dihitung ulang dari database.
- Checkout dalam transaksi DB dengan `lockForUpdate` (stok terakhir hanya untuk satu pembeli).
- Pesanan/bukti milik customer lain → 404. Bukti bayar disimpan di disk privat.
- Upload bukti: hanya JPG/PNG/WEBP ≤ 2 MB; hanya pesanan QRIS yang masih pending.
- Tenant/Admin tidak dapat memakai keranjang & checkout (403).

## Catatan
- Customer belum bisa membatalkan pesanannya sendiri (tidak ada di dokumen konsep). Perlu persetujuan jika ingin ditambahkan.
- Halaman notifikasi baru untuk Customer; Tenant/Admin belum punya halaman notifikasi.
- Perbaikan di luar fitur: `ExampleTest` kini memakai RefreshDatabase karena beranda membaca database.
