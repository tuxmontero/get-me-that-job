<?php

namespace Database\Seeders;

use App\Enums\AnswerOrigin;
use App\Enums\QuestionStatus;
use App\Models\BankQuestion;
use App\Models\ExamTopic;
use App\Models\QuestionSource;
use App\Services\Questions\ChassingMarkdownAdapter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ExternalQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $source = QuestionSource::query()->firstOrCreate(
            ['slug' => 'chassing-linux-sysadmin-interview-questions'],
            [
                'name' => 'chassing/linux-sysadmin-interview-questions',
                'url' => 'https://github.com/chassing/linux-sysadmin-interview-questions',
                'license' => 'Unlicense',
                'license_url' => 'https://unlicense.org/',
                'attribution_text' => 'Questions by the chassing contributors. Unlicense / public domain.',
                'redistributable' => true,
                'allows_derivatives' => true,
                'enabled' => true,
            ],
        );

        $path = base_path('../resources/question-banks/chassing-linux-sysadmin-interview-questions.md');

        if (! is_file($path)) {
            return;
        }

        $items = app(ChassingMarkdownAdapter::class)->parse(file($path, FILE_IGNORE_NEW_LINES) ?: []);
        $count = 0;

        foreach ($items as $item) {
            $hash = hash('sha256', Str::lower('en|'.$item['prompt'].'|chassing'));

            if (BankQuestion::query()->where('content_hash', $hash)->exists()) {
                continue;
            }

            $topic = ExamTopic::query()->firstOrCreate(
                ['slug' => $item['topic']],
                [
                    'name' => ['es' => Str::headline(str_replace('skill.', '', $item['topic'])), 'en' => Str::headline(str_replace('skill.', '', $item['topic']))],
                    'description' => ['es' => 'Tema importado de una fuente con licencia permisiva.', 'en' => 'Topic imported from a permissively licensed source.'],
                ],
            );

            $question = BankQuestion::query()->create([
                'question_source_id' => $source->id,
                'difficulty' => $item['difficulty'],
                'type' => $item['type'],
                'language' => $item['language'],
                'prompt' => $item['prompt'],
                'reference_answer' => null,
                'key_points' => [],
                'answer_origin' => AnswerOrigin::None,
                'status' => QuestionStatus::Active,
                'content_hash' => $hash,
            ]);

            $question->topics()->attach($topic->id);
            $count++;
        }

        $this->command?->info("External questions imported: {$count}");
    }
}
