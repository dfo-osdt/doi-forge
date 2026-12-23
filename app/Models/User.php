<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AuthProvider;
use App\Enums\SupportedLocale;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['first_name', 'last_name', 'email', 'locale', 'auth_provider', 'auth_provider_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * DOI Forge has no remember-me cookie: every session ends at sign-out or expiry.
     *
     * @var string
     */
    #[\Override]
    protected $rememberTokenName = '';

    /**
     * A new User is active and not an Administrator, before as after it is saved:
     * Administrator is only ever granted explicitly.
     *
     * @var array<string, mixed>
     */
    #[\Override]
    protected $attributes = [
        'active' => true,
        'is_administrator' => false,
    ];

    /**
     * Who added the User from the directory. Null for a User created at their own first
     * sign-in.
     *
     * @return BelongsTo<User, $this>
     */
    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by_id');
    }

    /**
     * The User's records in the sign-in log.
     *
     * @return HasMany<SignInEvent, $this>
     */
    public function signInEvents(): HasMany
    {
        return $this->hasMany(SignInEvent::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (): string => "{$this->first_name} {$this->last_name}",
        );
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
            'auth_provider' => AuthProvider::class,
            'is_administrator' => 'boolean',
            'last_signed_in_at' => 'datetime',
            'locale' => SupportedLocale::class,
        ];
    }
}
