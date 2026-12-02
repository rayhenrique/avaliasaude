<header class="landing-nav" x-data="{ open: false }" @keydown.escape.window="if (open) { open = false; $refs.toggle.focus() }">
    <div class="landing-container landing-nav-inner">
        <div class="flex min-w-0 items-center gap-2">
            <x-ui.logo class="landing-brand" />
            @if ($latestRelease)
                <button type="button" class="landing-version" @click="$dispatch('release-preview')" aria-label="Novidades da versão {{ $latestRelease->version }}">{{ $latestRelease->version }}</button>
            @endif
        </div>
        <nav class="landing-desktop-nav" aria-label="Navegação principal">
            <a href="#como-funciona">Como Funciona</a>
            <a href="#faixas">Faixas de Nota</a>
            <a href="#perfis">Perfis</a>
        </nav>
        <div class="flex shrink-0 items-center gap-2">
            <a href="{{ route('register') }}" class="ui-btn ui-btn-secondary landing-register">Solicitar Cadastro de Coordenador</a>
            <a href="{{ route('login') }}" class="ui-btn ui-btn-primary">Entrar</a>
            <button type="button" class="ui-icon-button landing-menu-toggle" x-ref="toggle" @click="open = !open" :aria-expanded="open" aria-controls="landing-mobile-nav" aria-label="Menu de navegação">
                <x-ui.icon name="menu" />
            </button>
        </div>
    </div>
    <nav id="landing-mobile-nav" class="landing-mobile-nav landing-container" x-show="open" x-cloak aria-label="Navegação móvel">
        <a href="#como-funciona" @click="open = false">Como Funciona</a>
        <a href="#faixas" @click="open = false">Faixas de Nota</a>
        <a href="#perfis" @click="open = false">Perfis</a>
        <a href="{{ route('register') }}" class="text-brand">Solicitar Cadastro de Coordenador</a>
    </nav>
</header>
