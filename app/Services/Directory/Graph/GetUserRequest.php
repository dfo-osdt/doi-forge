<?php

declare(strict_types=1);

namespace App\Services\Directory\Graph;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Gets one directory user by object ID.
 */
class GetUserRequest extends Request
{
    /**
     * The user properties DOI Forge reads.
     */
    public const string SELECT = 'id,displayName,givenName,surname,mail,userPrincipalName,preferredLanguage,jobTitle';

    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(private readonly string $objectId) {}

    public function resolveEndpoint(): string
    {
        return '/users/'.rawurlencode($this->objectId);
    }

    /**
     * @return array<string, string>
     */
    protected function defaultQuery(): array
    {
        return ['$select' => self::SELECT];
    }
}
