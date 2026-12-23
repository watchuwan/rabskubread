<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->hasHeader('X-Livewire')) {
            $todayKey = 'visitor_tracked_' . now()->format('Y-m-d');
            if (!session()->has($todayKey)) {
                $this->incrementVisitorStats();
                session()->put($todayKey, true);
            }
        }

        return $next($request);
    }

    private function incrementVisitorStats(): void
    {
        $this->bump('visitors_today', now()->endOfDay());
        $this->bump('visitors_week', now()->next('Monday')->startOfDay());
        $this->bump('visitors_month', now()->addMonth()->startOfMonth());
        $this->bump('visitors_total', null);
    }

    /**
     * Atomic counter: add() creates the key with its expiry only if missing,
     * increment() is atomic in the cache store (no lost updates under load).
     */
    private function bump(string $key, ?\DateTimeInterface $expiresAt): void
    {
        $expiresAt ? Cache::add($key, 0, $expiresAt) : Cache::add($key, 0);
        Cache::increment($key);
    }
}
