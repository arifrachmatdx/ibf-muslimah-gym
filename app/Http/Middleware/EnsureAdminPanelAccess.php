<?php

namespace App\Http\Middleware;

use App\Support\PanelSwitchFeedback;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPanelAccess
{
    /**
     * Admin/member/PT share the same session guard.
     * Force-logout incompatible roles so the admin login page is reachable.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasAnyRole(['super_admin', 'panel_user'])) {
            auth()->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            PanelSwitchFeedback::flashAdminLoginRequired();

            return redirect()->guest(Filament::getLoginUrl() ?? url('/admin/login'));
        }

        return $next($request);
    }
}
