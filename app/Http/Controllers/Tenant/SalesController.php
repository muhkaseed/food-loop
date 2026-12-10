<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesTenant;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Riwayat penjualan = pesanan yang sudah selesai. */
class SalesController extends Controller
{
    use ResolvesTenant;

    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], ['to.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.']);

        $from = Carbon::parse($request->query('from', now()->startOfMonth()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->query('to', now()->toDateString()))->endOfDay();

        $base = $this->tenant()->orders()
            ->where('order_status', Order::STATUS_COMPLETED)
            ->whereBetween('created_at', [$from, $to]);

        return view('tenant.sales', [
            'from' => $from,
            'to' => $to,
            'orders' => (clone $base)->with('user')->latest()->paginate(10)->withQueryString(),
            'orderCount' => (clone $base)->count(),
            'revenue' => (clone $base)->sum('total_amount'),
            'itemsSold' => OrderItem::whereIn('order_id', (clone $base)->select('id'))->sum('quantity'),
        ]);
    }
}
