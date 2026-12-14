<?php

use App\Filament\Pages\Profile;
use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('disables the CV AI action when there is no OpenRouter key', function (): void {
    $user = User::factory()->create();
    CandidateProfile::query()->create([
        'user_id' => $user->id,
        'cv_text' => 'Linux engineer with Kubernetes experience.',
    ]);

    $this->actingAs($user);

    Livewire::test(Profile::class)->assertActionDisabled('parseCv');
});
