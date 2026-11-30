<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lectura automática (OCR) de la factura: solo sugerencia para la revisión humana. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('ocr_status')->nullable()->after('reviewed_at');     // pending|done|failed|unsupported
            $table->string('ocr_suggestion')->nullable()->after('ocr_status');  // approve|review|unreadable
            $table->json('ocr_data')->nullable()->after('ocr_suggestion');      // valores leídos + controles
            $table->text('ocr_text')->nullable()->after('ocr_data');            // texto crudo (auditoría)
            $table->dateTime('ocr_analyzed_at')->nullable()->after('ocr_text');
            $table->index(['campaign_id', 'ocr_suggestion']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['campaign_id', 'ocr_suggestion']);
            $table->dropColumn(['ocr_status', 'ocr_suggestion', 'ocr_data', 'ocr_text', 'ocr_analyzed_at']);
        });
    }
};
