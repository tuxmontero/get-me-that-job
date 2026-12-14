<?php

namespace App\Services\Ai;

class JsonPayload
{
    /** @return array<string, mixed>|null */
    public function decode(string $content): ?array
    {
        $content = trim($content);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (preg_match('/```(?:json)?\s*(.*?)\s*```/isu', $content, $matches) === 1) {
            $content = $matches[1];
        } else {
            $content = preg_replace('/^```(?:json)?\s*/i', '', $content) ?? $content;
            $content = preg_replace('/\s*```\s*$/', '', $content) ?? $content;
        }

        $firstBrace = strpos($content, '{');
        $firstBracket = strpos($content, '[');

        if ($firstBrace === false && $firstBracket === false) {
            return null;
        }

        if ($firstBracket === false || ($firstBrace !== false && $firstBrace < $firstBracket)) {
            $start = $firstBrace;
            $end = strrpos($content, '}');
        } else {
            $start = $firstBracket;
            $end = strrpos($content, ']');
        }

        if ($end === false) {
            return null;
        }

        if ($end < $start) {
            return null;
        }

        $decoded = json_decode(substr($content, $start, $end - $start + 1), true);

        return is_array($decoded) ? $decoded : null;
    }
}
