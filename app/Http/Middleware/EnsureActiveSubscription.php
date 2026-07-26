<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $subscription = $user->subscription('default');
        $hasAccess = $user->subscribed('default') || ($subscription && $subscription->onGracePeriod());

        if ($hasAccess) {
            return $next($request);
        }

        return redirect()
            ->route('billing.index')
            ->with('error', 'Your subscription is inactive or expired. Please subscribe to continue.');
    }
}
