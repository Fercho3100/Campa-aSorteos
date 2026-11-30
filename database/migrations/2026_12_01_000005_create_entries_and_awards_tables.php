<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una participación = un código activado o una factura registrada.
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->string('activation_method');                              // App\Enums\ActivationMethod
            $table->foreignId('code_id')->nullable()->unique()->constrained();    // un código, una participación
            $table->foreignId('invoice_id')->nullable()->unique()->constrained(); // una factura, una participación
            $table->string('result');                       // App\Enums\EntryResult
            $table->string('loss_reason')->nullable();      // App\Enums\LossReason
            $table->foreignId('prize_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('prize_quota_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('winning_moment_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('roll')->nullable();          // valor aleatorio (1..1_000_000) para auditoría
            $table->unsignedInteger('roll_threshold')->nullable(); // umbral vigente al momento
            $table->json('answers')->nullable();   // respuestas a custom_fields con scope 'entry'
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['campaign_id', 'result']);
            $table->index(['participant_id', 'result']);
        });

        Schema::create('awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entry_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('prize_id')->constrained();
            $table->foreignId('participant_id')->constrained();
            $table->string('voucher_code', 20)->unique(); // comprobante para reclamar
            $table->string('status')->default('pending_validation'); // App\Enums\AwardStatus
            $table->dateTime('claim_deadline')->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['campaign_id', 'status']);
        });

        Schema::create('draws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prize_id')->constrained();
            $table->unsignedInteger('winners_count');
            $table->unsignedInteger('alternates_count')->default(0);
            $table->string('seed', 64);  // semilla publicada → el sorteo es reproducible
            $table->unsignedInteger('eligible_count');
            $table->dateTime('executed_at');
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('draw_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entry_id')->constrained();
            $table->unsignedInteger('position');
            $table->boolean('is_alternate')->default(false);
            $table->unique(['draw_id', 'entry_id']);
        });

        // Bitácora de TODOS los intentos de activación (válidos o no): antifraude y auditoría.
        Schema::create('redemption_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('method');      // App\Enums\ActivationMethod
            $table->string('input', 64);   // código o número de factura digitado
            $table->string('outcome'); // App\Enums\AttemptOutcome
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['campaign_id', 'outcome', 'created_at']);
            $table->index(['ip', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redemption_attempts');
        Schema::dropIfExists('draw_results');
        Schema::dropIfExists('draws');
        Schema::dropIfExists('awards');
        Schema::dropIfExists('entries');
    }
};
