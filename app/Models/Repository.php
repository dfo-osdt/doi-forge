<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RepositoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A DataCite Repository that DOI Forge governs, and the scope for Roles and DOI Records.
 * Its Repository ID and Prefix never change once it is added. The password is encrypted
 * and hidden, so it never reaches the browser.
 */
#[Fillable(['name_en', 'name_fr', 'datacite_repository_id', 'datacite_prefix', 'datacite_password'])]
#[Hidden(['datacite_password'])]
class Repository extends Model
{
    /** @use HasFactory<RepositoryFactory> */
    use HasFactory;

    /**
     * A new Repository is active.
     *
     * @var array<string, mixed>
     */
    #[\Override]
    protected $attributes = [
        'active' => true,
    ];

    /**
     * The Repository ID and Prefix are set once, when the Repository is added: DOIs
     * already issued under them must keep pointing at the same Repository.
     */
    #[\Override]
    protected static function booted(): void
    {
        static::updating(function (Repository $repository): void {
            if ($repository->isDirty(['datacite_repository_id', 'datacite_prefix'])) {
                throw new LogicException("A Repository's Repository ID and Prefix can't be changed once it is added.");
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'datacite_password' => 'encrypted',
        ];
    }
}
