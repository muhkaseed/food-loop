<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        Product::markExpired();

        return view('home', [
            'categories' => Category::orderBy('name')->get(),
            // Produk diskon pilihan: diskon terbesar yang masih bisa dibeli
            'featured' => Product::purchasable()
                ->with(['tenant', 'primaryImage'])
                ->orderByRaw('(original_price - discount_price) / original_price DESC')
                ->orderByDesc('id')
                ->take(8)->get(),
            'stores' => Tenant::where('verification_status', Tenant::STATUS_APPROVED)
                ->withCount(['products as available_count' => fn ($q) => $q->purchasable()])
                ->whereHas('products', fn ($q) => $q->purchasable())
                ->orderByDesc('available_count')
                ->take(6)->get(),
        ]);
    }
}
