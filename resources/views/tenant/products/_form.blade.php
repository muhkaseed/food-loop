@php
    $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '';
    $val = fn ($k, $default = null) => old($k, $default);
@endphp
<div class="row g-3">
    <div class="col-md-8">
        <label for="name" class="form-label">Nama produk</label>
        <input id="name" name="name" maxlength="150" value="{{ $val('name', $product?->name) }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="category_id" class="form-label">Kategori</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected((int) $val('category_id', $product?->category_id) === $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea id="description" name="description" rows="3" maxlength="2000" class="form-control @error('description') is-invalid @enderror">{{ $val('description', $product?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="original_price" class="form-label">Harga normal (Rp)</label>
        <input type="number" min="1" step="1" id="original_price" name="original_price" value="{{ $val('original_price', $product ? (int) $product->original_price : '') }}" class="form-control @error('original_price') is-invalid @enderror" required>
        @error('original_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="discount_price" class="form-label">Harga diskon (Rp)</label>
        <input type="number" min="1" step="1" id="discount_price" name="discount_price" value="{{ $val('discount_price', $product ? (int) $product->discount_price : '') }}" class="form-control @error('discount_price') is-invalid @enderror" required>
        @error('discount_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Harus lebih rendah dari harga normal.</div>
    </div>
    <div class="col-md-4">
        <label for="stock" class="form-label">Stok</label>
        <input type="number" min="0" step="1" id="stock" name="stock" value="{{ $val('stock', $product?->stock) }}" class="form-control @error('stock') is-invalid @enderror" required>
        @error('stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="production_date" class="form-label">Tanggal produksi <span class="text-muted fw-normal">(jika diketahui)</span></label>
        <input type="date" id="production_date" name="production_date" value="{{ $val('production_date', $d($product?->production_date)) }}" class="form-control @error('production_date') is-invalid @enderror">
        @error('production_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="expiry_date" class="form-label">Batas konsumsi / kedaluwarsa <span class="text-muted fw-normal">(jika relevan)</span></label>
        <input type="date" id="expiry_date" name="expiry_date" value="{{ $val('expiry_date', $d($product?->expiry_date)) }}" class="form-control @error('expiry_date') is-invalid @enderror">
        @error('expiry_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="pickup_start" class="form-label">Mulai pengambilan</label>
        <input type="datetime-local" id="pickup_start" name="pickup_start" value="{{ $val('pickup_start', $dt($product?->pickup_start)) }}" class="form-control @error('pickup_start') is-invalid @enderror" required>
        @error('pickup_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="pickup_end" class="form-label">Batas pengambilan</label>
        <input type="datetime-local" id="pickup_end" name="pickup_end" value="{{ $val('pickup_end', $dt($product?->pickup_end)) }}" class="form-control @error('pickup_end') is-invalid @enderror" required>
        @error('pickup_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="storage_instruction" class="form-label">Petunjuk penyimpanan</label>
        <textarea id="storage_instruction" name="storage_instruction" rows="2" maxlength="1000" class="form-control @error('storage_instruction') is-invalid @enderror">{{ $val('storage_instruction', $product?->storage_instruction) }}</textarea>
        @error('storage_instruction') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="allergen_information" class="form-label">Informasi alergen</label>
        <textarea id="allergen_information" name="allergen_information" rows="2" maxlength="1000" class="form-control @error('allergen_information') is-invalid @enderror">{{ $val('allergen_information', $product?->allergen_information) }}</textarea>
        @error('allergen_information') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="images" class="form-label">Foto produk {{ $product ? '(tambah foto baru)' : '' }}</label>
        <input type="file" id="images" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp" class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror" @required(! $product)>
        @error('images') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @error('images.*') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Maksimal 5 foto, JPG/PNG/WEBP, 2 MB per foto. {{ $product ? '' : 'Foto pertama menjadi foto utama.' }}</div>
    </div>

    @if ($product && $product->images->isNotEmpty())
        <div class="col-12">
            <div class="form-label">Foto saat ini</div>
            <div class="row g-3">
                @foreach ($product->images as $img)
                    <div class="col-6 col-md-3">
                        <img src="{{ asset('storage/'.$img->image_path) }}" class="fl-photo" alt="Foto produk">
                        <div class="form-check mt-1">
                            <input class="form-check-input" type="radio" name="primary_image" id="pi{{ $img->id }}" value="{{ $img->id }}" @checked(old('primary_image', $product->images->firstWhere('is_primary', true)?->id) == $img->id)>
                            <label class="form-check-label small" for="pi{{ $img->id }}">Foto utama</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="delete_images[]" id="di{{ $img->id }}" value="{{ $img->id }}">
                            <label class="form-check-label small text-danger" for="di{{ $img->id }}">Hapus foto</label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="col-12">
        <div class="form-check form-switch">
            <input type="hidden" name="is_listed" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="is_listed" name="is_listed" value="1" @checked(old('is_listed', $product ? $product->status !== 'inactive' : true))>
            <label class="form-check-label" for="is_listed">Tampilkan produk kepada customer</label>
        </div>
        <div class="form-text">Produk otomatis ditandai Habis saat stok 0 dan Kedaluwarsa saat lewat batas.</div>
    </div>
</div>
