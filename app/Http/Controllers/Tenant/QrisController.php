<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Tenant\Concerns\ResolvesTenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class QrisController extends Controller
{
    use ResolvesTenant;

    public function edit(): View
    {
        return view('tenant.qris', ['qris' => $this->tenant()->paymentMethod()->first()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenant();
        $qris = $tenant->paymentMethod()->first();

        $data = $request->validate([
            'qris_image' => [$qris ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'qris_image.required' => 'Gambar QRIS wajib diunggah.',
        ]);

        $attributes = [
            'account_name' => $data['account_name'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        $oldImage = null;
        if ($request->hasFile('qris_image')) {
            $attributes['qris_image'] = $request->file('qris_image')->store('qris', 'public');
            $oldImage = $qris?->qris_image;
        }

        if ($qris) {
            $qris->update($attributes);
        } else {
            $tenant->paymentMethod()->create($attributes + ['method_type' => 'qris']);
        }

        if ($oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return back()->with('success', 'Pengaturan QRIS disimpan.');
    }
}
