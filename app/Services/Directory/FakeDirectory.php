<?php

declare(strict_types=1);

namespace App\Services\Directory;

use App\Enums\AuthProvider;
use Illuminate\Support\Str;

/**
 * The directory used in `local` and `testing` instead of Graph. It
 * holds the people DevelopmentUserSeeder makes Users, with the same object IDs, and
 * some people who aren't Users yet.
 */
final class FakeDirectory implements Directory
{
    /**
     * @var list<array{string, string, string, string|null, string|null}> object ID, given name, surname, preferred language, job title
     */
    private const array PEOPLE = [
        ['00000000-0000-4000-8000-000000000001', 'Ada', 'Administrator', 'en-CA', 'Data Librarian'],
        ['00000000-0000-4000-8000-000000000002', 'Dana', 'Deactivated', 'en-CA', null],
        ['00000000-0000-4000-8000-000000000003', 'Nico', 'Never-Signed-In', 'en-CA', 'Research Scientist'],
        ['00000000-0000-4000-8000-000000000004', 'Olivia', 'Ordinary', 'en-CA', 'Biologist'],
        ['00000000-0000-4000-8000-000000000005', 'Omar', 'Ordinary', 'fr-CA', 'Océanographe'],
        ['00000000-0000-4000-8000-000000000006', 'Erin', 'Editor', 'en-CA', 'Metadata Librarian'],
        ['00000000-0000-4000-8000-000000000007', 'Avery', 'Approver', 'en-CA', 'Director'],
        ['00000000-0000-4000-8000-000000000008', 'Tara', 'Two-Roles', 'en-CA', 'Data Manager'],
        ['00000000-0000-4000-8000-000000000101', 'Nadia', 'Newcomer', 'en-CA', 'Research Technician'],
        ['00000000-0000-4000-8000-000000000102', 'Nathan', 'Newcomer', null, null],
        ['00000000-0000-4000-8000-000000000103', 'Rosalie', 'Recrue', 'fr-CA', 'Bibliothécaire'],
    ];

    /**
     * Every word must appear in the person's given name, surname or email.
     */
    public function search(string $search): array
    {
        $words = explode(' ', Str::squish(Str::lower($search)));

        return array_values(array_filter(
            $this->people(),
            fn (DirectoryPerson $person): bool => array_all(
                $words,
                fn (string $word): bool => str_contains(Str::lower("{$person->givenName} {$person->surname} {$person->email}"), $word),
            ),
        ));
    }

    public function find(string $providerId): ?DirectoryPerson
    {
        return array_find($this->people(), fn (DirectoryPerson $person): bool => $person->providerId === $providerId);
    }

    /**
     * @return list<DirectoryPerson>
     */
    private function people(): array
    {
        return array_map(fn (array $person): DirectoryPerson => new DirectoryPerson(
            provider: AuthProvider::Entra,
            providerId: $person[0],
            givenName: $person[1],
            surname: $person[2],
            email: strtolower("{$person[1]}.{$person[2]}@example.com"),
            preferredLanguage: $person[3],
            jobTitle: $person[4],
        ), self::PEOPLE);
    }
}
