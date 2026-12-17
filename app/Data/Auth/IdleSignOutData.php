<?php

declare(strict_types=1);

namespace App\Data\Auth;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The shared `idleSignOut` prop: how long the signed-in User may be inactive before
 * the idle timer warns them, and how long the warning lasts before it signs them
 * out (design.md §11.5, AC-12).
 */
#[MapName(SnakeCaseMapper::class)]
class IdleSignOutData extends Data
{
    public function __construct(
        public int $idleSeconds,
        public int $warningSeconds,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            idleSeconds: (int) round((float) config('session.idle_minutes') * 60),
            warningSeconds: (int) round((float) config('session.idle_warning_minutes') * 60),
        );
    }
}
