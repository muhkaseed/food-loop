<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Monitoring pesanan (hanya melihat). Status diproses oleh Tenant. */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        if (! in_array($status, ['all', 'pending', 'confirmed', 'preparing', 'ready_for_pickup', 'completed', 'cancelled', 'expired'], true)) {
            $status = 'all';
        }
        $paymentStatus = $request->query('payment', 'all');
        if (! in_array($paymentStatus, ['all', 'unpaid', 'waiting_verification', 'paid', 'rejected', 'refunded'], true)) {
            $paymentStatus = 'all';
        }
        $q = trim((string) $request->query('q', ''));

        $orders = Order::with(['user', 'tenant', 'payment'])
            ->when($status !== 'all', fn ($query) => $query->where('order_status', $status))
            ->when($paymentStatus !== 'all', fn ($query) => $query->whereHas('payment', fn ($p) => $p->where('payment_status', $paymentStatus)))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('order_code', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('tenant', fn ($t) => $t->where('store_name', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'status', 'paymentStatus', 'q'));
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'tenant', 'items', 'payment.paymentMethod', 'payment.verifier']);

        return view('admin.orders.show', compact('order'));
    }
}
