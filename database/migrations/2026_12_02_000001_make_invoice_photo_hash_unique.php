<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La misma foto no puede registrarse dos veces en una campaña (antifraude, CLAUDE.md).
 * El chequeo en SubmitInvoice no alcanzaba bajo concurrencia: envíos simultáneos de la
 * misma foto con distintos números pasaban todos (encontrado con tests/Concurrency).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['campaign_id', 'photo_hash']);
            $table->unique(['campaign_id', 'photo_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['campaign_id', 'photo_hash']);
            $table->index(['campaign_id', 'photo_hash']);
        });
    }
};
