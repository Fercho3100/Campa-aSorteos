<?php

namespace App\Events;

use App\Models\Award;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Se asignó un premio (premio inmediato, momento ganador o sorteo).
 * Se emite después del commit: si la transacción se revierte, no hay correo.
 */
class PrizeWon implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Award $award) {}
}
