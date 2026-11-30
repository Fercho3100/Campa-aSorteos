<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();            // URL pública: /c/{slug}
            $table->string('status')->default('draft');  // App\Enums\CampaignStatus
            $table->string('mode');                      // App\Enums\CampaignMode
            $table->string('activation_method')->default('printed_code'); // App\Enums\ActivationMethod
            $table->string('game_type')->default('tombola'); // presentación visual: tombola|ruleta|raspadita
            $table->string('timezone')->default('America/Costa_Rica');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            // Reglas
            $table->decimal('win_probability', 7, 6)->nullable(); // 0.050000 = 5% (solo instant_win)
            $table->unsignedInteger('max_entries_per_participant')->nullable(); // null = sin límite
            $table->unsignedInteger('max_wins_per_participant')->nullable()->default(1);
            $table->dateTime('draw_at')->nullable();      // solo scheduled_draw
            $table->unsignedSmallInteger('claim_window_days')->default(30);
            $table->string('unawarded_prize_policy')->nullable(); // texto libre según bases

            // Contenido del landing (editable desde Filament)
            $table->json('branding')->nullable();  // {logo, primary_color, secondary_color, hero_image, favicon}
            $table->json('content')->nullable();   // bloques del Builder: hero, how_it_works, prizes, faq, cta...
            $table->json('faq')->nullable();       // [{question, answer}]
            $table->text('claim_instructions')->nullable();
            // Preguntas personalizadas (ver App\Support\CustomFields). Cada una con scope
            // 'registration' (se pregunta una vez) o 'entry' (en cada participación).
            $table->json('custom_fields')->nullable();
            $table->json('invoice_rules')->nullable(); // {min_amount, allowed_stores[], purchase_from, purchase_to}

            $table->timestamps();
            $table->softDeletes();
            $table->index(['brand_id', 'status']);
        });

        // Bases versionadas: cada participante queda ligado a la versión que aceptó.
        Schema::create('campaign_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->longText('body');
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_terms');
        Schema::dropIfExists('campaigns');
    }
};
