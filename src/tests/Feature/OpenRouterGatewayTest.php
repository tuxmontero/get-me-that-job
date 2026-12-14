<?php

use App\Services\Ai\Exceptions\OpenRouterException;
use App\Services\Ai\LlmMessage;
use App\Services\Ai\LlmRequest;
use App\Services\Ai\OpenRouterGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('sends a structured request with privacy and web search settings', function (): void {
    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => Http::response([
            'model' => 'openai/gpt-5.2',
            'provider' => 'OpenAI',
            'choices' => [[
                'message' => [
                    'content' => '{"ok":true}',
                    'annotations' => [['url' => 'https://example.test/source']],
                ],
            ]],
            'usage' => ['prompt_tokens' => 21, 'completion_tokens' => 7, 'cost' => 0.0021],
        ]),
    ]);

    $schema = [
        'type' => 'object',
        'required' => ['ok'],
        'properties' => ['ok' => ['type' => 'boolean']],
        'additionalProperties' => false,
    ];

    $response = app(OpenRouterGateway::class)->chat(new LlmRequest(
        model: 'openai/gpt-5.2',
        messages: [new LlmMessage('system', 'Be honest.'), new LlmMessage('user', 'Return ok.')],
        jsonSchema: $schema,
        webSearch: ['engine' => 'exa', 'max_results' => 5, 'allowed_domains' => ['example.test']],
        privacyOnly: true,
        zdr: true,
    ), 'sk-test');

    expect($response->content)->toBe('{"ok":true}')
        ->and($response->promptTokens)->toBe(21)
        ->and($response->completionTokens)->toBe(7)
        ->and($response->costUsd)->toBe(0.0021)
        ->and($response->webResults)->toHaveCount(1);

    Http::assertSent(function (Request $request): bool {
        $body = $request->data();

        return $request->hasHeader('Authorization', 'Bearer sk-test')
            && $body['model'] === 'openai/gpt-5.2'
            && $body['response_format']['type'] === 'json_schema'
            && $body['response_format']['json_schema']['strict'] === true
            && $body['tools'][0]['type'] === 'openrouter:web_search'
            && $body['tools'][0]['parameters']['engine'] === 'exa'
            && $body['tools'][0]['parameters']['allowed_domains'] === ['example.test']
            && $body['provider']['data_collection'] === 'deny'
            && $body['provider']['zdr'] === true;
    });
});

it('reads key balance and model catalog', function (): void {
    Http::fake([
        'https://openrouter.ai/api/v1/key' => Http::response(['data' => ['limit_remaining' => 7.5, 'usage' => 2.5]]),
        'https://openrouter.ai/api/v1/models' => Http::response(['data' => [['id' => 'a/b', 'name' => 'A/B', 'pricing' => ['prompt' => '0.1', 'completion' => '0.2']]]]),
    ]);

    $gateway = app(OpenRouterGateway::class);

    expect($gateway->keyInfo('sk-test')['limit_remaining'])->toBe(7.5)
        ->and($gateway->models('sk-test')[0]['id'])->toBe('a/b');
});

it('throws a controlled exception on API failure', function (): void {
    Http::fake([
        'https://openrouter.ai/api/v1/chat/completions' => Http::response(['error' => ['message' => 'Invalid key']], 401),
    ]);

    app(OpenRouterGateway::class)->chat(new LlmRequest('openrouter/auto', [new LlmMessage('user', 'Hi')]), 'sk-bad');
})->throws(OpenRouterException::class, 'HTTP 401');
