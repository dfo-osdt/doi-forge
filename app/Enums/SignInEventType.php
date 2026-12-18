<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What a sign-in log record is about.
 */
enum SignInEventType: string
{
    case SignIn = 'sign_in';
    case Refusal = 'refusal';
    case SignOut = 'sign_out';
    case IdleSignOut = 'idle_sign_out';
}
