<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Enums\SignInEventType;
use App\Enums\SignInOutcome;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * One record of a User's own sign-in history on the Account security page. The refusal
 * reason stays in the sign-in log: the person sees only the generic outcome (IA-06).
 */
#[MapName(SnakeCaseMapper::class)]
class SignInEventData extends Data
{
    public function __construct(
        public SignInEventType $event,
        public SignInOutcome $outcome,
        public ?string $ipAddress,
        public ?string $userAgent,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public CarbonImmutable $createdAt,
    ) {}
}
