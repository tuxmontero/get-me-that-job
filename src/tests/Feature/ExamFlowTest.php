<?php

use App\Filament\Pages\Exams;
use App\Models\BankQuestion;
use App\Models\ExamSession;
use App\Models\ExamTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('creates a fixed exam session with active questions', function (): void {
    $user = User::factory()->create();
    $topic = ExamTopic::factory()->create();
    $question = BankQuestion::factory()->create(['type' => 'multiple_choice', 'difficulty' => 2]);
    $question->topics()->attach($topic);
    $this->actingAs($user);

    Livewire::test(Exams::class)
        ->fillForm([
            'topics' => [$topic->id],
            'mode' => 'fixed',
            'question_count' => 1,
            'difficulty_min' => 1,
            'difficulty_max' => 4,
            'time_limit_minutes' => 10,
            'language' => 'es',
        ])
        ->call('startExam')
        ->assertHasNoFormErrors();

    $session = ExamSession::query()->firstOrFail();

    expect($session->user_id)->toBe($user->id)
        ->and($session->answers()->count())->toBe(1)
        ->and($session->answers()->first()?->bank_question_id)->toBe($question->id);
});
