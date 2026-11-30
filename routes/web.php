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
