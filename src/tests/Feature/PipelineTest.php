<?php

use App\Enums\ApplicationStatus;
use App\Enums\TargetStatus;
use App\Models\Application;
use App\Models\InterviewRound;
use App\Models\ProfileSuggestion;
use App\Models\Target;
use App\Models\User;
use App\Services\Pipeline\FollowUpAdvisor;
use App\Services\Pipeline\PipelineBoard;
use App\Services\Pipeline\TargetClosure;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('groups applications by status and moves them across the kanban', function (): void {
    $user = User::factory()->create();
    $target = Target::factory()->create(['user_id' => $user->id]);
    $applied = Application::query()->create([
        'target_id' => $target->id,
        'user_id' => $user->id,
        'status' => 'applied',
        'applied_on' => now()->subDays(10)->toDateString(),
    ]);
    $draft = Application::query()->create([
        'target_id' => $target->id,
        'user_id' => $user->id,
        'status' => 'draft',
    ]);
    InterviewRound::query()->create([
        'application_id' => $applied->id,
        'round_type' => 'technical',
        'scheduled_at' => now()->subDays(3),
    ]);

    $board = app(PipelineBoard::class);
    $columns = $board->columns($user);

    expect($columns['applied']['applications'])->toHaveCount(1)
        ->and($columns['draft']['applications'])->toHaveCount(1)
        ->and($columns['applied']['applications'][0]->rounds)->toHaveCount(1)
        ->and($board->summary($user))->toMatchArray(['total' => 2, 'active' => 1, 'interviews' => 1]);

    $board->move($draft, ApplicationStatus::Screening);

    expect($draft->refresh()->status)->toBe(ApplicationStatus::Screening)
        ->and($board->columns($user)['screening']['applications'])->toHaveCount(1);
});

it('suggests follow-ups after applications and interviews go stale', function (): void {
    $user = User::factory()->create();
    $target = Target::factory()->create(['user_id' => $user->id, 'company_name' => 'Beta Cloud']);
    $application = Application::query()->create([
        'target_id' => $target->id,
        'user_id' => $user->id,
        'status' => 'applied',
        'applied_on' => now()->subDays(10)->toDateString(),
    ]);
    InterviewRound::query()->create([
        'application_id' => $application->id,
        'round_type' => 'technical',
        'scheduled_at' => now()->subDays(4),
    ]);

    $advisor = app(FollowUpAdvisor::class);
    $suggestions = $advisor->suggestions($user, 'en');

    expect($suggestions)->toHaveCount(2)
        ->and($suggestions[0]['body'])->toContain('Beta')
        ->and($suggestions[1]['body'])->toContain('Beta');

    $advisor->markSent($suggestions[0]);
    $advisor->markSent($suggestions[1]);

    expect($advisor->suggestions($user, 'en'))->toBe([]);
});

it('closes a target with a retrospective and turns gaps into profile suggestions', function (): void {
    $user = User::factory()->create();
    $target = Target::factory()->create(['user_id' => $user->id]);

    app(TargetClosure::class)->close($target, TargetStatus::Rejected, [
        'what_worked' => 'Stories landed well',
        'what_failed' => 'System design depth',
        'gaps' => ['Ceph troubleshooting'],
        'lessons' => 'Practise storage scenarios',
    ]);

    $target->refresh();

    expect($target->status)->toBe(TargetStatus::Rejected)
        ->and($target->closed_at)->not->toBeNull()
        ->and($target->retrospective['gaps'])->toBe(['Ceph troubleshooting'])
        ->and(ProfileSuggestion::query()->where('kind', 'retrospective_gap')->count())->toBe(1);
});
