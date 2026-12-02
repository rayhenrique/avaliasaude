<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $viewer = request()->user();
    $navigation = \App\View\PanelNavigation::modules($viewer);
    $profile = match ($viewer->role) {
        \App\Enums\UserRole::Superadmin => 'Superadmin',
        \App\Enums\UserRole::Rh => 'Recursos Humanos',
        \App\Enums\UserRole::Secretario => 'Secretário',
        \App\Enums\UserRole::Subsecretario => 'Subsecretário',
        \App\Enums\UserRole::Coordenador => 'Coordenador',
    };
@endphp
<body class="panel-body" x-data>
    <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
    <div class="panel-shell">
        <aside class="panel-aside" aria-label="Menu do sistema">
            <x-ui.logo :href="route('dashboard')" />
            @include('panel.navigation')
        </aside>
        <div class="panel-workspace">
            <header class="panel-header">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" class="ui-icon-button panel-menu-control" aria-label="Abrir menu" aria-haspopup="dialog" @click="$refs.mobileNavigation.showModal()">
                        <x-ui.icon name="menu" />
                    </button>
                    <span class="panel-header-current">@yield('title')</span>
                </div>
                <div class="panel-user">
                    @if ($latestRelease)
                        <a class="ui-badge ui-badge-good panel-current-version" href="{{ route('panel.module', ['section' => 'versoes']) }}" aria-label="Versão atual {{ $latestRelease->version }}">{{ $latestRelease->version }}</a>
                    @endif
                    <span class="panel-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($viewer->name, 0, 1)) }}</span>
                    <div class="panel-user-name"><strong>{{ $viewer->name }}</strong><small>{{ $profile }}</small></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="ui-icon-button" aria-label="Sair" title="Sair"><x-ui.icon name="logout" /></button>
                    </form>
                </div>
            </header>
            <main id="conteudo" class="panel-content">
                @if (session('status'))<p class="ui-alert ui-alert-success" role="status">{{ session('status') }}</p>@endif
                @yield('content')
            </main>
        </div>
    </div>
    <x-ui.dialog title="Menu do sistema" heading-id="panel-mobile-title" reference="mobileNavigation" class="panel-mobile-drawer">
        <div class="my-3 border-b border-line pb-3">
            <x-ui.logo :href="route('dashboard')" />
            <p class="break-words text-sm font-semibold text-slate-900">{{ $viewer->name }}</p>
            <p class="text-sm">{{ $profile }}</p>
        </div>
        @include('panel.navigation')
    </x-ui.dialog>
    @if ($unreadRelease)
        <x-ui.release-notice :release="$unreadRelease" />
    @endif
</body>
</html>
