<?php

namespace App\Enums;

enum AttemptOutcome: string
{
    case Accepted = 'accepted';
    case InvalidCode = 'invalid_code';
    case AlreadyUsed = 'already_used';
    case CampaignClosed = 'campaign_closed';
    case EntryLimit = 'entry_limit';
    case RateLimited = 'rate_limited';
    case DuplicateInvoice = 'duplicate_invoice';
    case WrongMethod = 'wrong_method';
}
