<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a sign-in log record ended: DOI Forge let the person in or out, refused them, or
 * could not finish the sign-in with Entra.
 */
enum SignInOutcome: string
{
    case Succeeded = 'succeeded';
    case Refused = 'refused';
    case Failed = 'failed';
}
