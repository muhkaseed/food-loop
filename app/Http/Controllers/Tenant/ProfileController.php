<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesTenant;
use App\Models\TenantDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Profil toko + dokumen (foto) toko. */
class ProfileController extends Controller
{
    use ResolvesTenant;

    private const MAX_OTHER_DOCS = 5;

    public function edit(): View
    {
        return view('tenant.profile', ['tenant' => $this->tenant()->load('documents')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:1000'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
        ]);

        $this->tenant()->update($data);

        return back()->with('success', 'Profil toko diperbarui.');
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'document_type' => ['required', 'in:storefront,interior,other'],
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $tenant = $this->tenant();

        if ($data['document_type'] === 'other' && $tenant->documents()->where('document_type', 'other')->count() >= self::MAX_OTHER_DOCS) {
            return back()->withErrors(['file' => 'Maksimal '.self::MAX_OTHER_DOCS.' foto tambahan.']);
        }

        $path = $request->file('file')->store('tenant-documents', 'public');

        // Foto depan & dalam hanya satu: unggahan baru menggantikan yang lama
        $old = [];
        if ($data['document_type'] !== 'other') {
            foreach ($tenant->documents()->where('document_type', $data['document_type'])->get() as $doc) {
                $old[] = $doc->file_path;
                $doc->delete();
            }
        }

        $tenant->documents()->create(['document_type' => $data['document_type'], 'file_path' => $path]);
        Storage::disk('public')->delete($old);

        return back()->with('success', 'Foto toko berhasil diunggah.');
    }

    public function destroyDocument(TenantDocument $document): RedirectResponse
    {
        $this->ensureOwn($document->tenant_id);

        if ($document->document_type !== 'other') {
            return back()->with('warning', 'Foto depan dan dalam toko tidak bisa dihapus, hanya diganti.');
        }

        Storage::disk('public')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Foto dihapus.');
    }
}
