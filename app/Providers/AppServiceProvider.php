<?php

namespace App\Providers;

use App\Contracts\InvoiceOcr;
use App\Services\Ocr\NullOcr;
use App\Services\Ocr\TesseractOcr;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TimePicker;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(InvoiceOcr::class, fn () => match (config('services.ocr.driver')) {
            'tesseract' => new TesseractOcr(
                config('services.ocr.tesseract_binary'),
                config('services.ocr.tesseract_languages'),
                config('services.ocr.pdftoppm_binary'),
            ),
            default => new NullOcr,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Fechas en formato local en todo el panel (el selector nativo usa el idioma del navegador).
        DateTimePicker::configureUsing(fn (DateTimePicker $c) => $c->native(false)->displayFormat('d/m/Y H:i'));
        DatePicker::configureUsing(fn (DatePicker $c) => $c->native(false)->displayFormat('d/m/Y'));
        TimePicker::configureUsing(fn (TimePicker $c) => $c->native(false)->displayFormat('H:i'));
    }
}
