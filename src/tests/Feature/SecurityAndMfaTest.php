<?php

use App\Models\User;
use App\Services\Ai\PrivacyFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('encrypts the MFA secret and recovery codes at rest', function (): void {
    $user = User::factory()->create();
    $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $user->saveAppAuthenticationRecoveryCodes(['code-one', 'code-two']);
    $user->refresh();

    expect($user->getAppAuthenticationSecret())->toBe('JBSWY3DPEHPK3PXP')
        ->and($user->getAppAuthenticationRecoveryCodes())->toBe(['code-one', 'code-two'])
        ->and(DB::table('users')->where('id', $user->id)->value('app_authentication_secret'))->not->toBe('JBSWY3DPEHPK3PXP')
        ->and(DB::table('users')->where('id', $user->id)->value('app_authentication_recovery_codes'))->not->toContain('code-one');
});

it('strips private fields before building an AI prompt payload', function (): void {
    $clean = app(PrivacyFilter::class)->clean([
        'name' => 'Jane',
        'email' => 'jane@example.com',
        'api_key' => 'sk-secret',
        'nested' => ['password' => 'hunter2', 'role' => 'SRE'],
    ]);

    expect($clean)->toBe(['name' => 'Jane', 'nested' => ['role' => 'SRE']]);
});

it('keeps prompt templates free of private data patterns', function (): void {
    $files = glob(rtrim((string) config('gmtj.prompts_path'), '/').'/*/*/*.md') ?: [];

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        $content = (string) file_get_contents($file);

        expect($content)->not->toMatch('/sk-[A-Za-z0-9]/')
            ->and($content)->not->toMatch('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/');
    }
});

it('configures backups to the host bind mount and no project volumes', function (): void {
    expect(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('filesystems.disks.backups.root'))->toBe('/var/www/backups');
});
