<?php

namespace App\Actions\Invoices;

use App\Contracts\InvoiceOcr;
use App\Enums\OcrSuggestion;
use App\Exceptions\OcrUnsupportedFile;
use App\Models\Invoice;
use App\Support\InvoiceTextParser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Lee la foto de la factura (OCR) y arma una SUGERENCIA para quien revisa.
 *
 * Nunca aprueba ni rechaza: no cambia el estado de la factura, la participación ni el
 * premio. La decisión sigue siendo humana (ReviewInvoice).
 */
class AnalyzeInvoice
{
    public function __construct(private readonly InvoiceOcr $ocr) {}

    public function handle(Invoice $invoice): Invoice
    {
        if (! $this->ocr->enabled()) {
            return $invoice;
        }

        try {
            $text = $this->ocr->read(Storage::disk('local')->path($invoice->photo_path));
        } catch (OcrUnsupportedFile $e) {
            return $this->store($invoice, 'unsupported', null, ['error' => $e->getMessage()], null);
        } catch (Throwable $e) {
            report($e);

            return $this->store($invoice, 'failed', null, ['error' => Str::limit($e->getMessage(), 250)], null);
        }

        $read = InvoiceTextParser::parse($text);

        if (mb_strlen(trim($text)) < 20) {
            return $this->store($invoice, 'done', OcrSuggestion::Unreadable, ['read' => $read, 'checks' => []], $text);
        }

        $checks = $this->checks($invoice, $read, $text);
        $suggestion = ($checks['number']['status'] === 'pass' && ! collect($checks)->contains('status', 'fail'))
            ? OcrSuggestion::Approve
            : OcrSuggestion::Review;

        return $this->store($invoice, 'done', $suggestion, ['read' => $read, 'checks' => $checks], $text);
    }

    /** @return array<string, array{label:string, status:'pass'|'fail'|'unknown', detail:string}> */
    private function checks(Invoice $invoice, array $read, string $text): array
    {
        $campaign = $invoice->campaign;
        $rules = $campaign->invoice_rules ?? [];

        // Número: el declarado aparece en la foto (o dentro de la clave de 50 dígitos).
        $declared = $invoice->invoice_number;
        $numberOk = collect($read['numbers'])->contains(fn ($n) => $n === $declared || (strlen($declared) >= 6 && str_contains($n, $declared)));
        $checks['number'] = [
            'label' => 'Número de factura',
            'status' => $numberOk ? 'pass' : 'fail',
            'detail' => $numberOk ? "Se lee {$declared} en la foto." : "No se encontró {$declared} en la foto.",
        ];

        // Monto: contra el mínimo de la campaña y contra lo declarado.
        $total = $read['total'];
        if ($total === null) {
            $checks['amount'] = ['label' => 'Monto', 'status' => 'unknown', 'detail' => 'No se pudo leer el total.'];
        } else {
            $problems = [];
            if (! empty($rules['min_amount']) && $total < (float) $rules['min_amount']) {
                $problems[] = 'el total leído ('.self::money($total).') es menor que el mínimo ('.self::money((float) $rules['min_amount']).')';
            }
            if ($invoice->amount !== null && abs($total - (float) $invoice->amount) > max(1, (float) $invoice->amount * 0.01)) {
                $problems[] = 'no coincide con el monto declarado ('.self::money((float) $invoice->amount).')';
            }
            $checks['amount'] = [
                'label' => 'Monto',
                'status' => $problems ? 'fail' : 'pass',
                'detail' => $problems ? 'Se lee '.self::money($total).': '.implode('; ', $problems).'.' : 'Se lee '.self::money($total).'.',
            ];
        }

        // Fecha: dentro del rango de compras permitido (o de la campaña) y no posterior al envío.
        if ($read['date'] === null) {
            $checks['date'] = ['label' => 'Fecha de compra', 'status' => 'unknown', 'detail' => 'No se pudo leer la fecha.'];
        } else {
            // Se comparan fechas calendario (Y-m-d), en el día local de la campaña: comparar
            // instantes mezclaba UTC con la hora de Costa Rica y fallaba el mismo día de inicio.
            $tz = $campaign->timezone;
            $date = $read['date'];
            $from = ! empty($rules['purchase_from']) ? CarbonImmutable::parse($rules['purchase_from'])->toDateString() : $campaign->starts_at->timezone($tz)->toDateString();
            $to = ! empty($rules['purchase_to']) ? CarbonImmutable::parse($rules['purchase_to'])->toDateString() : $invoice->created_at->timezone($tz)->toDateString();
            $ok = $date >= $from && $date <= $to;
            $fmt = fn (string $d) => CarbonImmutable::parse($d)->format('d/m/Y');
            $checks['date'] = [
                'label' => 'Fecha de compra',
                'status' => $ok ? 'pass' : 'fail',
                'detail' => 'Se lee '.$fmt($date).($ok ? '.' : ', fuera del rango '.$fmt($from).' – '.$fmt($to).'.'),
            ];
        }

        // Comercio: solo si la campaña limita comercios.
        if (! empty($rules['allowed_stores'])) {
            $haystack = Str::lower(Str::ascii($text));
            $match = collect($rules['allowed_stores'])->first(fn ($s) => str_contains($haystack, Str::lower(Str::ascii($s))));
            $checks['store'] = [
                'label' => 'Comercio',
                'status' => $match ? 'pass' : 'fail',
                'detail' => $match ? "Se lee «{$match}»." : 'No aparece ninguno de los comercios permitidos.',
            ];
        }

        return $checks;
    }

    private static function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }

    private function store(Invoice $invoice, string $status, ?OcrSuggestion $suggestion, array $data, ?string $text): Invoice
    {
        // Solo columnas de OCR: no toca estado, revisión ni datos declarados.
        $invoice->forceFill([
            'ocr_status' => $status,
            'ocr_suggestion' => $suggestion,
            'ocr_data' => $data,
            'ocr_text' => $text !== null ? Str::limit($text, 20000, '') : null,
            'ocr_analyzed_at' => now(),
        ])->saveQuietly();

        return $invoice;
    }
}
