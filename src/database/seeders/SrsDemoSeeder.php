<?php

namespace Database\Seeders;

use App\Enums\ReviewRating;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\User;
use App\Services\Exams\CardReviewService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class SrsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $ratings = [ReviewRating::Good, ReviewRating::Good, ReviewRating::Easy, ReviewRating::Hard, ReviewRating::Good, ReviewRating::Again];

        foreach (User::query()->orderBy('id')->get() as $user) {
            $service = app(CardReviewService::class);

            foreach (Deck::query()->where('user_id', $user->id)->with('cards')->get() as $deck) {
                foreach ($deck->cards as $index => $card) {
                    /** @var Flashcard $card */
                    $reviewCard = $service->cardFor($user, $card);
                    $at = CarbonImmutable::now()->subDays(60)->addMinutes($index % 120);

                    for ($step = 0; $step < 5; $step++) {
                        if ($at->isAfter(CarbonImmutable::now())) {
                            break;
                        }

                        $rating = $ratings[($index + $step) % count($ratings)];
                        $reviewCard = $service->review($reviewCard, $rating, $at, durationMs: 4000 + ($index * 37) % 9000);
                        $at = CarbonImmutable::parse($reviewCard->due_at);
                    }
                }
            }
        }
    }
}
