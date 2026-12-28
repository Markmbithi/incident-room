<?php

namespace App\Enums;

enum InvestigationStatus: string
{
    case Queued = 'queued';
    case Investigating = 'investigating';
    case AwaitingApproval = 'awaiting_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Inconclusive = 'inconclusive';
    case Failed = 'failed';

    public function isRunning(): bool
    {
        return in_array($this, [self::Queued, self::Investigating], true);
    }
}
