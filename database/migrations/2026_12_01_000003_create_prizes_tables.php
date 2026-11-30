<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('total_quantity');            // tope para toda la campaña
            $table->unsignedInteger('awarded_count')->default(0); // contador desnormalizado, se actualiza con lock
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // Cupos por día (y opcionalmente por franja horaria). Es la fuente de verdad
        // para premio inmediato. El "máximo semanal" se reparte en filas diarias
        // con App\Actions\PlanWeeklyQuotas.
        Schema::create('prize_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prize_id')->constrained()->cascadeOnDelete();
            $table->date('date');                       // fecha local de la campaña
            $table->time('window_start')->nullable();   // franja ganadora opcional
            $table->time('window_end')->nullable();
            $table->unsignedInteger('max_awards');
            $table->unsignedInteger('awarded_count')->default(0);
            $table->timestamps();
            $table->index(['campaign_id', 'date']);
        });

        Schema::create('winning_moments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prize_id')->constrained()->cascadeOnDelete();
            $table->dateTime('moment_at');
            $table->unsignedBigInteger('claimed_by_entry_id')->nullable();
            $table->dateTime('claimed_at')->nullable();
            $table->timestamps();
            $table->index(['campaign_id', 'claimed_at', 'moment_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('winning_moments');
        Schema::dropIfExists('prize_quotas');
        Schema::dropIfExists('prizes');
    }
};
