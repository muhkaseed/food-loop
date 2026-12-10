<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'to.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        ]);

        $from = Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->query('to', now()->toDateString()))->endOfDay();

        $inRange = fn ($q) => $q->whereBetween('created_at', [$from, $to]);

        // Jumlah pesanan per status
        $byStatus = Order::query()->tap($inRange)
            ->selectRaw('order_status, count(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        // Pendapatan = pembayaran yang sudah dikonfirmasi (paid) dari pesanan pada periode ini
        // Nama tabel disebut eksplisit (orders.created_at) karena ada join ke tabel payments
        $paidOrders = Order::query()
            ->whereBetween('orders.created_at', [$from, $to])
            ->join('payments', 'payments.order_id', '=', 'orders.id')
            ->where('payments.payment_status', 'paid');

        $revenue = (clone $paidOrders)->sum('payments.amount');

        // Pendapatan per tenant
        $revenueByTenant = (clone $paidOrders)
            ->selectRaw('orders.tenant_id, sum(payments.amount) as revenue')
            ->groupBy('orders.tenant_id')
            ->pluck('revenue', 'tenant_id');

        $tenantRows = Tenant::withCount(['orders as orders_in_range' => $inRange])
            ->get()
            ->filter(fn ($t) => $t->orders_in_range > 0)
            ->map(function ($t) use ($revenueByTenant) {
                $t->revenue = (float) ($revenueByTenant[$t->id] ?? 0);

                return $t;
            })
            ->sortByDesc('revenue')
            ->values();

        // Produk terlaris (dari pesanan yang selesai)
        $topProducts = OrderItem::query()
            ->whereHas('order', fn ($o) => $o->whereBetween('created_at', [$from, $to])->where('order_status', Order::STATUS_COMPLETED))
            ->selectRaw('product_id, product_name, sum(quantity) as qty, sum(subtotal) as total')
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        $itemsSold = OrderItem::query()
            ->whereHas('order', fn ($o) => $o->whereBetween('created_at', [$from, $to])->where('order_status', Order::STATUS_COMPLETED))
            ->sum('quantity');

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'totalOrders' => $byStatus->sum(),
            'byStatus' => $byStatus,
            'revenue' => $revenue,
            'itemsSold' => $itemsSold,
            'tenantRows' => $tenantRows,
            'topProducts' => $topProducts,
            'newTenants' => Tenant::tap($inRange)->count(),
            'newCustomers' => User::where('role', User::ROLE_CUSTOMER)->tap($inRange)->count(),
        ]);
    }
}
