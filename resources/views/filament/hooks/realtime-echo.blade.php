{{-- Echo (instant) + Livewire PanelRealtimeSync (poll) --}}
@auth
    @vite(['resources/js/app.js'])
    <div class="hidden" aria-hidden="true">
        @livewire(\App\Livewire\PanelRealtimeSync::class)
    </div>
    <script>
        window.filamentRealtimeUserId = @js(auth()->id());

        (function bootFilamentEcho(attempt) {
            attempt = attempt || 0;

            if (! window.Livewire) {
                if (attempt < 80) {
                    setTimeout(function () { bootFilamentEcho(attempt + 1); }, 200);
                }
                return;
            }

            if (window.__filamentEchoBound) {
                return;
            }

            function refreshListeningPages() {
                try {
                    window.Livewire.dispatch('filament-realtime-refresh');
                } catch (e) {}
            }

            function bindEcho(echoAttempt) {
                if (! window.Echo || ! window.filamentRealtimeUserId) {
                    if ((echoAttempt || 0) < 40) {
                        setTimeout(function () { bindEcho((echoAttempt || 0) + 1); }, 250);
                    }
                    return;
                }

                window.__filamentEchoBound = true;
                window.Echo.private('App.Models.User.' + window.filamentRealtimeUserId)
                    .listen('.database-notifications.sent', refreshListeningPages)
                    .notification(refreshListeningPages);
            }

            bindEcho(0);
        })(0);
    </script>
@endauth
