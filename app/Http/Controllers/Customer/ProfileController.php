<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Admin\SettingsController as BaseSettingsController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Profil customer: ubah data diri dan password (ganti password memakai logika yang sama dengan Admin). */
class ProfileController extends BaseSettingsController
{
    public function edit(Request $request): View
    {
        return view('customer.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(\+62|62|0)8[0-9]{8,12}$/'],
        ], [
            'phone.required' => 'Nomor telepon wajib diisi agar toko dapat menghubungi Anda.',
            'phone.regex' => 'Nomor telepon tidak valid. Contoh: 081234567890.',
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Profil diperbarui.');
    }
}
