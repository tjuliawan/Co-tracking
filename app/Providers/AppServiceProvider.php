<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Saat dijalankan via tunnel (Cloudflare Quick Tunnel / ngrok / dsb.),
        // request datang ke PHP server lokal dengan header `Host: localhost:8000`
        // — bukan host publik tunnel. Akibatnya `route()`/`url()`/form action
        // akan ter-generate sebagai `https://localhost:8000/...` dan tidak
        // bisa diakses dari luar.
        //
        // Solusi: kalau APP_URL eksplisit di-set ke URL publik (https://, dan
        // bukan localhost), paksa root URL & scheme generator pakai itu.
        // Kalau APP_URL kosong / localhost, biarkan Laravel pakai request host
        // (mode dev biasa).
        $appUrl = (string) config('app.url');
        $useForcedUrl = $appUrl !== ''
            && str_starts_with($appUrl, 'https://')
            && ! str_contains($appUrl, 'localhost')
            && ! str_contains($appUrl, '127.0.0.1');

        if ($useForcedUrl) {
            URL::forceRootUrl($appUrl);
            URL::forceScheme('https');

            // Paginator default memakai request()->url() (Host header) —
            // tetap menghasilkan localhost saat di balik tunnel. Override
            // path resolver supaya pagination link ikut APP_URL.
            Paginator::currentPathResolver(function () use ($appUrl) {
                $path = trim(request()->path(), '/');
                return rtrim($appUrl, '/') . ($path === '' ? '' : '/' . $path);
            });
        }
    }
}
