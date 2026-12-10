# PANDUAN TAHAP 7 — Pengujian Akhir FOOD LOOP

## Hasil pengujian otomatis (sudah dijalankan)
`php artisan test` → **122 tes lulus, 0 gagal**:
- AuthRoleTest 27 · AdminTest 16 · TenantTest 43 · CustomerTest 30 · SecurityTest 5 · ExampleTest 1
- SecurityTest: semua route terproteksi diarahkan ke login untuk tamu; setiap role ditolak (403/404) saat membuka route role lain; nama produk/toko berisi `<script>` di-escape; akun suspended tidak bisa login.
- Uji alur browser otomatis (tanpa styling): cari produk → tambah ke keranjang (tamu) → login (keranjang ikut) → checkout cash → kode ambil tampil → riwayat & notifikasi terbuka, 0 error JavaScript.
- `migrate:fresh --seed` dan `foodloop:expire` berjalan benar pada database kosong.

## Yang BELUM bisa saya uji (mohon dicek di Laragon)
Lingkungan saya tidak bisa memuat Bootstrap/CDN dan tidak punya MySQL, jadi dua hal ini perlu dicek langsung:
1. Tampilan visual & responsif.
2. Perilaku pada MySQL asli.

## Checklist uji manual
Persiapan: `php artisan migrate:fresh --seed`, `php artisan storage:link`, `php artisan optimize:clear`.

**Auth & role**
- [ ] Login Admin (email/password dari .env), Tenant, Customer → masuk ke dashboard masing-masing.
- [ ] Customer membuka `/admin/dashboard` atau `/tenant/dashboard` → ditolak (403).
- [ ] Tenant baru (pending) tidak bisa membuka menu produk sebelum disetujui Admin.

**Admin**
- [ ] Setujui / tolak / tangguhkan Tenant; tangguhkan Customer; CRUD kategori; lihat pesanan & laporan.

**Tenant**
- [ ] Isi profil, unggah QRIS, tambah produk (foto, stok, jadwal ambil), ubah stok.
- [ ] Verifikasi bukti QRIS, konfirmasi cash, ubah status sampai Selesai.

**Customer**
- [ ] Katalog: cari, filter, urutkan. Produk habis/kedaluwarsa tidak muncul.
- [ ] Keranjang 2 toko → checkout satu per satu (2 pesanan terpisah).
- [ ] QRIS: unggah bukti (JPG/PNG ≤ 2 MB); file PDF ditolak.
- [ ] Dua browser berbeda berebut stok terakhir → hanya satu berhasil.

**Responsif (buka DevTools → mode perangkat, lebar 390 px, 768 px, 1280 px)**
- [ ] Beranda, katalog, detail produk, keranjang, checkout, detail pesanan: tidak ada scroll horizontal, tombol mudah ditekan.
- [ ] Dashboard Admin/Tenant: sidebar berubah menjadi blok di atas pada layar kecil, tabel bisa digeser.

## Sebelum dikumpulkan / dipamerkan
- Ubah `.env`: `APP_DEBUG=false` bila dipresentasikan di server publik; jangan unggah `.env` ke GitHub.
- Ganti password Admin di `.env` dengan yang kuat, lalu `php artisan migrate:fresh --seed` pada database baru.
- Jadwalkan `php artisan foodloop:expire` (atau biarkan expiry otomatis saat halaman dibuka — sudah berjalan).

## Keterbatasan yang diketahui (sesuai konsep, tidak ditambah tanpa persetujuan)
- Customer belum bisa membatalkan pesanannya sendiri.
- Halaman notifikasi hanya untuk Customer.
- Laravel Boost (dari CLAUDE.md proyek) tidak terpasang karena akses packagist diblokir di lingkungan saya; tidak memengaruhi aplikasi.
