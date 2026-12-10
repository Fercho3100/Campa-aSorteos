<?php

namespace App\Providers;

use App\Contracts\InvoiceOcr;
use App\Landing\TemplateRegistry;
use App\Landing\Texts;
use App\Landing\Theme;
use App\Services\Ocr\NullOcr;
use App\Services\Ocr\TesseractOcr;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TimePicker;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // Contraseñas del panel («Mi perfil»): mismo mínimo que promos:admin y la gestión de usuarios.
        Password::defaults(fn () => Password::min(10)->max(255));

        // Fechas en formato local en todo el panel (el selector nativo usa el idioma del navegador).
        DateTimePicker::configureUsing(fn (DateTimePicker $c) => $c->native(false)->displayFormat('d/m/Y H:i'));
        DatePicker::configureUsing(fn (DatePicker $c) => $c->native(false)->displayFormat('d/m/Y'));
        TimePicker::configureUsing(fn (TimePicker $c) => $c->native(false)->displayFormat('H:i'));

        // Landing: plantilla y tema de la campaña disponibles en todas sus vistas.
        View::composer(['landing.show', 'landing.result', 'landing.terms'], function ($view) {
            $campaign = $view->getData()['campaign'];
            $tpl = $view->getData()['tpl'] ?? TemplateRegistry::for($campaign);
            $view->with(['tpl' => $tpl, 'theme' => Theme::for($campaign, $tpl), 'tx' => Texts::for($campaign, marked: (bool) (View::shared('designerEmbed') ?? false))]);
        });
    }
}
