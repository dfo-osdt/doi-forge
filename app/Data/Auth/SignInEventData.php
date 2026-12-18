<?php

declare(strict_types=1);

namespace App\Data\Auth;

use App\Enums\SignInEventType;
use App\Enums\SignInOutcome;
use App\Enums\SignInRefusalReason;
use App\Models\SignInEvent;
use App\Services\Auth\UserAgentSummary;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * One record of a User's sign-in history. On their own Account security page the person
 * sees only the generic outcome, so a refusal never reveals account details; the refusal
 * reason is left out unless included, and only the Administration section includes it.
 */
#[MapName(SnakeCaseMapper::class)]
class SignInEventData extends Data
{
    public function __construct(
        public SignInEventType $event,
        public SignInOutcome $outcome,
        public Lazy|SignInRefusalReason|null $reason,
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
            reason: Lazy::create(fn (): ?SignInRefusalReason => $signInEvent->reason),
            ipAddress: $signInEvent->ip_address,
            userAgent: $signInEvent->user_agent,
            browser: $userAgent->browser,
            platform: $userAgent->platform,
            createdAt: $signInEvent->created_at,
        );
    }
}
