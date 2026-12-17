<?php

declare(strict_types=1);

namespace App\Services\Auth;

/**
 * The browser and platform a user agent string names, readable enough for a User to
 * recognize their own sign-ins on the Account security page. Unrecognized clients give
 * nulls; the full user agent stays in the sign-in log.
 */
final readonly class UserAgentSummary
{
    /**
     * Browser name patterns, most specific first: Edge and Opera also claim to be
     * Chrome, and Chrome also claims to be Safari.
     *
     * @var array<string, string>
     */
    private const array BROWSERS = [
        'Edge' => '~Edg(?:e|A|iOS)?/(\d+)~',
        'Opera' => '~OPR/(\d+)~',
        'Firefox' => '~(?:Firefox|FxiOS)/(\d+)~',
        'Chrome' => '~(?:Chrome|CriOS)/(\d+)~',
        'Safari' => '~Version/(\d+)(?:\.\d+)*.*Safari/~',
    ];

    /**
     * Platform patterns, most specific first: iOS user agents say "like Mac OS X", and
     * Android user agents say "Linux".
     *
     * @var array<string, string>
     */
    private const array PLATFORMS = [
        'iOS' => '~iPhone|iPad|iPod~',
        'Android' => '~Android~',
        'Windows' => '~Windows~',
        'macOS' => '~Macintosh|Mac OS X~',
        'ChromeOS' => '~CrOS~',
        'Linux' => '~Linux|X11~',
    ];

    public function __construct(
        public ?string $browser,
        public ?string $platform,
    ) {}

    public static function fromUserAgent(?string $userAgent): self
    {
        if ($userAgent === null || $userAgent === '') {
            return new self(browser: null, platform: null);
        }

        return new self(
            browser: self::browser($userAgent),
            platform: self::firstMatching(self::PLATFORMS, $userAgent),
        );
    }

    private static function browser(string $userAgent): ?string
    {
        foreach (self::BROWSERS as $name => $pattern) {
            if (preg_match($pattern, $userAgent, $matches) === 1) {
                return "{$name} {$matches[1]}";
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $patterns
     */
    private static function firstMatching(array $patterns, string $userAgent): ?string
    {
        foreach ($patterns as $name => $pattern) {
            if (preg_match($pattern, $userAgent) === 1) {
                return $name;
            }
        }

        return null;
    }
}
