<?php

declare(strict_types=1);

namespace App\Services\Repositories;

use App\Data\Administration\DataCiteRepositoryData;
use App\Enums\RepositoryRefusal;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use UnexpectedValueException;
use ValueError;
use VincentAuger\DataCiteSdk\Data\RepositoryData;
use VincentAuger\DataCiteSdk\DataCite;
use VincentAuger\DataCiteSdk\Enums\ClientType;

/**
 * Looks up Repositories on DataCite's public API, and checks their passwords, for an
 * Administrator adding one. It is the only code that reads the SDK's Repository DTO.
 */
final readonly class DataCiteRepositories
{
    public function __construct(private DataCite $dataCite) {}

    /**
     * Find a Repository DOI Forge can add. DataCite accepts the Repository ID in any case.
     *
     * @throws RepositoryRefused when DataCite has no such Repository, or DOI Forge can't govern it
     * @throws DataCiteUnavailable when DataCite can't be reached or answers with an error
     */
    public function find(string $repositoryId): DataCiteRepositoryData
    {
        try {
            $response = $this->dataCite->getRepository($repositoryId);
        } catch (FatalRequestException $exception) {
            throw new DataCiteUnavailable($exception);
        }

        if ($response->status() === 404) {
            throw new RepositoryRefused(RepositoryRefusal::NotFound);
        }

        if ($response->failed()) {
            throw new DataCiteUnavailable($response->toException());
        }

        try {
            /** @var RepositoryData $repository */
            $repository = $response->dto();
        } catch (ValueError) {
            throw new RepositoryRefused(RepositoryRefusal::UnrecognizedType);
        }

        if (! $repository->isActive) {
            throw new RepositoryRefused(RepositoryRefusal::Inactive);
        }

        if (! in_array($repository->clientType, [ClientType::REPOSITORY, ClientType::PERIODICAL], true)) {
            throw new RepositoryRefused(RepositoryRefusal::UnsupportedType);
        }

        if ($repository->prefixIds === []) {
            throw new RepositoryRefused(RepositoryRefusal::NoPrefix);
        }

        return new DataCiteRepositoryData(
            repositoryId: mb_strtoupper($repository->symbol),
            name: $repository->name,
            alternateName: filled($repository->alternateName) ? $repository->alternateName : null,
            prefixes: $repository->prefixIds,
        );
    }

    /**
     * Whether DataCite accepts the password for the Repository. Nothing is stored at
     * DataCite, and the token it returns is thrown away by the SDK.
     *
     * @throws DataCiteUnavailable when DataCite can't be reached or answers with an error
     */
    public function acceptsPassword(string $repositoryId, #[\SensitiveParameter] string $password): bool
    {
        try {
            return $this->dataCite->checkCredentials($repositoryId, $password);
        } catch (FatalRequestException|RequestException|UnexpectedValueException $exception) {
            throw new DataCiteUnavailable($exception);
        }
    }
}
