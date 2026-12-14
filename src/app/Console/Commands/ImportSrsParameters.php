<?php

namespace App\Console\Commands;

use App\Models\Deck;
use App\Models\User;
use App\Services\Exams\SrsOptimizer;
use Illuminate\Console\Command;

class ImportSrsParameters extends Command
{
    protected $signature = 'gmtj:srs:import {user : User id or email} {--deck= : Optional deck id}';

    protected $description = 'Import optimized FSRS parameters from the optimizer bind mount';

    public function handle(SrsOptimizer $optimizer): int
    {
        $user = User::query()
            ->when(ctype_digit((string) $this->argument('user')), fn ($query) => $query->whereKey((int) $this->argument('user')), fn ($query) => $query->where('email', $this->argument('user')))
            ->first();

        if ($user === null) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $deckId = $this->option('deck') !== null ? (int) $this->option('deck') : null;

        if ($deckId !== null && Deck::query()->where('user_id', $user->id)->whereKey($deckId)->doesntExist()) {
            $this->error('Deck not found.');

            return self::FAILURE;
        }

        $set = $optimizer->import($user, $deckId);

        if ($set === null) {
            $this->error('No optimized parameters found. Run the optimizer profile first.');

            return self::FAILURE;
        }

        $this->info("Activated parameter set {$set->id} ({$set->reviews_used} reviews).");

        return self::SUCCESS;
    }
}
