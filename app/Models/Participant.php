<?php

namespace App\Models;

use App\Enums\EntryResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'answers' => 'array',
            'accepted_terms_at' => 'datetime',
            'marketing_opt_in' => 'boolean',
            'marketing_opt_in_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
    public function acceptedTerms(): BelongsTo { return $this->belongsTo(CampaignTerm::class, 'accepted_terms_id'); }
    public function entries(): HasMany { return $this->hasMany(Entry::class); }
    public function awards(): HasMany { return $this->hasMany(Award::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }

    public function winsCount(): int
    {
        return $this->entries()->where('result', EntryResult::Won)->count();
    }
}
