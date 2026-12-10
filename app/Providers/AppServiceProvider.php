<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pagination memakai tampilan Bootstrap 5 (sesuai desain FOOD LOOP)
        Paginator::useBootstrapFive();

        // Navbar publik: jumlah isi keranjang & notifikasi belum dibaca (hanya guest/customer)
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $shopper = ! $user || $user->isCustomer();

            $view->with([
                'navIsShopper' => $shopper,
                'navCartCount' => $shopper ? app(CartService::class)->count() : 0,
                'navUnread' => $user?->isCustomer() ? $user->notifications()->where('is_read', false)->count() : 0,
            ]);
        });
    }
}
