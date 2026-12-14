<?php

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('authenticates a user through the Filament login page', function (): void {
    $user = User::factory()->create([
        'email' => 'ada@example.com',
        'password' => 'super-secret-password',
    ]);

    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'ada@example.com',
            'password' => 'super-secret-password',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});

it('shows the language switcher in the user menu after login', function (): void {
    $user = User::factory()->create(['locale' => 'es']);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('English');
});
