<?php

use App\Models\Application;
use App\Models\InterviewRound;
use App\Models\Target;
use App\Models\User;
use App\Notifications\ReminderNotification;
use App\Services\Notifications\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('dispatches database and ntfy reminders once', function (): void {
    Cache::flush();
    Http::fake();
    $user = User::factory()->create([
        'timezone' => 'UTC',
        'notify_email' => false,
        'notify_ntfy' => true,
        'ntfy_topic' => 'gmtj-test',
    ]);
    $target = Target::factory()->create([
        'user_id' => $user->id,
        'application_deadline' => now()->addDays(2)->toDateString(),
    ]);
    $application = Application::query()->create([
        'target_id' => $target->id,
        'user_id' => $user->id,
        'status' => 'applied',
        'applied_on' => now()->toDateString(),
    ]);
    InterviewRound::query()->create([
        'application_id' => $application->id,
        'round_type' => 'technical',
        'scheduled_at' => now()->addDay(),
    ]);

    $service = app(ReminderService::class);
    $count = $service->dispatch($user);

    expect($count)->toBeGreaterThanOrEqual(2)
        ->and($user->notifications()->count())->toBe($count);

    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'ntfy.sh/gmtj-test'));

    expect($service->dispatch($user))->toBe(0);
});

it('sends email only when the channel is enabled', function (): void {
    Cache::flush();
    Http::fake();
    Notification::fake();
    $user = User::factory()->create(['notify_email' => true, 'notify_ntfy' => false, 'timezone' => 'UTC']);
    Target::factory()->create(['user_id' => $user->id]);

    app(ReminderService::class)->dispatch($user);

    Notification::assertSentTo($user, ReminderNotification::class);
    Http::assertNothingSent();
});
