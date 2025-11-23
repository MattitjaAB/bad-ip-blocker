<?php

namespace Mattitja\BadIpBlocker\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class CheckBadIps
{
    protected string $source = 'https://bad-ip.mattitja.cloud/api/json';

    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        $ips = $this->getCachedIps();
        $ipsFlipped = array_flip($ips);

        if (isset($ipsFlipped[$ip])) {
            return response('Blocked.', 418);
        }

        return $next($request);
    }

    protected function getCachedIps(): array
    {
        return Cache::remember('bad-ip-blocker', 60 * 60, function () {
            return $this->fetchIpsFromApi();
        });
    }

    protected function fetchIpsFromApi(): array
    {
        try {
            $response = Http::get($this->source);

            if ($response->ok()) {
                $data = $response->json();

                if (is_array($data) && isset($data['ips']) && is_array($data['ips'])) {
                    return $data['ips'];
                }
            }
        } catch (\Throwable $e) {
        }

        return [];
    }
}
