<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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
