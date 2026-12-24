@php
    $isLoggedMember = auth()->check() && auth()->user()->hasRole('member');

    $items = [
        ['route' => 'home', 'label' => 'Beranda'],
        ['route' => 'about', 'label' => 'Tentang'],
        ['route' => 'schedule', 'label' => 'Jadwal'],
        $isLoggedMember
            ? ['url' => route('filament.member.pages.change-package'), 'label' => 'Kelola Paket', 'active' => request()->is('member/change-package')]
            : ['route' => 'register.index', 'label' => 'Daftar'],
        ['route' => 'trainer', 'label' => 'Pelatih'],
        ['route' => 'contact', 'label' => 'Kontak'],
    ];
@endphp
@foreach ($items as $item)
    @php
        if (isset($item['url'])) {
            $href = $item['url'];
            $isActive = (bool) ($item['active'] ?? false);
        } else {
            $href = route($item['route']);
            $isActive = request()->routeIs($item['route']);
            if ($item['route'] === 'register.index') {
                $isActive = $isActive || request()->routeIs('register.*');
            }
            // Di halaman yang sama: scroll halus ke atas / section, tanpa reload.
            if ($item['route'] === 'home' && request()->routeIs('home')) {
                $href = '#top';
            }
        }
    @endphp
    <li class="{{ ($navStyle ?? 'menu') === 'footer' ? 'nav-item' : 'menu-item' }}{{ $isActive ? ' active' : '' }}">
        <a href="{{ $href }}" class="nav-link">{{ $item['label'] }}</a>
    </li>
@endforeach
