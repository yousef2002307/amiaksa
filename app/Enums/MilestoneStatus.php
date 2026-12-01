<?php

namespace App\Enums;

enum MilestoneStatus: string
{
    case Pending = 'pending';
    case Funding = 'funding';
    case Funded = 'funded';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Released = 'released';
    case Disputed = 'disputed';
    case Refunded = 'refunded';
    case Split = 'split';

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Released,
            self::Refunded,
            self::Split,
        ], true);
    }
}
