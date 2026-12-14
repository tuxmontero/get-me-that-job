<?php

use App\Services\Templates\TemplateRepository;
use App\Services\Templates\TemplateValidator;

it('loads and validates all shipped templates', function (): void {
    $templates = app(TemplateRepository::class)->all();

    expect($templates->keys()->all())->toContain('generic', 'sre-devops-platform')
        ->and($templates->get('generic')['phases'])->toHaveCount(5)
        ->and($templates->get('sre-devops-platform')['extends'])->toBe('generic');
});

it('includes bilingual skills, labs and rubrics in the SRE template', function (): void {
    $definition = app(TemplateRepository::class)->find('sre-devops-platform');

    expect($definition)->not->toBeNull()
        ->and($definition['skills'])->not->toBeEmpty()
        ->and($definition['labs'])->not->toBeEmpty()
        ->and($definition['rubrics'])->not->toBeEmpty()
        ->and($definition['skills'][0]['name'])->toHaveKeys(['es', 'en'])
        ->and($definition['labs'][0]['success_criterion'])->toHaveKeys(['es', 'en']);
});

it('rejects a template without both languages', function (): void {
    $errors = app(TemplateValidator::class)->validate([
        'slug' => 'broken',
        'name' => ['es' => 'Roto'],
        'role_family' => 'generic',
        'version' => 1,
        'phases' => [],
    ]);

    expect($errors)->not->toBeEmpty();
});
