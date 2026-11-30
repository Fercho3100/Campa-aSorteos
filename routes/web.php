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
