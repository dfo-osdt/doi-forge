<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AuthProvider;
use App\Enums\SignInEventType;
use App\Enums\SignInOutcome;
use App\Enums\SignInRefusalReason;
use Database\Factories\SignInEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One record in the sign-in log: a sign-in, refusal or sign-out DOI Forge handled
 * (design.md §11.5). Written once by SignInLog and never updated.
 */
#[Fillable(['user_id', 'auth_provider', 'auth_provider_id', 'event', 'outcome', 'reason', 'ip_address', 'user_agent'])]
class SignInEvent extends Model
{
    /** @use HasFactory<SignInEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'auth_provider' => AuthProvider::class,
            'event' => SignInEventType::class,
            'outcome' => SignInOutcome::class,
            'reason' => SignInRefusalReason::class,
        ];
    }
}
