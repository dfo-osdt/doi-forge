<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The identity provider a User signs in through. A User is identified by the provider
 * plus that provider's user ID, never by email (ADR-0014).
 */
enum AuthProvider: string
{
    case Entra = 'entra';
}
