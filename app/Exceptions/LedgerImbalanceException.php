<?php

namespace App\Exceptions;

class LedgerImbalanceException extends DomainException
{
    public function __construct(string $message = 'Ledger transaction entries do not sum to zero.')
    {
        parent::__construct($message, 500, 'ledger_imbalance');
    }
}
