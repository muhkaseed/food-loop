<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesTenant;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockController extends Controller
{
    use ResolvesTenant;

    public function index(): View
    {
        $tenant = $this->tenant();
        Product::markExpired($tenant->id);

        return view('tenant.stock', [
            'products' => $tenant->products()->with('primaryImage')->orderBy('name')->paginate(15),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->ensureOwn($product->tenant_id);

        $data = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'stock.required' => 'Jumlah stok wajib diisi.',
            'stock.integer' => 'Stok harus berupa angka bulat.',
            'stock.min' => 'Stok tidak boleh negatif.',
        ]);

        // Dikunci agar tidak bertabrakan dengan pesanan yang sedang mengurangi stok
        DB::transaction(function () use ($product, $data) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->first();
            $locked->stock = $data['stock'];
            if ($locked->stock > $locked->initial_stock) {
                $locked->initial_stock = $locked->stock;
            }
            $locked->status = $locked->resolveStatus();
            $locked->save();
        });

        return back()->with('success', 'Stok "'.$product->name.'" diperbarui.');
    }
}
