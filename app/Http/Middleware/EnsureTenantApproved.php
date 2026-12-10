<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya tenant yang sudah disetujui Admin yang boleh mengakses fitur berjualan.
 * Status dibaca langsung dari database pada setiap request (bukan dari session).
 */
class EnsureTenantApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->user()?->tenant()->first();

        if (! $tenant || ! $tenant->isApproved()) {
            return redirect()->route('tenant.status')
                ->with('warning', 'Toko Anda belum disetujui Admin, jadi belum bisa mengakses fitur berjualan.');
        }

        return $next($request);
    }
}
