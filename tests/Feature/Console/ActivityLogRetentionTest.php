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

test('AU-11 keeps a year of activity log entries', function (): void {
    $this->travelTo('2026-12-18 09:00:00');
    $user = User::factory()->create();
    activity('account')->performedOn($user)->createdAt(now()->subDays(366))->log('older than a year');
    activity('account')->performedOn($user)->createdAt(now()->subDays(364))->log('within a year');

    $this->artisan('activitylog:clean', ['--force' => true])->assertSuccessful();

    expect(Activity::query()->pluck('description')->all())->toBe(['within a year']);
});
