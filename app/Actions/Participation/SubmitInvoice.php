<?php

namespace App\Actions\Participation;

use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use App\Enums\InvoiceStatus;
use App\Exceptions\RedemptionException;
use App\Models\Campaign;
use App\Models\Invoice;
use App\Models\Participant;
use App\Support\CustomFields;
use App\Support\RedemptionResult;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Método 2: número de factura + foto.
 *
 * Decisión de diseño: el resultado se decide AL MOMENTO (misma experiencia que
 * con códigos), pero la factura queda "pendiente de revisión". Un premio ganado
 * con factura no se puede entregar hasta que la factura se apruebe; si se rechaza,
 * App\Actions\Participation\ReviewInvoice anula la participación y devuelve el
 * premio al inventario. Así solo se revisan a mano las facturas ganadoras
 * (y las que el equipo quiera auditar), no todas.
 *
 * Antifraude básico: número de factura único por campaña + hash de la foto
 * (la misma imagen no se acepta dos veces aunque cambien el número).
 */
class SubmitInvoice
{
    public function __construct(private readonly RecordEntry $recordEntry) {}

    /** @param array{invoice_number:string, store_name?:string, purchase_date?:string, amount?:numeric} $data */
    public function handle(Campaign $campaign, Participant $participant, array $data, UploadedFile $photo, array $answers = [], ?string $ip = null): RedemptionResult
    {
        $method = ActivationMethod::Invoice;
        $number = Invoice::normalizeNumber($data['invoice_number'] ?? '');

        $answers = CustomFields::validate($campaign, 'entry', $answers);
        $this->checkRules($campaign, $data);

        $hash = hash_file('sha256', $photo->getRealPath());
        $path = null;

        try {
            if ($campaign->activation_method !== $method) {
                throw new RedemptionException(AttemptOutcome::WrongMethod);
            }
            if (! $campaign->isOpen()) {
                throw new RedemptionException(AttemptOutcome::CampaignClosed);
            }
            if ($number === '') {
                throw new RedemptionException(AttemptOutcome::InvalidCode);
            }

            // Se guarda antes de la transacción; si algo falla se borra abajo.
            $path = $photo->store("invoices/campaign-{$campaign->id}", 'local');

            $result = DB::transaction(function () use ($campaign, $participant, $data, $number, $hash, $path, $answers, $ip, $method) {
                // Participante primero (mismo orden de locks que RedeemCode; evita deadlocks).
                Participant::query()->whereKey($participant->id)->lockForUpdate()->first();

                // Chequeo rápido, SIN FOR UPDATE: la garantía real son los índices únicos de número y de
                // photo_hash (ver el catch de abajo). Un FOR UPDATE sobre una fila que aún no existe no
                // protege nada en PostgreSQL y en MySQL (REPEATABLE READ) toma bloqueos de huecos que
                // producían deadlocks con envíos simultáneos de la misma factura (tests/Concurrency).
                $duplicate = Invoice::query()
                    ->where('campaign_id', $campaign->id)
                    ->where(fn ($q) => $q->where('invoice_number', $number)->orWhere('photo_hash', $hash))
                    ->exists();

                if ($duplicate) {
                    throw new RedemptionException(AttemptOutcome::DuplicateInvoice);
                }

                try {
                    $invoice = Invoice::create([
                        'campaign_id' => $campaign->id,
                        'participant_id' => $participant->id,
                        'invoice_number' => $number,
                        'store_name' => $data['store_name'] ?? null,
                        'purchase_date' => $data['purchase_date'] ?? null,
                        'amount' => $data['amount'] ?? null,
                        'photo_path' => $path,
                        'photo_hash' => $hash,
                        'status' => InvoiceStatus::Pending,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Otra transacción registró el mismo número o la misma foto en paralelo.
                    throw new RedemptionException(AttemptOutcome::DuplicateInvoice);
                }

                return $this->recordEntry->handle($campaign, $participant, $method, ['invoice_id' => $invoice->id], $answers, $ip);
            }, attempts: 3);
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            if ($e instanceof RedemptionException) {
                AttemptLogger::log($campaign, $participant, $method, $number, $e->outcome, $ip);
            }

            throw $e;
        }

        AttemptLogger::log($campaign, $participant, $method, $number, AttemptOutcome::Accepted, $ip);

        return $result;
    }

    /** Reglas opcionales de la campaña: monto mínimo, rango de fechas de compra, comercios permitidos. */
    private function checkRules(Campaign $campaign, array $data): void
    {
        $rules = $campaign->invoice_rules ?? [];
        $errors = [];

        if (! empty($rules['min_amount']) && (float) ($data['amount'] ?? 0) < (float) $rules['min_amount']) {
            $errors['amount'] = 'El monto de la factura no alcanza el mínimo de la promoción.';
        }

        if (! empty($data['purchase_date'])) {
            $date = Carbon::parse($data['purchase_date']);
            if (! empty($rules['purchase_from']) && $date->lt(Carbon::parse($rules['purchase_from']))) {
                $errors['purchase_date'] = 'La compra es anterior al inicio de la promoción.';
            }
            if (! empty($rules['purchase_to']) && $date->gt(Carbon::parse($rules['purchase_to']))) {
                $errors['purchase_date'] = 'La compra es posterior al cierre de la promoción.';
            }
        }

        if (! empty($rules['allowed_stores']) && ! in_array($data['store_name'] ?? null, $rules['allowed_stores'], true)) {
            $errors['store_name'] = 'El comercio no participa en la promoción.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
