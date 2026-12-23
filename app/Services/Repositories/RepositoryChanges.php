<?php

declare(strict_types=1);

namespace App\Services\Repositories;

use App\Data\Administration\DataCiteRepositoryData;
use App\Enums\RepositoryEvent;
use App\Models\Repository;
use App\Models\User;
use App\Services\Roles\DefaultRoles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Changes Repositories and records each change, with who made it, in the `repository`
 * activity log. The log never holds the password. Who may make a change is decided by
 * RepositoryPolicy, and the password is checked with DataCite, before these are called.
 */
final readonly class RepositoryChanges
{
    public function __construct(private DefaultRoles $defaultRoles) {}

    /**
     * Add the Repository DataCite listed, under the Prefix the Administrator chose, and
     * give every User their default Roles on it.
     *
     * @throws UniqueConstraintViolationException when its Repository ID or Prefix was added meanwhile
     */
    public function add(
        DataCiteRepositoryData $dataCiteRepository,
        string $prefix,
        string $nameEn,
        string $nameFr,
        #[\SensitiveParameter] string $password,
        User $causer,
    ): Repository {
        return DB::transaction(function () use ($dataCiteRepository, $prefix, $nameEn, $nameFr, $password, $causer): Repository {
            $repository = Repository::query()->create([
                'datacite_repository_id' => $dataCiteRepository->repositoryId,
                'datacite_prefix' => $prefix,
                'name_en' => $nameEn,
                'name_fr' => $nameFr,
                'datacite_password' => $password,
            ]);
            $this->defaultRoles->grantOnNewRepository($repository);

            $this->log($repository, RepositoryEvent::Added, $causer);

            return $repository;
        });
    }

    /**
     * Correct the Repository's names. The log entry keeps the old and new names; saving
     * the same names changes and logs nothing.
     */
    public function rename(Repository $repository, string $nameEn, string $nameFr, User $causer): void
    {
        $repository->fill(['name_en' => $nameEn, 'name_fr' => $nameFr]);

        if (! $repository->isDirty()) {
            return;
        }

        $old = ['name_en' => $repository->getOriginal('name_en'), 'name_fr' => $repository->getOriginal('name_fr')];

        DB::transaction(function () use ($repository, $old, $nameEn, $nameFr, $causer): void {
            $repository->save();

            $this->log($repository, RepositoryEvent::Renamed, $causer, [
                'old' => $old,
                'attributes' => ['name_en' => $nameEn, 'name_fr' => $nameFr],
            ]);
        });
    }

    /**
     * Replace the Repository's DataCite password, once DataCite has accepted it. The log
     * entry records who replaced it, never the old or new password.
     */
    public function replacePassword(Repository $repository, #[\SensitiveParameter] string $password, User $causer): void
    {
        DB::transaction(function () use ($repository, $password, $causer): void {
            $repository->forceFill(['datacite_password' => $password])->save();

            $this->log($repository, RepositoryEvent::CredentialsChanged, $causer);
        });
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function log(Repository $repository, RepositoryEvent $event, User $causer, array $properties = []): void
    {
        activity('repository')
            ->performedOn($repository)
            ->causedBy($causer)
            ->withProperties($properties)
            ->event($event->value)
            ->log($event->value);
    }
}
