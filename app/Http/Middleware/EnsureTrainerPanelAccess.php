<?php

namespace App\Http\Middleware;

use App\Support\PanelSwitchFeedback;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTrainerPanelAccess
{
    /**
     * Admin/member/PT share the same session guard.
     * Force-logout incompatible roles so the PT login page is reachable.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (! $user->hasRole('trainer') || ! $user->trainer?->is_active)) {
            auth()->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            PanelSwitchFeedback::flashTrainerLoginRequired();

            return redirect()->guest(Filament::getLoginUrl() ?? url('/pt/login'));
        }

        return $next($request);
    }
}
