<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        Order::expireDue();

        $user = $request->user();

        return view('customer.dashboard', [
            'activeOrders' => $user->orders()->with(['tenant', 'payment'])
                ->whereNotIn('order_status', Order::FINAL_STATUSES)->latest()->take(5)->get(),
            'orderCount' => $user->orders()->count(),
            'completedCount' => $user->orders()->where('order_status', Order::STATUS_COMPLETED)->count(),
        ]);
    }
}
