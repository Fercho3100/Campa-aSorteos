<?php

namespace App\Enums;

/**
 * Por qué una participación no ganó. Se guarda para auditoría:
 * permite explicar a la marca (o a una autoridad) cada resultado.
 */
enum LossReason: string
{
    case ProbabilityRoll = 'probability_roll';   // el sorteo aleatorio no salió ganador
    case NoQuotaAvailable = 'no_quota';           // ganó el roll pero no había cupo hoy/ahora
    case NoMomentOpen = 'no_moment_open';         // no había momento ganador pendiente
    case ParticipantWinLimit = 'win_limit';       // la persona ya alcanzó su máximo de premios
    case NotSelectedInDraw = 'not_selected';      // participó en el sorteo y no salió
    case InvoiceRejected = 'invoice_rejected';    // la factura no pasó la revisión: participación anulada
}
