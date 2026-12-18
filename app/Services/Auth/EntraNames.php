<?php

declare(strict_types=1);

namespace App\Services\Auth;

/**
 * A person's given name and surname from a Graph user, the same at sign-in and when
 * they are added from the directory.
 */
final class EntraNames
{
    /**
     * The given name and surname, falling back to splitting the display name when
     * Entra has no value for one of them. A display name with a comma is read as
     * "Surname, Given name".
     *
     * @param  array<string, mixed>  $graph
     * @return array{string, string}
     */
    public static function fromGraph(array $graph): array
    {
        $givenName = self::stringOrNull($graph['givenName'] ?? null);
        $surname = self::stringOrNull($graph['surname'] ?? null);

        if ($givenName !== null && $surname !== null) {
            return [$givenName, $surname];
        }

        $displayName = trim((string) self::stringOrNull($graph['displayName'] ?? null));

        if (str_contains($displayName, ',')) {
            [$splitSurname, $splitGivenName] = array_map(trim(...), explode(',', $displayName, 2));
        } else {
            [$splitGivenName, $splitSurname] = array_pad(explode(' ', $displayName, 2), 2, '');
        }

        return [$givenName ?? $splitGivenName, $surname ?? trim($splitSurname)];
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
