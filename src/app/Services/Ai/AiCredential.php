<?php

namespace App\Services\Ai;

use App\Models\AiSetting;
use App\Models\User;

class AiCredential
{
    public function keyFor(User $user): ?string
    {
        $setting = AiSetting::query()->where('user_id', $user->id)->first();
        $key = $setting?->api_key;

        if (is_string($key) && trim($key) !== '') {
            return trim($key);
        }

        $fallback = config('gmtj.openrouter.api_key');

        return is_string($fallback) && trim($fallback) !== '' ? trim($fallback) : null;
    }

    public function configured(User $user): bool
    {
        return $this->keyFor($user) !== null;
    }
}
