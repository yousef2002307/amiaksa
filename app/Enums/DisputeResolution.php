<?php

namespace App\Enums;

enum DisputeResolution: string
{
    case Release = 'release';
    case Refund = 'refund';
    case Split = 'split';
}
