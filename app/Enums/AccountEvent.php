<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A change to a User's account, recorded in the `account` activity log with who made it.
 */
enum AccountEvent: string
{
    case AddedFromDirectory = 'added_from_directory';
    case AdministratorGranted = 'administrator_granted';
    case AdministratorRemoved = 'administrator_removed';
    case UserDeactivated = 'user_deactivated';
    case UserReactivated = 'user_reactivated';
    case RoleGranted = 'role_granted';
    case RoleRemoved = 'role_removed';
}
