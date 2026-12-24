<?php

namespace App\Http\Middleware;

use App\Support\PanelSwitchFeedback;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberPanelAccess
{
    /**
     * Admin/member/PT share the same session guard.
     * Force-logout incompatible roles so the member login page is reachable.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasRole('member')) {
            auth()->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            PanelSwitchFeedback::flashMemberLoginRequired();

            return redirect()->guest(Filament::getLoginUrl() ?? url('/member/login'));
        }

        return $next($request);
    }
}
