<?php

use App\Models\Target;
use App\Services\Materials\PdfExporter;
use App\Services\Reports\ReportGenerator;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('generates every report in Spanish and English', function (): void {
    $this->seed(DemoSeeder::class);
    $target = Target::query()->firstOrFail();
    $generator = app(ReportGenerator::class);

    foreach (ReportGenerator::TYPES as $type) {
        $spanish = $generator->generate($target, $type, 'es');
        $english = $generator->generate($target, $type, 'en');

        expect($spanish['markdown'])->toContain('#')
            ->and($english['markdown'])->toContain('#')
            ->and($spanish['markdown'])->not->toBe($english['markdown']);
    }

    $company = $generator->generate($target, 'company', 'en');
    expect($company['markdown'])->toContain('Northwind Reliability')
        ->and($company['markdown'])->toContain('Confirmed findings');

    $weekly = $generator->generate($target, 'weekly', 'en');
    expect($weekly['markdown'])->toContain('Weekly report');
});

it('exports a report as PDF', function (): void {
    $this->seed(DemoSeeder::class);
    $target = Target::query()->firstOrFail();
    $report = app(ReportGenerator::class)->generate($target, 'company', 'en');

    expect(app(PdfExporter::class)->render($report['markdown'], $report['title']))->toStartWith('%PDF');
});
