<?php

use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Models\BankQuestion;
use App\Services\Exams\ObjectiveGrader;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('grades multiple choice questions', function (): void {
    $question = BankQuestion::factory()->create([
        'type' => QuestionType::MultipleChoice,
        'difficulty' => Difficulty::Basic,
        'correct_answer' => ['correct' => [2]],
    ]);

    $grader = app(ObjectiveGrader::class);

    expect($grader->grade($question, 2)->isCorrect)->toBeTrue()
        ->and($grader->grade($question, '1')->isCorrect)->toBeFalse();
});

it('grades multi select questions exactly', function (): void {
    $question = BankQuestion::factory()->create([
        'type' => QuestionType::MultiSelect,
        'correct_answer' => ['correct' => [0, 2]],
    ]);

    $grader = app(ObjectiveGrader::class);

    expect($grader->grade($question, [2, 0])->isCorrect)->toBeTrue()
        ->and($grader->grade($question, [0])->isCorrect)->toBeFalse();
});

it('grades true or false questions', function (): void {
    $question = BankQuestion::factory()->create([
        'type' => QuestionType::TrueFalse,
        'correct_answer' => ['correct' => true],
    ]);

    $grader = app(ObjectiveGrader::class);

    expect($grader->grade($question, 'yes')->isCorrect)->toBeTrue()
        ->and($grader->grade($question, 'no')->isCorrect)->toBeFalse();
});

it('normalises commands and accepts variants', function (): void {
    $question = BankQuestion::factory()->create([
        'type' => QuestionType::Command,
        'correct_answer' => ['accepted' => ['kubectl get pods', 'kubectl get po']],
    ]);

    $grader = app(ObjectiveGrader::class);

    expect($grader->grade($question, '  KUBECTL   get pods ')->isCorrect)->toBeTrue()
        ->and($grader->grade($question, 'kubectl get po -A')->isCorrect)->toBeFalse();
});

it('grades ordering questions', function (): void {
    $question = BankQuestion::factory()->create([
        'type' => QuestionType::Ordering,
        'correct_answer' => ['correct' => [1, 2, 3]],
    ]);

    $grader = app(ObjectiveGrader::class);

    expect($grader->grade($question, [1, 2, 3])->isCorrect)->toBeTrue()
        ->and($grader->grade($question, [2, 1, 3])->isCorrect)->toBeFalse();
});

it('leaves open questions for rubric grading', function (): void {
    $question = BankQuestion::factory()->create(['type' => QuestionType::Open]);
    $grade = app(ObjectiveGrader::class)->grade($question, 'A long answer');

    expect($grade->graded)->toBeFalse()
        ->and($grade->isCorrect)->toBeNull()
        ->and($grade->score)->toBeNull();
});
