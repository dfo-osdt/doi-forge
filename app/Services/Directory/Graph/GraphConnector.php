<?php

declare(strict_types=1);

namespace App\Services\Directory\Graph;

use Saloon\Helpers\OAuth2\OAuthConfig;
use Saloon\Http\Connector;
use Saloon\Traits\OAuth2\ClientCredentialsGrant;
use Saloon\Traits\Plugins\AcceptsJson;
use Saloon\Traits\Plugins\HasTimeout;

/**
 * Microsoft Graph, called as DOI Forge itself with client credentials on the sign-in
 * app registration. Searching the directory needs the `User.Read.All` application
 * permission with tenant admin consent (ADR-0014).
 */
class GraphConnector extends Connector
{
    use AcceptsJson;
    use ClientCredentialsGrant;
    use HasTimeout;

    protected int $connectTimeout = 5;

    protected int $requestTimeout = 10;

    public function __construct(
        private readonly string $tenantId,
        private readonly string $clientId,
        private readonly string $clientSecret,
    ) {}

    public function resolveBaseUrl(): string
    {
        return 'https://graph.microsoft.com/v1.0';
    }

    /**
     * The token comes from the Microsoft identity platform, not Graph, so only the
     * token request may leave the base URL. Its host is fixed here, never taken from input.
     */
    protected function defaultOauthConfig(): OAuthConfig
    {
        return OAuthConfig::make()
            ->setClientId($this->clientId)
            ->setClientSecret($this->clientSecret)
            ->setDefaultScopes(['https://graph.microsoft.com/.default'])
            ->setTokenEndpoint('https://login.microsoftonline.com/'.rawurlencode($this->tenantId).'/oauth2/v2.0/token')
            ->setAllowBaseUrlOverride();
    }
}
