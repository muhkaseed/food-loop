<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'pendingTenants' => Tenant::where('verification_status', Tenant::STATUS_PENDING)->count(),
            'approvedTenants' => Tenant::where('verification_status', Tenant::STATUS_APPROVED)->count(),
            'customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
            'activeProducts' => Product::where('status', Product::STATUS_ACTIVE)->count(),
            'ordersToday' => Order::whereDate('created_at', today())->count(),
            'latestPending' => Tenant::with('user')
                ->where('verification_status', Tenant::STATUS_PENDING)
                ->latest()->take(5)->get(),
            'latestOrders' => Order::with(['tenant', 'user', 'payment'])->latest()->take(5)->get(),
        ]);
    }
}
