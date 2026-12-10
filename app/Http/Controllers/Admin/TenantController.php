<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Data Tenant: daftar semua toko + tangguhkan / aktifkan kembali.
 * (Persetujuan pendaftaran ada di TenantVerificationController.)
 */
class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        if (! in_array($status, ['all', 'pending', 'approved', 'rejected', 'suspended'], true)) {
            $status = 'all';
        }
        $q = trim((string) $request->query('q', ''));

        $tenants = Tenant::with('user')
            ->withCount(['products', 'orders'])
            ->when($status !== 'all', fn ($query) => $query->where('verification_status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('store_name', 'like', "%{$q}%")
                        ->orWhere('city', 'like', "%{$q}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.tenants.all', compact('tenants', 'status', 'q'));
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        if ($tenant->verification_status !== Tenant::STATUS_APPROVED) {
            return back()->with('warning', 'Hanya toko yang berstatus disetujui yang dapat ditangguhkan.');
        }

        $tenant->update(['verification_status' => Tenant::STATUS_SUSPENDED]);

        Notification::create([
            'user_id' => $tenant->user_id,
            'title' => 'Toko ditangguhkan',
            'message' => 'Toko "'.$tenant->store_name.'" ditangguhkan oleh Admin. Silakan hubungi Admin untuk informasi lebih lanjut.',
            'type' => 'tenant_status',
        ]);

        return back()->with('success', 'Toko "'.$tenant->store_name.'" ditangguhkan.');
    }

    public function reactivate(Tenant $tenant): RedirectResponse
    {
        if ($tenant->verification_status !== Tenant::STATUS_SUSPENDED) {
            return back()->with('warning', 'Hanya toko yang berstatus ditangguhkan yang dapat diaktifkan kembali.');
        }

        $tenant->update(['verification_status' => Tenant::STATUS_APPROVED]);

        Notification::create([
            'user_id' => $tenant->user_id,
            'title' => 'Toko diaktifkan kembali',
            'message' => 'Toko "'.$tenant->store_name.'" sudah aktif kembali dan dapat berjualan.',
            'type' => 'tenant_status',
        ]);

        return back()->with('success', 'Toko "'.$tenant->store_name.'" diaktifkan kembali.');
    }
}
