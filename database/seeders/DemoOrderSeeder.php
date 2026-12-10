<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * KHUSUS UJI COBA (opsional). Membuat 3 pesanan contoh agar halaman pesanan dan
 * verifikasi pembayaran Tenant bisa dicoba sebelum fitur checkout Customer selesai.
 *
 * Jalankan manual:  php artisan db:seed --class=DemoOrderSeeder
 * Hanya berjalan di APP_ENV=local. Tidak dipanggil oleh DatabaseSeeder.
 */
class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('Seeder demo hanya boleh dijalankan di APP_ENV=local.');

            return;
        }

        $tenant = Tenant::where('verification_status', Tenant::STATUS_APPROVED)->first();
        if (! $tenant) {
            $this->command?->error('Belum ada tenant yang disetujui. Setujui satu tenant lewat akun Admin dulu.');

            return;
        }

        if (Order::where('tenant_id', $tenant->id)->where('notes', 'Data demo')->exists()) {
            $this->command?->warn('Pesanan demo untuk toko "'.$tenant->store_name.'" sudah ada. Tidak ada yang ditambahkan.');

            return;
        }

        $password = null;
        $customer = User::where('email', 'customer.demo@foodloop.test')->first();
        if (! $customer) {
            $password = Str::password(12, symbols: false);
            $customer = User::create([
                'name' => 'Customer Demo',
                'email' => 'customer.demo@foodloop.test',
                'phone' => '081234500000',
                'password' => $password,
                'role' => User::ROLE_CUSTOMER,
                'account_status' => User::STATUS_ACTIVE,
            ]);
        }

        $product = Product::firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'demo-roti-sisa-'.$tenant->id],
            [
                'category_id' => Category::query()->value('id'),
                'name' => 'Roti Sisa (Demo)',
                'description' => 'Produk contoh untuk uji coba.',
                'original_price' => 20000,
                'discount_price' => 10000,
                'stock' => 20,
                'initial_stock' => 20,
                'pickup_start' => now()->subHour(),
                'pickup_end' => now()->addHours(8),
                'status' => Product::STATUS_ACTIVE,
            ]
        );

        $proof = 'payment-proofs/demo-bukti-'.$tenant->id.'.png';
        Storage::disk('local')->put($proof, $this->proofImage());

        $this->makeOrder($tenant, $customer, $product, 2, Order::METHOD_CASH, Payment::STATUS_UNPAID, null);
        $this->makeOrder($tenant, $customer, $product, 1, Order::METHOD_QRIS, Payment::STATUS_WAITING, $proof);
        $this->makeOrder($tenant, $customer, $product, 3, Order::METHOD_QRIS, Payment::STATUS_UNPAID, null);

        $this->command?->info('3 pesanan demo dibuat untuk toko "'.$tenant->store_name.'".');
        if ($password) {
            $this->command?->info('Akun customer demo: customer.demo@foodloop.test | password: '.$password);
        }
    }

    private function makeOrder(Tenant $tenant, User $customer, Product $product, int $qty, string $method, string $paymentStatus, ?string $proof): void
    {
        $total = $product->discount_price * $qty;

        $order = Order::create([
            'order_code' => 'FL-DEMO-'.strtoupper(Str::random(6)),
            'user_id' => $customer->id,
            'tenant_id' => $tenant->id,
            'subtotal' => $total,
            'total_amount' => $total,
            'payment_method' => $method,
            'order_status' => Order::STATUS_PENDING,
            'pickup_code' => strtoupper(Str::random(6)),
            'pickup_date' => now()->addHours(2),
            'notes' => 'Data demo',
            'expires_at' => now()->addHours(3),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $qty,
            'original_price' => $product->original_price,
            'discount_price' => $product->discount_price,
            'subtotal' => $total,
        ]);

        $product->decrement('stock', $qty);

        Payment::create([
            'order_id' => $order->id,
            'payment_method_id' => $method === Order::METHOD_QRIS ? $tenant->paymentMethod()->value('id') : null,
            'amount' => $total,
            'proof_image' => $proof,
            'payment_status' => $paymentStatus,
        ]);
    }

    /** Gambar PNG sederhana sebagai contoh bukti pembayaran. */
    private function proofImage(): string
    {
        $img = imagecreatetruecolor(360, 240);
        imagefill($img, 0, 0, imagecolorallocate($img, 238, 245, 238));
        imagefilledrectangle($img, 0, 0, 360, 48, imagecolorallocate($img, 23, 77, 53));
        imagestring($img, 5, 16, 16, 'BUKTI PEMBAYARAN (DEMO)', imagecolorallocate($img, 163, 214, 92));
        imagestring($img, 4, 16, 90, 'Contoh gambar untuk uji coba', imagecolorallocate($img, 20, 35, 27));
        imagestring($img, 4, 16, 120, 'Status: Berhasil', imagecolorallocate($img, 20, 35, 27));

        ob_start();
        imagepng($img);

        return ob_get_clean();
    }
}
