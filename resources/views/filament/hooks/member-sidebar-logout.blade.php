<div class="lbf-sidebar-logout">
    <form method="POST" action="{{ filament()->getLogoutUrl() }}">
        @csrf
        <button type="submit" class="lbf-sidebar-logout__btn">
            <x-filament::icon
                icon="heroicon-o-arrow-right-on-rectangle"
                class="lbf-sidebar-logout__icon"
            />
            <span>Keluar</span>
        </button>
    </form>
</div>
