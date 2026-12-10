<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesTenant;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesTenant;

    public function __invoke(): View
    {
        $tenant = $this->tenant();

        Order::expireDue($tenant->id);
        Product::markExpired($tenant->id);

        $paidPayments = Payment::where('payment_status', Payment::STATUS_PAID)
            ->whereHas('order', fn ($o) => $o->where('tenant_id', $tenant->id));

        return view('tenant.dashboard', [
            'tenant' => $tenant,
            'hasQris' => $tenant->paymentMethod()->where('is_active', true)->exists(),
            'activeProducts' => $tenant->products()->where('status', Product::STATUS_ACTIVE)->count(),
            'totalStock' => (int) $tenant->products()->where('status', Product::STATUS_ACTIVE)->sum('stock'),
            'newOrders' => $tenant->orders()->where('order_status', Order::STATUS_PENDING)->count(),
            'waitingPayments' => Payment::where('payment_status', Payment::STATUS_WAITING)
                ->whereHas('order', fn ($o) => $o->where('tenant_id', $tenant->id)->whereNotIn('order_status', Order::FINAL_STATUSES))
                ->count(),
            'revenue' => (clone $paidPayments)->sum('amount'),
            'latestOrders' => $tenant->orders()->with(['user', 'payment'])->latest()->take(5)->get(),
        ]);
    }
}
