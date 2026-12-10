<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesTenant;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ResolvesTenant;

    private const MAX_IMAGES = 5;

    public function index(Request $request): View
    {
        $tenant = $this->tenant();
        Product::markExpired($tenant->id);

        $status = $request->query('status', 'all');
        if (! in_array($status, ['all', 'active', 'sold_out', 'expired', 'inactive'], true)) {
            $status = 'all';
        }
        $q = trim((string) $request->query('q', ''));

        $products = $tenant->products()->with(['category', 'primaryImage'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tenant.products.index', compact('products', 'status', 'q'));
    }

    public function create(): View
    {
        return view('tenant.products.create', [
            'product' => null,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules($request, true), $this->messages());
        $tenant = $this->tenant();
        $stored = [];

        try {
            DB::transaction(function () use ($request, $data, $tenant, &$stored) {
                $product = $tenant->products()->create([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'slug' => $this->uniqueSlug($data['name']),
                    'description' => $data['description'] ?? null,
                    'original_price' => $data['original_price'],
                    'discount_price' => $data['discount_price'],
                    'stock' => $data['stock'],
                    'initial_stock' => $data['stock'],
                    'production_date' => $data['production_date'] ?? null,
                    'expiry_date' => $data['expiry_date'] ?? null,
                    'pickup_start' => $data['pickup_start'],
                    'pickup_end' => $data['pickup_end'],
                    'storage_instruction' => $data['storage_instruction'] ?? null,
                    'allergen_information' => $data['allergen_information'] ?? null,
                    'status' => Product::STATUS_ACTIVE,
                ]);

                foreach ($request->file('images') as $i => $file) {
                    $path = $file->store('product-images', 'public');
                    $stored[] = $path;
                    $product->images()->create(['image_path' => $path, 'is_primary' => $i === 0]);
                }

                $product->update(['status' => $product->resolveStatus($request->boolean('is_listed', true))]);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($stored);
            throw $e;
        }

        return redirect()->route('tenant.products.index')->with('success', 'Produk "'.$data['name'].'" ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $this->ensureOwn($product->tenant_id);

        return view('tenant.products.edit', [
            'product' => $product->load('images'),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->ensureOwn($product->tenant_id);

        $data = $request->validate($this->rules($request, false), $this->messages());

        $deleteIds = collect($request->input('delete_images', []))->map(fn ($v) => (int) $v)->all();
        $existing = $product->images()->get();
        $toDelete = $existing->whereIn('id', $deleteIds);
        $newFiles = $request->file('images', []);
        $remaining = $existing->count() - $toDelete->count() + count($newFiles);

        if ($remaining < 1) {
            throw ValidationException::withMessages(['images' => 'Produk harus memiliki minimal 1 foto.']);
        }
        if ($remaining > self::MAX_IMAGES) {
            throw ValidationException::withMessages(['images' => 'Maksimal '.self::MAX_IMAGES.' foto per produk.']);
        }

        $stored = [];
        $removed = [];

        try {
            DB::transaction(function () use ($request, $data, $product, $toDelete, $newFiles, &$stored, &$removed) {
                $product->fill([
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                    'original_price' => $data['original_price'],
                    'discount_price' => $data['discount_price'],
                    'stock' => $data['stock'],
                    'production_date' => $data['production_date'] ?? null,
                    'expiry_date' => $data['expiry_date'] ?? null,
                    'pickup_start' => $data['pickup_start'],
                    'pickup_end' => $data['pickup_end'],
                    'storage_instruction' => $data['storage_instruction'] ?? null,
                    'allergen_information' => $data['allergen_information'] ?? null,
                ]);
                if ($product->stock > $product->initial_stock) {
                    $product->initial_stock = $product->stock;
                }
                $product->status = $product->resolveStatus($request->boolean('is_listed'));
                $product->save();

                foreach ($toDelete as $image) {
                    $removed[] = $image->image_path;
                    $image->delete();
                }
                foreach ($newFiles as $file) {
                    $path = $file->store('product-images', 'public');
                    $stored[] = $path;
                    $product->images()->create(['image_path' => $path, 'is_primary' => false]);
                }

                // Foto utama: pilihan tenant (hanya milik produk ini), atau otomatis foto pertama
                $primaryId = (int) $request->input('primary_image');
                $images = $product->images()->get();
                $primary = $images->firstWhere('id', $primaryId) ?? $images->firstWhere('is_primary', true) ?? $images->first();
                // Pakai query langsung: jika $primary sudah bernilai true di memori,
                // $primary->update() dianggap "tidak ada perubahan" dan tidak menulis ke database.
                ProductImage::where('product_id', $product->id)->update(['is_primary' => false]);
                ProductImage::whereKey($primary->id)->update(['is_primary' => true]);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($stored);
            throw $e;
        }

        Storage::disk('public')->delete($removed);

        return redirect()->route('tenant.products.index')->with('success', 'Produk diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->ensureOwn($product->tenant_id);

        // Riwayat transaksi harus tetap ada, jadi produk yang pernah dipesan tidak boleh dihapus
        if ($product->orderItems()->exists()) {
            return back()->with('warning', 'Produk ini sudah pernah dipesan sehingga tidak bisa dihapus. Nonaktifkan saja produknya.');
        }

        $paths = $product->images()->pluck('image_path')->all();
        $product->delete();
        Storage::disk('public')->delete($paths);

        return redirect()->route('tenant.products.index')->with('success', 'Produk dihapus.');
    }

    private function rules(Request $request, bool $creating): array
    {
        $listed = $request->boolean('is_listed', $creating);

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'original_price' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'discount_price' => ['required', 'numeric', 'min:1', 'lt:original_price'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'production_date' => ['nullable', 'date', 'before_or_equal:today'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:today'],
            'pickup_start' => ['required', 'date'],
            'pickup_end' => ['required', 'date', 'after:pickup_start'],
            'storage_instruction' => ['nullable', 'string', 'max:1000'],
            'allergen_information' => ['nullable', 'string', 'max:1000'],
            'is_listed' => ['nullable', 'boolean'],
            'images' => [$creating ? 'required' : 'nullable', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'delete_images' => ['nullable', 'array'],
            'primary_image' => ['nullable', 'integer'],
        ];

        if ($request->filled('production_date')) {
            $rules['expiry_date'][] = 'after_or_equal:production_date';
        }
        // Produk yang ditampilkan harus masih bisa diambil di masa depan
        if ($listed) {
            $rules['pickup_end'][] = 'after:now';
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'discount_price.lt' => 'Harga diskon harus lebih rendah dari harga normal.',
            'expiry_date.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh sebelum hari ini atau sebelum tanggal produksi.',
            'production_date.before_or_equal' => 'Tanggal produksi tidak boleh di masa depan.',
            'pickup_end.after' => 'Batas pengambilan harus setelah awal pengambilan dan masih di masa depan.',
            'images.required' => 'Unggah minimal 1 foto produk.',
            'images.max' => 'Maksimal '.self::MAX_IMAGES.' foto per produk.',
        ];
    }

    private function uniqueSlug(string $name): string
    {
        do {
            $slug = (Str::slug($name) ?: 'produk').'-'.Str::lower(Str::random(5));
        } while (Product::where('slug', $slug)->exists());

        return $slug;
    }
}
