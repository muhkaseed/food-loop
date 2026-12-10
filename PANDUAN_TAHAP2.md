# PANDUAN TAHAP 2 — DATABASE FOOD LOOP (Laragon, Windows)

## 0. Cara memasang file
1. Ekstrak `food-loop-tahap2.zip`.
2. Salin isinya ke folder project food-loop kamu (misal `C:\laragon\www\food-loop`), pilih **Replace / Timpa** bila ditanya.
3. Jangan hapus folder `vendor` kamu. ZIP ini tidak berisi `vendor` dan tidak menimpa file `.env`.

File yang dibuat/diubah:
- `database/migrations/0001_01_01_000000_create_users_table.php` (diubah)
- `database/migrations/2026_12_03_000001 ... 000012_*.php` (12 migration baru)
- `app/Models/` : User, Tenant, TenantDocument, Category, Product, ProductImage, Cart, CartItem, Order, OrderItem, PaymentMethod, Payment, Notification
- `database/seeders/` : DatabaseSeeder, AdminSeeder, CategorySeeder
- `database/factories/UserFactory.php`
- `config/app.php` (zona waktu `Asia/Jakarta`)
- `.env.example`

## 1. Nyalakan Laragon
Buka Laragon, klik **Start All** sampai Apache dan MySQL berstatus hijau.
Buka **Terminal** di Laragon (klik kanan Laragon > Terminal, atau tombol "Terminal").

## 2. Cek versi PHP (harus 8.3 atau lebih baru)
```
php -v
```
Hasil harus `PHP 8.3.x` atau lebih tinggi. Jika lebih rendah, kirim hasilnya ke saya.

## 3. Masuk ke folder project
```
cd C:\laragon\www\food-loop
```
(sesuaikan lokasinya)

## 4. Buat database `food_loop_db` lewat terminal
Laragon menyediakan `mysql` di terminal. User default `root` dengan password kosong:
```
mysql -u root -e "CREATE DATABASE IF NOT EXISTS food_loop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "SHOW DATABASES LIKE 'food_loop_db';"
```
Hasil yang seharusnya muncul:
```
Database (food_loop_db)
food_loop_db
```
Jika muncul `Access denied`, berarti root MySQL kamu punya password. Pakai `mysql -u root -p`, lalu isi password itu juga di `DB_PASSWORD` pada langkah 5.

## 5. Atur file `.env`
Buka file `.env` di folder project, ubah/tambahkan baris berikut:
```
APP_NAME="FOOD LOOP"
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=food_loop_db
DB_USERNAME=root
DB_PASSWORD=

ADMIN_NAME="Admin FOOD LOOP"
ADMIN_EMAIL=admin@foodloop.test
ADMIN_PASSWORD="GantiDenganPasswordKuat#1"
```
Penting: isi `ADMIN_PASSWORD` dengan password pilihanmu sendiri (pakai tanda kutip). Itu password login Admin. Hapus baris lama `DB_CONNECTION=sqlite` dan baris DB_ yang di-komentar (`# DB_...`) supaya tidak dobel.

Kosongkan cache konfigurasi:
```
php artisan config:clear
```

## 6. Jalankan migration + seeder
```
php artisan migrate:fresh --seed
```
`migrate:fresh` menghapus semua tabel lalu membuat ulang, jadi aman dipakai di tahap awal ini (database masih kosong).

Hasil yang seharusnya muncul: 15 baris migration berstatus `DONE` (3 bawaan Laravel + 12 milik FOOD LOOP, tabel `users` termasuk), lalu `AdminSeeder` dan `CategorySeeder` berstatus `DONE`.

## 7. Periksa tabel
```
php artisan migrate:status
mysql -u root food_loop_db -e "SHOW TABLES;"
```
Tabel yang harus ada: 13 tabel FOOD LOOP
`users, tenants, tenant_documents, categories, products, product_images, carts, cart_items, orders, order_items, payment_methods, payments, notifications`
ditambah tabel sistem Laravel: `sessions, password_reset_tokens, cache, cache_locks, jobs, job_batches, failed_jobs, migrations`.

Cek isi seeder:
```
mysql -u root food_loop_db -e "SELECT id,name,email,role,account_status FROM users;"
mysql -u root food_loop_db -e "SELECT id,name,slug FROM categories;"
```
Seharusnya ada 1 user dengan role `admin` (email sesuai `.env`) dan 8 kategori.
Cek password ter-hash (harus diawali `$2y$`):
```
mysql -u root food_loop_db -e "SELECT LEFT(password,4) FROM users;"
```

## Jika error
- `Access denied for user 'root'` → cek `DB_USERNAME` / `DB_PASSWORD` di `.env`, lalu `php artisan config:clear`.
- `Unknown database 'food_loop_db'` → ulangi langkah 4.
- `SQLSTATE[HY000] [2002]` → MySQL Laragon belum menyala, klik Start All.
- `ADMIN_EMAIL dan ADMIN_PASSWORD belum diisi` → lengkapi bagian ADMIN_ di `.env`, lalu `php artisan db:seed`.
Kirim teks error aslinya ke saya.
