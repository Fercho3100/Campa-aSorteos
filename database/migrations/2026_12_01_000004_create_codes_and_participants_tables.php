<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('quantity');
            $table->string('prefix', 6)->nullable();
            $table->unsignedTinyInteger('length')->default(10);
            $table->string('status')->default('pending'); // pending|generating|ready|failed
            $table->string('export_path')->nullable();    // CSV para la imprenta
            $table->dateTime('generated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('id_type')->default('cedula_fisica');
            $table->string('id_number');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->date('birthdate')->nullable();
            $table->string('province')->nullable();
            $table->json('answers')->nullable(); // respuestas a custom_fields con scope 'registration'

            // Consentimientos separados (bases ≠ publicidad), como dice la propuesta.
            $table->foreignId('accepted_terms_id')->constrained('campaign_terms');
            $table->dateTime('accepted_terms_at');
            $table->boolean('marketing_opt_in')->default(false);
            $table->dateTime('marketing_opt_in_at')->nullable();

            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'id_number']);
            $table->index(['campaign_id', 'email']);
        });

        Schema::create('codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('code_batch_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->dateTime('redeemed_at')->nullable();
            $table->foreignId('participant_id')->nullable()->constrained()->nullOnDelete();
            $table->unique(['campaign_id', 'code']);
            $table->index(['campaign_id', 'redeemed_at']);
        });

        // Método de activación por factura: número + foto, con revisión manual.
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number', 60);        // normalizado (solo alfanumérico, mayúsculas)
            $table->string('store_name')->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('photo_path');                 // disco privado
            $table->string('photo_hash', 64);             // sha256 del archivo: detecta la misma foto reutilizada
            $table->string('status')->default('pending'); // App\Enums\InvoiceStatus
            $table->string('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'invoice_number']);
            $table->index(['campaign_id', 'photo_hash']);
            $table->index(['campaign_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('codes');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('code_batches');
    }
};
