<?php

namespace App\Exceptions;

class InvalidStateTransitionException extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 409, 'invalid_state_transition');
    }
}
