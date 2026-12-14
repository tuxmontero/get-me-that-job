<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('creates the initial administrator only once', function (): void {
    $this->artisan('app:create-admin', [
        '--name' => 'Ada Admin',
        '--email' => 'ada@example.com',
        '--password' => 'super-secret-password',
    ])->assertSuccessful();

    $this->artisan('app:create-admin', [
        '--name' => 'Ada Admin',
        '--email' => 'ada@example.com',
        '--password' => 'another-password',
    ])->assertSuccessful();

    expect(User::query()->where('email', 'ada@example.com')->count())->toBe(1);

    $user = User::query()->where('email', 'ada@example.com')->firstOrFail();

    expect($user->name)->toBe('Ada Admin');
    expect(Hash::check('super-secret-password', $user->password))->toBeTrue();
});
