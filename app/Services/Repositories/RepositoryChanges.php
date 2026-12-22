<?php

declare(strict_types=1);

namespace App\Services\Repositories;

use App\Data\Administration\DataCiteRepositoryData;
use App\Enums\RepositoryEvent;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Changes Repositories and records each change, with who made it, in the `repository`
 * activity log. The log never holds the password. Who may make a change is decided by
 * RepositoryPolicy, and the password is checked with DataCite, before these are called.
 */
final readonly class RepositoryChanges
{
    /**
     * Add the Repository DataCite listed, under the Prefix the Administrator chose.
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

            activity('repository')
                ->performedOn($repository)
                ->causedBy($causer)
                ->event(RepositoryEvent::Added->value)
                ->log(RepositoryEvent::Added->value);

            return $repository;
        });
    }
}
