<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A change to a User's account, recorded in the `account` activity log with who made it
 * (design.md §11.5, AU-10, AU-12).
 */
enum AccountEvent: string
{
    case AddedFromDirectory = 'added_from_directory';
    case AdministratorGranted = 'administrator_granted';
    case AdministratorRemoved = 'administrator_removed';
    case UserDeactivated = 'user_deactivated';
    case UserReactivated = 'user_reactivated';
}
