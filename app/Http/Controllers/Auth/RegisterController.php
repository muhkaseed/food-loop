<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showCustomerForm(): View
    {
        return view('auth.register-customer');
    }

    public function registerCustomer(Request $request): RedirectResponse
    {
        $data = $request->validate($this->accountRules(), $this->messages());

        // Role SELALU ditentukan server, tidak pernah dari input browser
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => User::ROLE_CUSTOMER,
            'account_status' => User::STATUS_ACTIVE,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        app(CartService::class)->mergeSessionInto($user);

        return redirect()->route('customer.dashboard')
            ->with('success', 'Akun berhasil dibuat. Selamat datang di FOOD LOOP!');
    }

    public function showTenantForm(): View
    {
        return view('auth.register-tenant');
    }

    public function registerTenant(Request $request): RedirectResponse
    {
        $data = $request->validate(array_merge($this->accountRules(), [
            'store_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:1000'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'storefront_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'interior_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]), $this->messages());

        $storedFiles = [];

        try {
            $user = DB::transaction(function () use ($request, $data, &$storedFiles) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'password' => $data['password'],
                    'role' => User::ROLE_TENANT,
                    'account_status' => User::STATUS_ACTIVE,
                ]);

                $tenant = Tenant::create([
                    'user_id' => $user->id,
                    'store_name' => $data['store_name'],
                    'slug' => $this->uniqueSlug($data['store_name']),
                    'description' => $data['description'] ?? null,
                    'address' => $data['address'],
                    'province' => $data['province'],
                    'city' => $data['city'],
                    'district' => $data['district'],
                    'verification_status' => Tenant::STATUS_PENDING, // selalu pending
                ]);

                foreach (['storefront' => 'storefront_photo', 'interior' => 'interior_photo'] as $type => $field) {
                    $path = $request->file($field)->store('tenant-documents', 'public');
                    $storedFiles[] = $path;
                    $tenant->documents()->create(['document_type' => $type, 'file_path' => $path]);
                }

                return $user;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedFiles); // bersihkan file jika gagal
            throw $e;
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('tenant.status')
            ->with('success', 'Pendaftaran terkirim. Admin akan memeriksa data dan foto toko Anda.');
    }

    private function accountRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'regex:/^(\+62|62|0)8[0-9]{8,12}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    private function messages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon tidak valid. Contoh: 081234567890.',
        ];
    }

    private function uniqueSlug(string $name): string
    {
        do {
            $slug = Str::slug($name).'-'.Str::lower(Str::random(5));
        } while (Tenant::where('slug', $slug)->exists());

        return $slug;
    }
}
