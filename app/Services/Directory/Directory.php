<?php

declare(strict_types=1);

namespace App\Services\Directory;

/**
 * The institution's directory of people, searched to add someone who has never signed
 * in (ADR-0014). Graph in deployed environments; a fake in `testing`, and in `local`
 * unless it is connected to a development app registration.
 */
interface Directory
{
    /**
     * The people whose name or email matches the search, at most a page of them.
     *
     * @return list<DirectoryPerson>
     *
     * @throws DirectoryUnavailable when the directory can't be reached or refuses the search
     */
    public function search(string $search): array;

    /**
     * The person with this provider ID, or null when the directory has no such person.
     *
     * @throws DirectoryUnavailable when the directory can't be reached or refuses the lookup
     */
    public function find(string $providerId): ?DirectoryPerson;
}
