<?php

namespace App\Services\Cv;

use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

class CvTextExtractor
{
    public function extract(string $absolutePath): string
    {
        if (! is_file($absolutePath)) {
            throw new RuntimeException("CV file not found: {$absolutePath}");
        }

        $extension = mb_strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        $text = match ($extension) {
            'md', 'markdown', 'txt' => (string) file_get_contents($absolutePath),
            'pdf' => $this->extractPdf($absolutePath),
            'docx' => $this->extractDocx($absolutePath),
            default => throw new RuntimeException("Unsupported CV format [{$extension}]."),
        };

        return $this->normalise($text);
    }

    protected function extractPdf(string $path): string
    {
        $process = new Process(['pdftotext', '-layout', $path, '-']);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('pdftotext failed: '.$process->getErrorOutput());
        }

        return $process->getOutput();
    }

    protected function extractDocx(string $path): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The zip extension is required to read DOCX files.');
        }

        $archive = new ZipArchive;

        if ($archive->open($path) !== true) {
            throw new RuntimeException('Could not open the DOCX archive.');
        }

        $xml = $archive->getFromName('word/document.xml');
        $archive->close();

        if (! is_string($xml)) {
            throw new RuntimeException('The DOCX archive has no word/document.xml.');
        }

        $xml = str_replace(['</w:p>', '</w:tab>', '<w:br/>'], ["\n", "\t", "\n"], $xml);
        $text = strip_tags($xml);

        return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    protected function normalise(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }
}
