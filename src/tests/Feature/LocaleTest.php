<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the login page in Spanish by default', function (): void {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Acceso');
});

it('switches the locale and persists it on the user profile', function (): void {
    $user = User::factory()->create(['locale' => 'es']);

    $this->actingAs($user)
        ->get('/locale/en?redirect=/')
        ->assertRedirect('/');

    expect($user->fresh()->locale)->toBe('en');
    expect(session('locale'))->toBe('en');
});

it('switches the login page to English', function (): void {
    $this->get('/locale/en?redirect=/login')->assertRedirect('/login');

    $this->get('/login')
        ->assertOk()
        ->assertSee('Login');
});
