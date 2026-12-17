<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Enums\SignInEventType;
use App\Enums\SignInOutcome;
use App\Models\SignInEvent;
use App\Services\Auth\UserAgentSummary;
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
        public ?string $browser,
        public ?string $platform,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: DATE_ATOM)]
        public CarbonImmutable $createdAt,
    ) {}

    public static function fromModel(SignInEvent $signInEvent): self
    {
        $userAgent = UserAgentSummary::fromUserAgent($signInEvent->user_agent);

        return new self(
            event: $signInEvent->event,
            outcome: $signInEvent->outcome,
            ipAddress: $signInEvent->ip_address,
            userAgent: $signInEvent->user_agent,
            browser: $userAgent->browser,
            platform: $userAgent->platform,
            createdAt: $signInEvent->created_at,
        );
    }
}
