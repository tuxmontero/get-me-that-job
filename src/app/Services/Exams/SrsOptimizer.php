<?php

namespace App\Services\Exams;

use App\Models\FsrsParameterSet;
use App\Models\ReviewLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use RuntimeException;

class SrsOptimizer
{
    /** @return int number of exported reviews */
    public function exportLogs(User $user, ?string $path = null): int
    {
        $path = $path ?? $this->path('review_logs.csv');
        $this->ensureDirectory(dirname($path));

        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Could not write the SRS export.');
        }

        fputcsv($handle, ['card_id', 'rating', 'reviewed_at', 'state_before', 'state_after', 'elapsed_days', 'scheduled_days', 'duration_ms']);

        $count = 0;
        ReviewLog::query()
            ->whereHas('card', fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('reviewed_at')
            ->chunkById(500, function ($logs) use ($handle, &$count): void {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->review_card_id,
                        $log->rating,
                        CarbonImmutable::parse($log->reviewed_at)->toIso8601String(),
                        $log->state_before,
                        $log->state_after,
                        $log->elapsed_days,
                        $log->scheduled_days,
                        $log->duration_ms,
                    ]);
                    $count++;
                }
            });

        fclose($handle);

        return $count;
    }

    /** @return array<string, mixed>|null */
    public function readParameters(?string $path = null): ?array
    {
        $path = $path ?? $this->path('parameters.json');

        if (! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function import(User $user, ?int $deckId = null, ?string $path = null): ?FsrsParameterSet
    {
        $data = $this->readParameters($path);

        if ($data === null || ! is_array($data['parameters'] ?? null)) {
            return null;
        }

        $parameters = array_values(array_map('floatval', $data['parameters']));

        if (count($parameters) !== 21) {
            throw new RuntimeException('The optimized parameter set must contain exactly 21 values.');
        }

        $previous = FsrsParameterSet::query()
            ->where('user_id', $user->id)
            ->when($deckId !== null, fn ($query) => $query->where('deck_id', $deckId), fn ($query) => $query->whereNull('deck_id'))
            ->where('active', true)
            ->first();

        FsrsParameterSet::query()
            ->where('user_id', $user->id)
            ->when($deckId !== null, fn ($query) => $query->where('deck_id', $deckId), fn ($query) => $query->whereNull('deck_id'))
            ->update(['active' => false]);

        return FsrsParameterSet::query()->create([
            'user_id' => $user->id,
            'deck_id' => $deckId,
            'parameters' => $parameters,
            'source' => 'optimized',
            'log_loss_before' => $data['log_loss_before'] ?? $previous?->log_loss_after,
            'log_loss_after' => $data['log_loss_after'] ?? null,
            'rmse_before' => $previous?->rmse_after,
            'rmse_after' => $data['rmse_after'] ?? null,
            'reviews_used' => (int) ($data['reviews_used'] ?? 0),
            'active' => true,
        ]);
    }

    public function activate(FsrsParameterSet $set): void
    {
        FsrsParameterSet::query()
            ->where('user_id', $set->user_id)
            ->when($set->deck_id !== null, fn ($query) => $query->where('deck_id', $set->deck_id), fn ($query) => $query->whereNull('deck_id'))
            ->update(['active' => false]);

        $set->update(['active' => true]);
    }

    public function path(string $file): string
    {
        return rtrim((string) config('gmtj.srs.path', storage_path('app/srs')), '/').'/'.$file;
    }

    protected function ensureDirectory(string $path): void
    {
        if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
            throw new RuntimeException("Could not create the SRS directory [{$path}].");
        }
    }
}
