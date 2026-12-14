<?php

namespace App\Services\Materials;

use Barryvdh\DomPDF\Facade\Pdf;

class PdfExporter
{
    public function render(string $markdown, string $title = ''): string
    {
        $html = '<!doctype html><html><head><meta charset="utf-8"><style>'
            .'body{font-family:"DejaVu Sans",sans-serif;font-size:11px;line-height:1.5;color:#111;}'
            .'h1{font-size:20px;margin:0 0 8px;}h2{font-size:15px;margin:14px 0 6px;}h3{font-size:12px;margin:10px 0 4px;}'
            .'pre{white-space:pre-wrap;font-family:"DejaVu Sans",sans-serif;margin:0;}'
            .'</style></head><body>'
            .($title !== '' ? '<h1>'.e($title).'</h1>' : '')
            .'<pre>'.e($markdown).'</pre></body></html>';

        return Pdf::loadHTML($html)->setPaper('a4')->output();
    }
}
