<?php

declare(strict_types=1);

namespace App\Services\Directory\Graph;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Searches the directory's users by display name or email with `$search`, across the
 * whole tenant: no email domain is assumed.
 */
class SearchUsersRequest extends Request
{
    public const int PAGE_SIZE = 10;

    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $search) {}

    public function resolveEndpoint(): string
    {
        return '/users';
    }

    /**
     * Graph only accepts `$search` on users with eventual consistency.
     *
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['ConsistencyLevel' => 'eventual'];
    }

    /**
     * @return array<string, string|int>
     */
    protected function defaultQuery(): array
    {
        $term = $this->escape($this->search);

        return [
            '$search' => "\"displayName:{$term}\" OR \"mail:{$term}\"",
            '$select' => GetUserRequest::SELECT,
            '$top' => self::PAGE_SIZE,
        ];
    }

    /**
     * Escape the backslashes and double quotes that would otherwise end the quoted
     * search clause, so the input stays one term and can't change the query.
     */
    private function escape(string $search): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $search);
    }
}
