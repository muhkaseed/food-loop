<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Jelajahi produk, detail produk, dan detail toko (bisa dibuka tanpa login). */
class CatalogController extends Controller
{
    public const SORTS = [
        'terbaru' => 'Terbaru',
        'diskon' => 'Diskon terbesar',
        'termurah' => 'Harga terendah',
        'termahal' => 'Harga tertinggi',
        'segera' => 'Batas ambil terdekat',
    ];

    public function index(Request $request): View
    {
        Product::markExpired();

        $q = trim((string) $request->query('q', ''));
        $categorySlug = (string) $request->query('category', '');
        $min = $this->price($request->query('min_price'));
        $max = $this->price($request->query('max_price'));
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'terbaru';

        $category = $categorySlug !== '' ? Category::where('slug', $categorySlug)->first() : null;

        $products = Product::purchasable()
            ->with(['tenant', 'primaryImage', 'category'])
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%'))
            ->when($category, fn ($query) => $query->where('category_id', $category->id))
            ->when($min !== null, fn ($query) => $query->where('discount_price', '>=', $min))
            ->when($max !== null, fn ($query) => $query->where('discount_price', '<=', $max))
            ->when($sort === 'terbaru', fn ($query) => $query->orderByDesc('created_at'))
            ->when($sort === 'diskon', fn ($query) => $query->orderByRaw('(original_price - discount_price) / original_price DESC'))
            ->when($sort === 'termurah', fn ($query) => $query->orderBy('discount_price'))
            ->when($sort === 'termahal', fn ($query) => $query->orderByDesc('discount_price'))
            ->when($sort === 'segera', fn ($query) => $query->orderBy('pickup_end'))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('customer.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'q' => $q,
            'category' => $category,
            'min' => $min,
            'max' => $max,
            'sort' => $sort,
            'sorts' => self::SORTS,
        ]);
    }

    public function show(string $slug): View
    {
        $product = Product::with(['tenant', 'category', 'images'])->where('slug', $slug)->firstOrFail();

        // Produk nonaktif atau milik toko yang belum/tidak disetujui tidak boleh terlihat
        abort_if($product->status === Product::STATUS_INACTIVE || ! $product->tenant->isApproved(), 404);

        $product->refresh()->load(['tenant', 'category', 'images']);
        if ($product->status === Product::STATUS_ACTIVE && $product->isPastDue()) {
            $product->update(['status' => Product::STATUS_EXPIRED]);
        }

        $inCart = 0;
        $user = auth()->user();
        if (! $user || $user->isCustomer()) {
            $inCart = app(CartService::class)->quantityOf($product->id);
        }

        return view('customer.products.show', [
            'product' => $product,
            'purchasable' => $product->isPurchasable(),
            'inCart' => $inCart,
            'canShop' => ! $user || $user->isCustomer(),
            'related' => Product::purchasable()->with(['tenant', 'primaryImage'])
                ->where('tenant_id', $product->tenant_id)->where('id', '!=', $product->id)->take(4)->get(),
        ]);
    }

    public function store(string $slug, Request $request): View
    {
        $tenant = Tenant::with('documents')->where('slug', $slug)
            ->where('verification_status', Tenant::STATUS_APPROVED)->firstOrFail();

        Product::markExpired($tenant->id);

        return view('customer.stores.show', [
            'tenant' => $tenant,
            'products' => Product::purchasable()->with(['tenant', 'primaryImage'])
                ->where('tenant_id', $tenant->id)->latest()->paginate(12),
        ]);
    }

    private function price(mixed $value): ?float
    {
        return is_numeric($value) && $value >= 0 ? (float) $value : null;
    }
}
