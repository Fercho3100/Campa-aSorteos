<?php

namespace App\Models;

use App\Enums\ActivationMethod;
use App\Enums\CampaignMode;
use App\Enums\CampaignStatus;
use App\Support\CampaignDomains;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    /**
     * Mismos valores por defecto que la migración. Sin esto, un modelo recién creado
     * (sin ->fresh()) tiene timezone = null y localNow()/CreateAward fallan.
     */
    protected $attributes = [
        'status' => 'draft',
        'activation_method' => 'printed_code',
        'game_type' => 'tombola',
        'timezone' => 'America/Costa_Rica',
        'max_wins_per_participant' => 1,
        'claim_window_days' => 30,
    ];

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'mode' => CampaignMode::class,
            'activation_method' => ActivationMethod::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'draw_at' => 'datetime',
            'win_probability' => 'decimal:6',
            'branding' => 'array',
            'content' => 'array',
            'faq' => 'array',
            'custom_fields' => 'array',
            'invoice_rules' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Normalizar el dominio y limpiar el caché de dominio → campaña al cambiarlo.
        static::saving(fn (Campaign $c) => $c->custom_domain = CampaignDomains::normalize($c->custom_domain));
        static::saved(function (Campaign $c) {
            CampaignDomains::forget($c->custom_domain);
            CampaignDomains::forget($c->getOriginal('custom_domain'));
        });
        static::deleted(fn (Campaign $c) => CampaignDomains::forget($c->custom_domain));
    }

    /** URL pública de la landing: el dominio propio si lo tiene. */
    public function publicUrl(): string
    {
        return $this->custom_domain
            ? 'https://'.$this->custom_domain
            : route('campaign.show', $this);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function terms(): HasMany
    {
        return $this->hasMany(CampaignTerm::class);
    }

    public function prizes(): HasMany
    {
        return $this->hasMany(Prize::class)->orderBy('sort');
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(PrizeQuota::class);
    }

    public function winningMoments(): HasMany
    {
        return $this->hasMany(WinningMoment::class);
    }

    public function codeBatches(): HasMany
    {
        return $this->hasMany(CodeBatch::class);
    }

    public function codes(): HasMany
    {
        return $this->hasMany(Code::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class);
    }

    public function draws(): HasMany
    {
        return $this->hasMany(Draw::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(RedemptionAttempt::class);
    }

    public function currentTerms(): HasOne
    {
        return $this->hasOne(CampaignTerm::class)
            ->whereNotNull('published_at')
            ->latestOfMany('version');
    }

    /** "Ahora" en la zona horaria de la campaña. Toda regla de día/franja usa esto. */
    public function localNow(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone);
    }

    public function isOpen(): bool
    {
        $now = now();

        return $this->status === CampaignStatus::Active
            && $now->greaterThanOrEqualTo($this->starts_at)
            && $now->lessThanOrEqualTo($this->ends_at);
    }

    /** Umbral entero sobre 1..1_000_000 para evitar floats en la comparación. */
    public function rollThreshold(): int
    {
        return (int) round(((float) $this->win_probability) * 1_000_000);
    }
}
