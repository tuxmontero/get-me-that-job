<?php

namespace Database\Seeders;

use App\Enums\FlashcardType;
use App\Models\Deck;
use App\Models\ExamTopic;
use App\Models\Flashcard;
use App\Models\Skill;
use App\Models\User;
use App\Services\Exams\SeedGlossary;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FlashcardSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::query()->orderBy('id')->get() as $user) {
            foreach ($this->glossaries() as $key => $deck) {
                $topic = ExamTopic::query()->where('slug', 'skill.'.$key)->first();
                $skill = Skill::query()->where('slug', $key)->first();

                $record = Deck::query()->firstOrCreate(
                    ['user_id' => $user->id, 'name' => $deck['name']],
                    [
                        'description' => $deck['description'],
                        'exam_topic_id' => $topic?->id,
                        'skill_id' => $skill?->id,
                        'settings' => ['desired_retention' => 0.9, 'new_per_day' => 20, 'reviews_per_day' => 200, 'maximum_interval' => 36500],
                        'source' => 'seed',
                        'license' => 'CC BY 4.0',
                        'redistributable' => true,
                    ],
                );

                foreach ($deck['cards'] as [$term, $definition, $why]) {
                    $front = $term;
                    $hash = Str::slug($front);

                    Flashcard::query()->firstOrCreate(
                        ['deck_id' => $record->id, 'front' => $front, 'cloze_key' => null],
                        [
                            'type' => FlashcardType::Term,
                            'back' => $definition,
                            'extra' => $why,
                            'language' => 'en',
                            'origin' => 'seed',
                            'status' => 'active',
                            'tags' => [Str::slug($key)],
                        ],
                    );
                }
            }
        }
    }

    /** @return array<string, array<string, mixed>> */
    protected function glossaries(): array
    {
        return app(SeedGlossary::class)->all();
    }
}
