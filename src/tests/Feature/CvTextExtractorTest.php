<?php

use App\Services\Cv\CvTextExtractor;

it('extracts markdown and text files', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'cv').'.md';
    file_put_contents($path, "# CV\n\nLinux and Terraform.");

    expect(app(CvTextExtractor::class)->extract($path))->toContain('Linux and Terraform');

    unlink($path);
});

it('extracts text from a docx file', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'cv').'.docx';
    $archive = new ZipArchive;
    $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $archive->addFromString('word/document.xml', '<w:document><w:body><w:p><w:r><w:t>Kubernetes SRE CV</w:t></w:r></w:p></w:body></w:document>');
    $archive->close();

    expect(app(CvTextExtractor::class)->extract($path))->toContain('Kubernetes SRE CV');

    unlink($path);
});

it('rejects an unsupported format', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'cv').'.exe';
    file_put_contents($path, 'not a cv');

    expect(fn () => app(CvTextExtractor::class)->extract($path))
        ->toThrow(RuntimeException::class);

    unlink($path);
});
