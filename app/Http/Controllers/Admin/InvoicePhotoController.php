<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sirve la foto de una factura desde el disco privado.
 *
 * Tres barreras: URL firmada y temporal (no se puede adivinar ni reusar para otra
 * factura), sesión iniciada y policy (el usuario debe tener acceso a la marca).
 */
class InvoicePhotoController extends Controller
{
    public function __invoke(Invoice $invoice): StreamedResponse
    {
        Gate::authorize('view', $invoice);

        abort_unless(Storage::disk('local')->exists($invoice->photo_path), 404);

        return Storage::disk('local')->response($invoice->photo_path, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** URL firmada válida por 30 minutos. */
    public static function url(Invoice $invoice): string
    {
        return URL::temporarySignedRoute('admin.invoices.photo', now()->addMinutes(30), $invoice);
    }
}
