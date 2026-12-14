<?php

namespace App\Services\Questions;

use App\Models\Deck;

class FlashcardExporter
{
    public function toTsv(Deck $deck): string
    {
        $lines = ["front\tback\ttags"];

        foreach ($deck->cards()->where('status', 'active')->orderBy('id')->get() as $card) {
            $lines[] = implode("\t", [
                $this->clean((string) $card->front),
                $this->clean((string) $card->back),
                implode(' ', is_array($card->tags) ? $card->tags : []),
            ]);
        }

        return implode("\n", $lines)."\n";
    }

    protected function clean(string $value): string
    {
        return str_replace(["\t", "\r", "\n"], [' ', '', '<br>'], $value);
    }
}
