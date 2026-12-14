<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            $targets = DB::table('targets')
                ->where('user_id', $user->id)
                ->whereNotIn('status', ['on_hold', 'rejected', 'withdrawn', 'accepted'])
                ->orderBy('id')
                ->get();

            if ($targets->count() !== 1) {
                continue;
            }

            $target = $targets->first();

            if ($target->weekly_hours_allocation !== null) {
                continue;
            }

            $hours = $user->weekly_hours_available
                ?? DB::table('candidate_profiles')->where('user_id', $user->id)->value('weekly_hours_available')
                ?? $target->weekly_hours
                ?? 0;

            DB::table('targets')->where('id', $target->id)->update([
                'weekly_hours_allocation' => $hours,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Data backfill is intentionally not reversed.
    }
};
