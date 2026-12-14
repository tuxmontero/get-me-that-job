<?php

use App\Services\Ai\JsonPayload;
use App\Services\Ai\JsonSchemaValidator;

it('validates a valid object and reports nested errors', function (): void {
    $schema = [
        'type' => 'object',
        'required' => ['name', 'items'],
        'additionalProperties' => false,
        'properties' => [
            'name' => ['type' => 'string'],
            'items' => ['type' => 'array', 'items' => ['type' => 'object', 'required' => ['level'], 'properties' => ['level' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 4]]]],
        ],
    ];

    $validator = app(JsonSchemaValidator::class);

    expect($validator->validate(['name' => 'Linux', 'items' => [['level' => 3]]], $schema))->toBe([])
        ->and($validator->validate(['name' => 'Linux', 'items' => [['level' => 9]]], $schema))->not->toBeEmpty()
        ->and($validator->validate(['name' => 'Linux', 'items' => [], 'extra' => true], $schema))->not->toBeEmpty()
        ->and($validator->validate(['items' => []], $schema))->toContain('$.name is required.');
});

it('extracts JSON from markdown fences', function (): void {
    expect(app(JsonPayload::class)->decode("Here:\n```json\n{\"ok\":true}\n```"))->toBe(['ok' => true]);
});
