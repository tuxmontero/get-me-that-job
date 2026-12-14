<?php

use App\Filament\Pages\AiSettings;
use App\Filament\Pages\AiUsage;
use App\Models\AiSetting;
use App\Models\User;
use App\Services\Ai\LlmGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\FakeLlmGateway;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
    $this->fake = new FakeLlmGateway;
    app()->instance(LlmGateway::class, $this->fake);
});

it('stores the API key encrypted and never renders it', function (): void {
    Livewire::test(AiSettings::class)
        ->fillForm([
            'api_key' => 'sk-super-secret',
            'model_investigation' => 'openrouter/auto',
            'model_planning' => 'openrouter/auto',
            'model_fast' => 'openrouter/auto',
            'web_search_enabled' => true,
            'web_search_max_results' => 5,
            'web_search_max_uses' => 2,
            'web_search_engine' => 'exa',
            'web_search_include_domains' => ['example.com'],
            'web_search_exclude_domains' => [],
            'provider_privacy_only' => true,
            'provider_zdr' => false,
            'monthly_budget_usd' => 5,
            'output_locale' => 'es',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $setting = AiSetting::query()->where('user_id', auth()->id())->firstOrFail();
    $raw = (string) DB::table('ai_settings')->where('id', $setting->id)->value('api_key');

    expect($setting->api_key)->toBe('sk-super-secret')
        ->and($raw)->not->toBe('sk-super-secret')
        ->and($raw)->not->toContain('sk-super-secret');

    $this->get('/settings/ai')->assertOk()->assertDontSee('sk-super-secret');
});

it('tests the connection and exposes balance', function (): void {
    Livewire::test(AiSettings::class)
        ->fillForm(['api_key' => 'sk-test'])
        ->call('testConnection')
        ->assertHasNoErrors();

    expect(AiSetting::query()->where('user_id', auth()->id())->firstOrFail()->last_test_status)->toBe('success');
});

it('renders the AI usage page with the budget banner', function (): void {
    AiSetting::query()->create(['user_id' => auth()->id(), 'monthly_budget_usd' => 1]);

    $this->get(AiUsage::getUrl())->assertOk()->assertSee('Uso de IA')->assertSee('Límite mensual');
});
