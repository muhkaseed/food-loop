<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StoreStatusController extends Controller
{
    public function show(Request $request): View
    {
        $tenant = $request->user()->tenant()->with('documents')->firstOrFail();

        return view('tenant.status', compact('tenant'));
    }

    /**
     * Tenant yang ditolak boleh memperbaiki data lalu mengajukan ulang (status kembali pending).
     */
    public function resubmit(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant()->firstOrFail();

        if ($tenant->verification_status !== Tenant::STATUS_REJECTED) {
            return back()->with('warning', 'Pengajuan ulang hanya untuk pendaftaran yang ditolak.');
        }

        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:1000'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'storefront_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'interior_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $newFiles = [];
        $oldFiles = [];

        try {
            DB::transaction(function () use ($request, $tenant, $data, &$newFiles, &$oldFiles) {
                $tenant->update([
                    'store_name' => $data['store_name'],
                    'description' => $data['description'] ?? null,
                    'address' => $data['address'],
                    'province' => $data['province'],
                    'city' => $data['city'],
                    'district' => $data['district'],
                    'verification_status' => Tenant::STATUS_PENDING,
                    'rejection_reason' => null,
                ]);

                foreach (['storefront' => 'storefront_photo', 'interior' => 'interior_photo'] as $type => $field) {
                    if (! $request->hasFile($field)) {
                        continue;
                    }

                    $path = $request->file($field)->store('tenant-documents', 'public');
                    $newFiles[] = $path;

                    foreach ($tenant->documents()->where('document_type', $type)->get() as $old) {
                        $oldFiles[] = $old->file_path;
                        $old->delete();
                    }

                    $tenant->documents()->create(['document_type' => $type, 'file_path' => $path]);
                }
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($newFiles);
            throw $e;
        }

        Storage::disk('public')->delete($oldFiles);

        return redirect()->route('tenant.status')
            ->with('success', 'Data toko diperbarui dan diajukan ulang. Admin akan memeriksanya kembali.');
    }
}
