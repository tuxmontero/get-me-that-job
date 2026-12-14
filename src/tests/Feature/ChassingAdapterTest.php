<?php

use App\Services\Questions\ChassingMarkdownAdapter;

it('parses questions, sections and difficulty from the chassing markdown', function (): void {
    $lines = [
        "#### [[⬆]](#toc) <a name='simple'>Simple Linux Questions:</a>",
        '* How to list all files in a directory?',
        "#### [[⬆]](#toc) <a name='hard'>Hard Linux Questions:</a>",
        '* What happens during a kernel panic?',
    ];

    $items = app(ChassingMarkdownAdapter::class)->parse($lines);

    expect($items)->toHaveCount(2)
        ->and($items[0]['difficulty'])->toBe(1)
        ->and($items[1]['difficulty'])->toBe(3)
        ->and($items[0]['language'])->toBe('en')
        ->and($items[0]['topic'])->toBe('skill.linux');
});
