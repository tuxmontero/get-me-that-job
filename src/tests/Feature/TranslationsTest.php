<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

function translationKeys(string $path): array
{
    $keys = [];

    foreach (File::allFiles($path) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $translations = require $file->getPathname();

        if (! is_array($translations)) {
            continue;
        }

        $keys = array_merge($keys, array_keys(Arr::dot($translations)));
    }

    sort($keys);

    return $keys;
}

function jsonTranslationKeys(string $path): array
{
    $translations = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

    $keys = array_keys(Arr::dot($translations));
    sort($keys);

    return $keys;
}

it('keeps Spanish and English application translations in sync', function (): void {
    expect(translationKeys(lang_path('es')))->toBe(translationKeys(lang_path('en')));
});

it('keeps Spanish and English JSON translations in sync', function (): void {
    expect(jsonTranslationKeys(lang_path('es.json')))
        ->toBe(jsonTranslationKeys(lang_path('en.json')));
});

it('keeps Spanish and English Filament translations in sync', function (): void {
    $packages = File::directories(lang_path('vendor'));

    expect($packages)->not->toBeEmpty();

    foreach ($packages as $package) {
        expect(translationKeys($package.'/es'))->toBe(translationKeys($package.'/en'));
    }
});

