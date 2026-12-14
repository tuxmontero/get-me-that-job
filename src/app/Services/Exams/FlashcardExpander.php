<?php

namespace App\Services\Exams;

use App\Enums\FlashcardType;
use App\Models\Flashcard;

class FlashcardExpander
{
    /** @return array<int, Flashcard> */
    public function expand(Flashcard $card): array
    {
        if ($card->type === FlashcardType::BasicReversed) {
            $reversed = Flashcard::query()->firstOrCreate(
                ['parent_flashcard_id' => $card->id, 'cloze_key' => 'reversed'],
                [
                    'deck_id' => $card->deck_id,
                    'type' => FlashcardType::BasicReversed,
                    'front' => $card->back,
                    'back' => $card->front,
                    'extra' => $card->extra,
                    'media' => $card->media,
                    'tags' => $card->tags,
                    'language' => $card->language,
                    'origin' => $card->origin,
                    'status' => $card->status,
                ],
            );

            return [$reversed];
        }

        if ($card->type === FlashcardType::Cloze) {
            $created = [];

            if (preg_match_all('/\{\{c(\d+)::(.*?)\}\}/s', $card->front, $matches, PREG_SET_ORDER) !== false) {
                foreach ($matches as $match) {
                    $key = 'c'.$match[1];
                    $answer = strip_tags($match[2]);
                    $front = preg_replace('/\{\{c\d+::(.*?)\}\}/s', '[...]', $card->front) ?? $card->front;

                    $created[] = Flashcard::query()->firstOrCreate(
                        ['parent_flashcard_id' => $card->id, 'cloze_key' => $key],
                        [
                            'deck_id' => $card->deck_id,
                            'type' => FlashcardType::Cloze,
                            'front' => $front,
                            'back' => $answer,
                            'extra' => $card->extra,
                            'media' => $card->media,
                            'tags' => $card->tags,
                            'language' => $card->language,
                            'origin' => $card->origin,
                            'status' => $card->status,
                        ],
                    );
                }
            }

            return $created;
        }

        return [];
    }
}
