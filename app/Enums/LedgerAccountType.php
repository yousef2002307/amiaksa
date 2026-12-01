<?php

namespace App\Enums;

enum LedgerAccountType: string
{
    case GatewayClearing = 'gateway_clearing';
    case ClientWallet = 'client_wallet';
    case Escrow = 'escrow';
    case FreelancerWallet = 'freelancer_wallet';
    case PlatformRevenue = 'platform_revenue';
}
