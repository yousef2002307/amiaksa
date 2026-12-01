<?php

namespace App\Exceptions;

class BusinessRuleException extends DomainException
{
    public function __construct(string $message, int $statusCode = 422, string $errorCode = 'business_rule_violation')
    {
        parent::__construct($message, $statusCode, $errorCode);
    }
}
