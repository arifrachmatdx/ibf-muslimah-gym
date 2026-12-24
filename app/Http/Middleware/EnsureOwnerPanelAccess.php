<?php

namespace App\Http\Middleware;

use App\Support\PanelSwitchFeedback;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerPanelAccess
{
    /**
     * Admin/member/PT/owner share the same session guard.
     * Force-logout incompatible roles so the owner login page is reachable.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasRole('owner')) {
            auth()->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            PanelSwitchFeedback::flashOwnerLoginRequired();

            return redirect()->guest(Filament::getLoginUrl() ?? url('/owner/login'));
        }

        return $next($request);
    }
}
