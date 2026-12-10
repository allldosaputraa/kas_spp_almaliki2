<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private ?array $pondokAssets = null;

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Paginator::useBootstrapFive();

        View::composer('*', function ($view) {
            if ($this->pondokAssets === null) {
                $logoFile = $this->cariFileGambar([
                    'logo-pondok.png',
                    'logo-pondok.jpg',
                    'logo-pondok.jpeg',
                    'logo-pondok.webp',
                    'logo-pondok.png.jpg',
                    'logo-pondok.png.jpeg',
                ]);

                $qrisFile = $this->cariFileGambar([
                    'qris-pondok.png',
                    'qris-pondok.jpg',
                    'qris-pondok.jpeg',
                    'qris-pondok.webp',
                    'qris-pondok.png.jpg',
                    'qris-pondok.png.jpeg',
                ]);

                $this->pondokAssets = [
                    'logoUrl' => $logoFile ? asset('images/' . $logoFile) : null,
                    'qrisUrl' => $qrisFile ? asset('images/' . $qrisFile) : null,
                    'logoPdfBase64' => $logoFile ? $this->gambarKeBase64(public_path('images/' . $logoFile)) : null,
                ];
            }

            $view->with($this->pondokAssets);
        });
    }

    private function cariFileGambar(array $kandidat): ?string
    {
        foreach ($kandidat as $namaFile) {
            if (is_file(public_path('images/' . $namaFile))) {
                return $namaFile;
            }
        }

        return null;
    }

    private function gambarKeBase64(string $fullPath): ?string
    {
        $isi = @file_get_contents($fullPath);
        if ($isi === false) {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        if (function_exists('mime_content_type')) {
            $detected = @mime_content_type($fullPath);
            if (is_string($detected) && str_starts_with($detected, 'image/')) {
                $mime = $detected;
            }
        }

        return 'data:' . $mime . ';base64,' . base64_encode($isi);
    }
}