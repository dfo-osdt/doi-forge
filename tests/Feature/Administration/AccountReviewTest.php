<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('AC-02 lists Users with their access and last sign-in for the account review', function (): void {
    $this->travelTo('2026-06-01 10:00:00');
    $administrator = User::factory()->administrator()->create([
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'email' => 'ada@example.com',
        'last_signed_in_at' => '2026-12-10 14:05:00',
    ]);
    $this->travelTo('2026-07-02 11:30:00');
    $grace = User::factory()->deactivated()->neverSignedIn()->addedBy($administrator)->create([
        'first_name' => 'Grace',
        'last_name' => 'Hopper',
        'email' => 'grace@example.com',
    ]);
    $this->travelBack();

    $response = $this->actingAs($administrator)->get(route('administration.users.index'));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->where('users.data', [
            [
                'id' => $administrator->id,
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
                'is_administrator' => true,
                'active' => true,
                'has_signed_in' => true,
                'last_signed_in_at' => '2026-12-10T14:05:00+00:00',
                'created_at' => '2026-06-01T10:00:00+00:00',
                'added_by_name' => null,
            ],
            [
                'id' => $grace->id,
                'name' => 'Grace Hopper',
                'email' => 'grace@example.com',
                'is_administrator' => false,
                'active' => false,
                'has_signed_in' => false,
                'last_signed_in_at' => null,
                'created_at' => '2026-07-02T11:30:00+00:00',
                'added_by_name' => 'Ada Lovelace',
            ],
        ]));
});

test('the account review filters Users by Administrator, deactivated and never signed in', function (string $filter, string $expectedName): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada']);
    User::factory()->deactivated()->create(['first_name' => 'Dot']);
    User::factory()->neverSignedIn()->create(['first_name' => 'Nev']);

    $response = $this->actingAs($administrator)->get(route('administration.users.index', [$filter => '1']));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('users.data', 1)
        ->where('users.data.0.name', fn (string $name): bool => str_starts_with($name, $expectedName))
        ->where("filters.{$filter}", true));
})->with([
    'Administrator' => ['administrator', 'Ada'],
    'deactivated' => ['deactivated', 'Dot'],
    'never signed in' => ['never_signed_in', 'Nev'],
]);

test('the account review filters combine with each other and the search', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada']);
    User::factory()->administrator()->deactivated()->create(['first_name' => 'Grace']);
    User::factory()->administrator()->deactivated()->create(['first_name' => 'Hedy']);
    User::factory()->deactivated()->create(['first_name' => 'Grace']);

    $response = $this->actingAs($administrator)->get(route('administration.users.index', [
        'administrator' => '1',
        'deactivated' => '1',
        'search' => 'grace',
    ]));

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('users.data', 1)
        ->where('users.data.0.is_administrator', true)
        ->where('users.data.0.active', false)
        ->where('filters', ['search' => 'grace', 'administrator' => true, 'deactivated' => true, 'never_signed_in' => false]));
});

test('AC-02 exports the account review as CSV', function (): void {
    $this->travelTo('2026-06-01 10:00:00');
    $administrator = User::factory()->administrator()->create([
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'email' => 'ada@example.com',
        'locale' => 'en',
        'last_signed_in_at' => '2026-12-10 14:05:00',
    ]);
    $this->travelTo('2026-07-02 11:30:00');
    User::factory()->deactivated()->neverSignedIn()->addedBy($administrator)->create([
        'first_name' => 'Grace',
        'last_name' => 'Hopper, PhD',
        'email' => 'grace@example.com',
    ]);
    $this->travelTo('2026-12-18 09:00:00');

    $response = $this->actingAs($administrator)->get(route('administration.users.export'));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $response->assertDownload('account-review-2026-12-18.csv');
    expect($response->streamedContent())->toBe("\u{FEFF}".implode("\n", [
        'Name,"Email address",Administrator,Deactivated,"Last signed in","Added to DOI Forge","Added by"',
        '"Ada Lovelace",ada@example.com,Yes,No,2026-12-10T14:05:00+00:00,2026-06-01T10:00:00+00:00,',
        '"Grace Hopper, PhD",grace@example.com,No,Yes,,2026-07-02T11:30:00+00:00,"Ada Lovelace"',
    ])."\n");
});

test('the account review CSV keeps the current search and filters', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada']);
    User::factory()->neverSignedIn()->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
    User::factory()->neverSignedIn()->create(['first_name' => 'Hedy']);
    User::factory()->create(['first_name' => 'Grace', 'last_name' => 'Kelly']);

    $response = $this->actingAs($administrator)->get(route('administration.users.export', [
        'never_signed_in' => '1',
        'search' => 'grace',
    ]));

    $rows = str($response->streamedContent())->trim()->explode("\n");
    expect($rows)->toHaveCount(2)
        ->and($rows[1])->toStartWith('"Grace Hopper",');
});

test('the account review CSV neutralises cells a spreadsheet would run as a formula', function (): void {
    $administrator = User::factory()->administrator()->create(['first_name' => 'Ada']);
    User::factory()->create(['first_name' => '=HYPERLINK("https://example.com")', 'last_name' => 'Hopper']);

    $response = $this->actingAs($administrator)->get(route('administration.users.export'));

    expect($response->streamedContent())
        ->toContain('"\'=HYPERLINK(""https://example.com"") Hopper"')
        ->not->toContain(',"=HYPERLINK');
});

test('the account review CSV is in the Administrator\'s language', function (): void {
    $administrator = User::factory()->administrator()->create(['locale' => 'fr']);
    $this->travelTo('2026-12-18 09:00:00');

    $response = $this->actingAs($administrator)->get(route('administration.users.export'));

    $response->assertDownload('examen-des-comptes-2026-12-18.csv');
    expect($response->streamedContent())->toContain('Nom,"Adresse courriel",Administrateur,Désactivé');
});

test('a User who is not an Administrator gets 403 on the account review CSV', function (): void {
    $response = $this->actingAs(User::factory()->create())->get(route('administration.users.export'));

    $response->assertForbidden();
});
