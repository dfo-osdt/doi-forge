<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Auth\AccountChanges;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Makes the first Administrator from the server, after that person has signed in once,
 * so DOI Forge can be set up without a back door. Administrators grant it to others
 * from the Administration section.
 */
#[Signature('users:make-administrator {email : The email of a User who has signed in to DOI Forge}')]
#[Description('Make an existing User an Administrator')]
class MakeAdministrator extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AccountChanges $accountChanges): int
    {
        $email = $this->argument('email');
        $user = User::query()->whereRaw('lower(email) = lower(?)', [$email])->first();

        if (! $user instanceof User) {
            $this->error("No User has the email {$email}. They must sign in to DOI Forge once first.");

            return self::FAILURE;
        }

        if ($user->is_administrator) {
            $this->info("{$user->email} is already an Administrator.");

            return self::SUCCESS;
        }

        $accountChanges->grantAdministrator($user, causer: null);

        $this->info("{$user->email} is now an Administrator.");

        return self::SUCCESS;
    }
}
