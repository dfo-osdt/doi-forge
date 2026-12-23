<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The Roles a User can hold on a Repository. They are independent: a User can hold
 * several on the same Repository, and none includes another. A migration creates each
 * one, so a new case needs a migration too.
 */
enum RepositoryRole: string
{
    /** Every User holds it on every Repository by default (DefaultRoles). */
    case Submitter = 'submitter';
    case Editor = 'editor';
    case Approver = 'approver';
}
