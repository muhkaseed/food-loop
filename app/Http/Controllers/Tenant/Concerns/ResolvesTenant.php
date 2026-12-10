<?php

namespace App\Http\Controllers\Tenant\Concerns;

use App\Models\Tenant;

trait ResolvesTenant
{
    /** Toko milik tenant yang sedang login. */
    protected function tenant(): Tenant
    {
        return auth()->user()->tenant;
    }

    /**
     * Proteksi data antar-tenant: data milik toko lain dijawab 404
     * (bukan 403) supaya keberadaannya tidak bocor.
     */
    protected function ensureOwn(int $tenantId): void
    {
        abort_unless($tenantId === $this->tenant()->id, 404);
    }
}
