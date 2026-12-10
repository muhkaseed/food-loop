<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Monitoring produk (hanya melihat). Produk dikelola oleh Tenant. */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        if (! in_array($status, ['all', 'active', 'sold_out', 'expired', 'inactive'], true)) {
            $status = 'all';
        }
        $categoryId = $request->integer('category') ?: null;
        $q = trim((string) $request->query('q', ''));

        $products = Product::with(['tenant', 'category', 'primaryImage'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhereHas('tenant', fn ($t) => $t->where('store_name', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'status' => $status,
            'categoryId' => $categoryId,
            'q' => $q,
        ]);
    }
}
