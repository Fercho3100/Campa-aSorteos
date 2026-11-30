<?php

namespace App\Models;

use App\Contracts\InvoiceOcr;
use App\Enums\InvoiceStatus;
use App\Enums\OcrSuggestion;
use App\Jobs\AnalyzeInvoiceJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Invoice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'purchase_date' => 'date',
            'amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'ocr_suggestion' => OcrSuggestion::class,
            'ocr_data' => 'array',
            'ocr_analyzed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // OCR después del commit de SubmitInvoice (si la transacción se revierte, no se analiza).
        static::created(function (Invoice $invoice) {
            if (app(InvoiceOcr::class)->enabled()) {
                $invoice->forceFill(['ocr_status' => 'pending'])->saveQuietly();
                AnalyzeInvoiceJob::dispatch($invoice->id)->afterCommit();
            }
        });
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /** Marca dueña (vía campaña). Filament la usa para el tenancy: no hay brand_id directo. */
    public function brand(): HasOneThrough
    {
        return $this->hasOneThrough(Brand::class, Campaign::class, 'id', 'id', 'campaign_id', 'brand_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function entry(): HasOne
    {
        return $this->hasOne(Entry::class);
    }

    /** Solo alfanumérico en mayúsculas: "001-00001-01-0000012345" y "0010000101 0000012345" son la misma factura. */
    public static function normalizeNumber(string $input): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');
    }
}
