<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TenantVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', Tenant::STATUS_PENDING);

        if (! in_array($status, ['pending', 'approved', 'rejected', 'suspended', 'all'], true)) {
            $status = Tenant::STATUS_PENDING;
        }

        $tenants = Tenant::with('user')
            ->when($status !== 'all', fn ($q) => $q->where('verification_status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.tenants.index', compact('tenants', 'status'));
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load(['user', 'documents']);

        return view('admin.tenants.show', compact('tenant'));
    }

    public function approve(Tenant $tenant): RedirectResponse
    {
        // Validasi perubahan status di server: hanya yang berstatus pending
        if ($tenant->verification_status !== Tenant::STATUS_PENDING) {
            return back()->with('warning', 'Hanya pendaftaran berstatus pending yang dapat disetujui.');
        }

        DB::transaction(function () use ($tenant) {
            $tenant->update([
                'verification_status' => Tenant::STATUS_APPROVED,
                'rejection_reason' => null,
                'verified_at' => now(),
            ]);

            Notification::create([
                'user_id' => $tenant->user_id,
                'title' => 'Toko disetujui',
                'message' => 'Selamat! Toko "'.$tenant->store_name.'" sudah disetujui. Anda dapat mulai berjualan.',
                'type' => 'tenant_verification',
            ]);
        });

        return redirect()->route('admin.tenants.index')
            ->with('success', 'Toko "'.$tenant->store_name.'" berhasil disetujui.');
    }

    public function reject(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($tenant->verification_status !== Tenant::STATUS_PENDING) {
            return back()->with('warning', 'Hanya pendaftaran berstatus pending yang dapat ditolak.');
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar Tenant tahu apa yang harus diperbaiki.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($tenant, $data) {
            $tenant->update([
                'verification_status' => Tenant::STATUS_REJECTED,
                'rejection_reason' => $data['rejection_reason'],
                'verified_at' => null,
            ]);

            Notification::create([
                'user_id' => $tenant->user_id,
                'title' => 'Pendaftaran toko ditolak',
                'message' => 'Alasan: '.$data['rejection_reason'],
                'type' => 'tenant_verification',
            ]);
        });

        return redirect()->route('admin.tenants.index')
            ->with('success', 'Pendaftaran "'.$tenant->store_name.'" ditolak.');
    }
}
