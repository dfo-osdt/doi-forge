<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why DOI Forge refuses to add a Repository it looked up on DataCite.
 */
enum RepositoryRefusal: string
{
    case NotFound = 'not_found';
    case Inactive = 'inactive';
    /** An IGSN catalogue or a RAiD registry, which DOI Forge doesn't govern. */
    case UnsupportedType = 'unsupported_type';
    /** A type DataCite has added since DOI Forge was built. */
    case UnrecognizedType = 'unrecognized_type';
    case NoPrefix = 'no_prefix';

    /**
     * The reason, for the Administrator, in the current locale.
     */
    public function message(): string
    {
        return __("administration.repositories.refusals.{$this->value}");
    }
}
