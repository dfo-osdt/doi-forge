<?php

declare(strict_types=1);

use App\Services\Auth\UserAgentSummary;

test('a user agent is summarized as its browser and platform', function (string $userAgent, ?string $browser, ?string $platform): void {
    $summary = UserAgentSummary::fromUserAgent($userAgent);

    expect($summary->browser)->toBe($browser)
        ->and($summary->platform)->toBe($platform);
})->with([
    'Edge on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'Edge 158', 'Windows'],
    'Chrome on macOS' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Chrome 158', 'macOS'],
    'Firefox on Linux' => ['Mozilla/5.0 (X11; Linux x86_64; rv:146.0) Gecko/20100101 Firefox/146.0', 'Firefox 146', 'Linux'],
    'Safari on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Mobile/15E148 Safari/604.1', 'Safari 18', 'iOS'],
    'Chrome on Android' => ['Mozilla/5.0 (Linux; Android 15; Pixel 9) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'Chrome 158', 'Android'],
    'Opera on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 OPR/120.0.0.0', 'Opera 120', 'Windows'],
    'unrecognized client' => ['curl/8.11.1', null, null],
]);

test('a missing user agent has no browser or platform', function (): void {
    $summary = UserAgentSummary::fromUserAgent(null);

    expect($summary->browser)->toBeNull()
        ->and($summary->platform)->toBeNull();
});
