<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesTenant;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    use ResolvesTenant;

    public function index(Request $request): View
    {
        $tenant = $this->tenant();
        Order::expireDue($tenant->id);

        $status = $request->query('status', 'active');
        $allowed = ['active', 'all', 'pending', 'confirmed', 'preparing', 'ready_for_pickup', 'completed', 'cancelled', 'expired'];
        if (! in_array($status, $allowed, true)) {
            $status = 'active';
        }
        $q = trim((string) $request->query('q', ''));

        $orders = $tenant->orders()->with(['user', 'payment'])
            ->when($status === 'active', fn ($query) => $query->whereNotIn('order_status', Order::FINAL_STATUSES))
            ->when(! in_array($status, ['active', 'all'], true), fn ($query) => $query->where('order_status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('order_code', 'like', "%{$q}%")
                    ->orWhere('pickup_code', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tenant.orders.index', compact('orders', 'status', 'q'));
    }

    public function show(Order $order): View
    {
        $this->ensureOwn($order->tenant_id);
        Order::expireDue($order->tenant_id);

        $order->refresh()->load(['user', 'items', 'payment.paymentMethod', 'payment.verifier']);

        return view('tenant.orders.show', compact('order'));
    }

    /** Mengubah status pesanan dengan aturan alur yang ketat. */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwn($order->tenant_id);

        $new = $request->validate([
            'status' => ['required', 'in:confirmed,preparing,ready_for_pickup,completed,cancelled'],
        ])['status'];

        $order->load('payment');

        if ($order->isFinal()) {
            return back()->with('warning', 'Pesanan ini sudah berstatus akhir dan tidak dapat diubah lagi.');
        }

        $paymentStatus = $order->payment?->payment_status;

        if ($new === Order::STATUS_CANCELLED) {
            if ($paymentStatus === Payment::STATUS_PAID) {
                return back()->with('warning', 'Pesanan yang sudah dibayar tidak dapat dibatalkan dari sini. Selesaikan pesanan atau hubungi Admin.');
            }
            if ($order->releaseStock(Order::STATUS_CANCELLED)) {
                Notification::notify($order->user_id, 'Pesanan dibatalkan',
                    'Pesanan '.$order->order_code.' dibatalkan oleh toko '.$order->tenant->store_name.'.', 'order');
            }

            return back()->with('success', 'Pesanan dibatalkan dan stok dikembalikan.');
        }

        if (! in_array($new, Order::NEXT_STATUS[$order->order_status] ?? [], true)) {
            return back()->with('warning', 'Perubahan status tidak valid dari "'.$order->order_status.'" ke "'.$new.'".');
        }

        if ($new === Order::STATUS_CONFIRMED && $order->payment_method === Order::METHOD_QRIS && $paymentStatus !== Payment::STATUS_PAID) {
            return back()->with('warning', 'Pembayaran QRIS harus diverifikasi (lunas) sebelum pesanan dikonfirmasi.');
        }
        if ($new === Order::STATUS_COMPLETED && $paymentStatus !== Payment::STATUS_PAID) {
            return back()->with('warning', 'Pesanan hanya bisa diselesaikan setelah pembayaran lunas.');
        }

        $order->update(['order_status' => $new]);

        $messages = [
            'confirmed' => ['Pesanan dikonfirmasi', 'Pesanan %s dikonfirmasi oleh toko.'],
            'preparing' => ['Pesanan sedang disiapkan', 'Pesanan %s sedang disiapkan.'],
            'ready_for_pickup' => ['Pesanan siap diambil', 'Pesanan %s siap diambil. Tunjukkan kode pengambilan %s di toko.'],
            'completed' => ['Pesanan selesai', 'Pesanan %s telah selesai. Terima kasih sudah menyelamatkan makanan!'],
        ];
        [$title, $template] = $messages[$new];
        Notification::notify($order->user_id, $title, sprintf($template, $order->order_code, $order->pickup_code), 'order');

        return back()->with('success', 'Status pesanan diperbarui.');
    }
}
