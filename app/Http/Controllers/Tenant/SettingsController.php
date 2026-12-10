<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Admin\SettingsController as BaseSettingsController;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengaturan akun Tenant. Logika ubah profil/password sama dengan Admin. */
class SettingsController extends BaseSettingsController
{
    public function edit(Request $request): View
    {
        return view('tenant.settings', ['user' => $request->user()]);
    }
}
