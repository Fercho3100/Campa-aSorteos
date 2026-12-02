<?php

use Illuminate\Support\Facades\Route;

// La raíz lleva al panel: sin sesión Filament muestra el login; con sesión, el escritorio de la marca.
// En un dominio propio de campaña, ServeCampaignDomain reescribe "/" a la landing antes de llegar aquí.
Route::redirect('/', '/admin')->name('home');

require __DIR__.'/campaigns.php';

// Foto de factura (disco privado) para la cola de revisión del panel.
Route::get('/admin/facturas/{invoice}/foto', App\Http\Controllers\Admin\InvoicePhotoController::class)
    ->middleware(['auth', 'signed'])
    ->name('admin.invoices.photo');

// Vista previa del juego (no crea participaciones). Solo usuarios del panel con acceso a la campaña.
Route::get('/c/{campaign}/vista-previa-juego/{outcome}', App\Http\Controllers\Admin\GamePreviewController::class)
    ->middleware('auth')
    ->name('campaign.game-preview');

// Certificados HTTPS a demanda para dominios propios (Caddy on_demand_tls "ask"):
// responde 200 solo si el dominio pertenece a una campaña. Ver CLAUDE.md › Dominio propio.
Route::get('/tls/allowed', function (Illuminate\Http\Request $request) {
    $domain = App\Support\CampaignDomains::normalize($request->query('domain'));

    return $domain && App\Models\Campaign::where('custom_domain', $domain)->exists()
        ? response('ok')
        : response('unknown', 404);
})->middleware('throttle:60,1')->name('tls.allowed');

// Vistas previas de la landing (plantillas con datos de ejemplo y campañas reales en borrador).
Route::middleware('auth')->controller(App\Http\Controllers\Admin\LandingPreviewController::class)->group(function () {
    Route::get('/plantillas/{template}/vista-previa/{screen?}', 'template')->name('landing.template-preview');
    Route::get('/c/{campaign}/vista-previa/{screen?}', 'campaign')->name('landing.campaign-preview');
});
