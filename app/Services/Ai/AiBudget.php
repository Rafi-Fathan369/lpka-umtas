<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Cache;

class AiBudget
{
    public function reserve(string $scope): bool
    {
        return Cache::lock('ai-budget-reservation', 5)->block(1, function () use ($scope): bool {
            $date = now()->toDateString();
            $global = 'ai-budget:'.$date;
            $actor = $global.':'.hash_hmac('sha256', $scope, (string) config('app.key'));
            $globalCount = (int) Cache::get($global, 0);
            $actorCount = (int) Cache::get($actor, 0);
            $actorLimit = str_starts_with($scope, 'user:') ? AiLimits::get('account_daily_calls', 20, 100) : AiLimits::get('public_daily_calls', 10, 30);
            if ($globalCount >= AiLimits::get('daily_calls', 200, 10000) || $actorCount >= $actorLimit) {
                return false;
            }
            Cache::put($global, $globalCount + 1, now()->addDay());
            Cache::put($actor, $actorCount + 1, now()->addDay());

            return true;
        });
    }
}
