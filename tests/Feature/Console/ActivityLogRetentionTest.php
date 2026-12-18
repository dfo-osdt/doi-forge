<?php

use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Spatie\Activitylog\Models\Activity;

test('AU-11 cleans the activity log weekly, without waiting for a confirmation', function (): void {
    $events = collect(resolve(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'activitylog:clean'));

    expect($events)->toHaveCount(1)
        ->and($events->sole()->expression)->toBe('0 0 * * 0')
        ->and($events->sole()->command)->toContain('--force');
});

test('AU-11 keeps account events for five years', function (): void {
    $this->travelTo('2026-12-18 09:00:00');
    $user = User::factory()->create();
    activity('account')->performedOn($user)->createdAt(now()->subDays(1826))->log('older than five years');
    activity('account')->performedOn($user)->createdAt(now()->subDays(1824))->log('within five years');

    $this->artisan('activitylog:clean', ['--force' => true])->assertSuccessful();

    expect(Activity::query()->pluck('description')->all())->toBe(['within five years']);
});

test('AU-11 never cleans DOI events, which are the chain of accountability', function (?string $logName): void {
    $this->travelTo('2026-12-18 09:00:00');
    activity('doi')->createdAt(now()->subYears(10))->log('doi.review.approved');

    $this->artisan('activitylog:clean', ['log' => $logName, '--days' => 1, '--force' => true])->assertSuccessful();

    expect(Activity::query()->pluck('description')->all())->toBe(['doi.review.approved']);
})->with([
    'cleaning every log' => [null],
    'cleaning the DOI log by name' => ['doi'],
]);
