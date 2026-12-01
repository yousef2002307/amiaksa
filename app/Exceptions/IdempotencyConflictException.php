<?php

namespace App\Exceptions;

class IdempotencyConflictException extends DomainException
{
    public function __construct(string $message = 'Idempotency-Key reused with a different request payload.')
    {
        parent::__construct($message, 422, 'idempotency_conflict');
    }
}
