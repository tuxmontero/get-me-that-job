<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('changes the password of an existing user', function (): void {
    $user = User::factory()->create(['email' => 'admin@gmtj.local']);

    $this->artisan('gmtj:password', ['email' => 'admin@gmtj.local', '--password' => 'NewPassword-2026!'])
        ->assertSuccessful();

    expect(Hash::check('NewPassword-2026!', (string) $user->fresh()->password))->toBeTrue();
});

it('rejects unknown users and short passwords', function (): void {
    $user = User::factory()->create(['email' => 'admin@gmtj.local']);

    $this->artisan('gmtj:password', ['email' => 'nobody@gmtj.local', '--password' => 'NewPassword-2026!'])
        ->assertFailed();

    $this->artisan('gmtj:password', ['email' => 'admin@gmtj.local', '--password' => 'short'])
        ->assertFailed();

    expect(Hash::check('short', (string) $user->fresh()->password))->toBeFalse();
});
