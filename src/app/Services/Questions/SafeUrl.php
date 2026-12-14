<?php

namespace App\Services\Questions;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class SafeUrl
{
    public function assertSafe(string $url): void
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            throw new InvalidArgumentException('Invalid URL.');
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new InvalidArgumentException('Only http and https URLs are allowed.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('URLs with credentials are not allowed.');
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if ($host === '' || in_array($host, ['localhost', 'localhost.localdomain'], true)) {
            throw new InvalidArgumentException('Local hosts are not allowed.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) !== false
            ? [$host]
            : (gethostbynamel($host) ?: []);

        if ($ips === []) {
            throw new InvalidArgumentException('The URL host cannot be resolved.');
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException('Private, loopback, link-local and metadata addresses are not allowed.');
            }
        }

        if (str_contains($host, '169.254.169.254')) {
            throw new InvalidArgumentException('Cloud metadata addresses are not allowed.');
        }
    }

    public function fetch(string $url, int $maxBytes = 2_000_000): string
    {
        $this->assertSafe($url);

        $response = Http::withOptions(['allow_redirects' => false])
            ->timeout(20)
            ->withHeaders(['User-Agent' => 'GetMeThatJob/1.0'])
            ->get($url);

        if ($response->redirect()) {
            $location = (string) $response->header('Location');

            if ($location === '') {
                throw new InvalidArgumentException('Redirect without a target.');
            }

            $this->assertSafe($location);

            return $this->fetch($location, $maxBytes);
        }

        if (! $response->successful()) {
            throw new InvalidArgumentException('The URL returned HTTP '.$response->status().'.');
        }

        if (strlen($response->body()) > $maxBytes) {
            throw new InvalidArgumentException('The remote content is too large.');
        }

        return $response->body();
    }
}
