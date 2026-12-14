<?php

use App\Services\Criteria\CriteriaLinter;

it('flags vague Spanish criteria', function (): void {
    $result = app(CriteriaLinter::class)->lint('Estudiar Terraform', 'es');

    expect($result->isVague)->toBeTrue()
        ->and($result->locale)->toBe('es')
        ->and($result->issues)->not->toBeEmpty()
        ->and($result->suggestions)->not->toBeEmpty();
});

it('accepts a verifiable Spanish criterion', function (): void {
    $result = app(CriteriaLinter::class)->lint(
        'Desplegar una VPC, 2 subredes y 1 instancia con Terraform en un repo público con plan limpio y README antes del día 7.',
        'es',
    );

    expect($result->isVague)->toBeFalse()
        ->and($result->issues)->toBeEmpty();
});

it('detects English and flags vague criteria', function (): void {
    $result = app(CriteriaLinter::class)->lint('Study Kubernetes');

    expect($result->locale)->toBe('en')
        ->and($result->isVague)->toBeTrue();
});

it('accepts a verifiable English criterion', function (): void {
    $result = app(CriteriaLinter::class)->lint(
        'Publish a repo with a k3d cluster, 3 alert rules and a screenshot by day 10.',
    );

    expect($result->isVague)->toBeFalse()
        ->and($result->issues)->toBeEmpty();
});
