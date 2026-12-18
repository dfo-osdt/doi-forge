<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('AC-05 Administrator grants no ability beyond the Administration section', function (): void {
    $administrator = User::factory()->administrator()->create();

    expect(Gate::forUser($administrator)->allows('administer'))->toBeTrue()
        ->and(Gate::forUser($administrator)->denies('approve'))->toBeTrue();
});
