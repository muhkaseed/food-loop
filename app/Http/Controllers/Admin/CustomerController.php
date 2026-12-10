<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        if (! in_array($status, ['all', 'active', 'suspended'], true)) {
            $status = 'all';
        }
        $q = trim((string) $request->query('q', ''));

        $customers = User::where('role', User::ROLE_CUSTOMER)
            ->withCount('orders')
            ->when($status !== 'all', fn ($query) => $query->where('account_status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'status', 'q'));
    }

    public function show(User $customer): View
    {
        $this->ensureCustomer($customer);

        $orders = $customer->orders()->with(['tenant', 'payment'])->latest()->take(10)->get();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'orderCount' => $customer->orders()->count(),
        ]);
    }

    public function suspend(User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);
        $customer->update(['account_status' => User::STATUS_SUSPENDED]);

        return back()->with('success', 'Akun '.$customer->name.' dinonaktifkan.');
    }

    public function activate(User $customer): RedirectResponse
    {
        $this->ensureCustomer($customer);
        $customer->update(['account_status' => User::STATUS_ACTIVE]);

        return back()->with('success', 'Akun '.$customer->name.' diaktifkan kembali.');
    }

    /** Halaman ini hanya untuk akun customer; admin/tenant tidak boleh diubah lewat sini. */
    private function ensureCustomer(User $user): void
    {
        abort_unless($user->isCustomer(), 404);
    }
}
