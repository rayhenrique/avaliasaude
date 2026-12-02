<nav class="panel-nav" aria-label="Módulos do AvaliaSaúde">
    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
        <x-ui.icon name="home" /> Visão geral
    </a>
    @foreach (['Administração', 'Cadastros', 'Avaliação', 'Acompanhamento', 'Suporte'] as $group)
        @php($entries = array_filter($navigation, fn ($item) => $item[2] === $group))
        @if ($entries)
            <div class="panel-nav-group">
                <p>{{ $group }}</p>
                @foreach ($entries as $item => [$label, $icon])
                    <a href="{{ route('panel.module', ['section' => $item]) }}" @if (request()->route('section') === $item) aria-current="page" @endif>
                        <x-ui.icon :name="$icon" /> {{ $label }}
                    </a>
                @endforeach
            </div>
        @endif
    @endforeach
</nav>
