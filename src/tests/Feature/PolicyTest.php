<?php

use App\Models\Target;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

it('only lets the owner view and update a target', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $target = Target::factory()->create(['user_id' => $owner->id]);

    expect(Gate::forUser($owner)->allows('view', $target))->toBeTrue()
        ->and(Gate::forUser($owner)->allows('update', $target))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $target))->toBeFalse()
        ->and(Gate::forUser($other)->allows('delete', $target))->toBeFalse();
});
