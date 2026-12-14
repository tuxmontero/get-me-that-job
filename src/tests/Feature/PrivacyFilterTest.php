<?php

use App\Services\Ai\PrivacyFilter;

it('removes private keys recursively before sending a context', function (): void {
    $clean = app(PrivacyFilter::class)->clean([
        'email' => 'secret@example.com',
        'api_key' => 'sk-secret',
        'profile' => [
            'name' => 'Public name',
            'phone' => '123',
            'nested' => ['password' => 'nope', 'level' => 3],
        ],
        'target' => ['company_name' => 'Acme'],
    ]);

    expect($clean)->not->toHaveKey('email')
        ->and($clean)->not->toHaveKey('api_key')
        ->and($clean['profile'])->not->toHaveKey('phone')
        ->and($clean['profile']['nested'])->not->toHaveKey('password')
        ->and($clean['profile']['nested']['level'])->toBe(3)
        ->and($clean['target']['company_name'])->toBe('Acme');
});
