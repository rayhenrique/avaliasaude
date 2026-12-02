<section class="landing-cta">
    <div class="landing-container">
        <h2>Pronto para iniciar o ciclo avaliativo?</h2>
        <div class="landing-actions">
            <a href="{{ route('login') }}" class="ui-btn ui-btn-white">Entrar no Sistema <x-ui.icon name="arrow" /></a>
            <a href="{{ route('register') }}" class="ui-btn ui-btn-inverse">Solicitar Cadastro de Coordenador</a>
        </div>
    </div>
</section>
<footer class="landing-footer">
    <div class="landing-container">
        <x-ui.logo />
        <p>Secretaria Municipal de Saúde</p>
        @if ($latestRelease)
            <a href="https://github.com/rayhenrique/avaliasaude/releases" class="ui-btn ui-btn-ghost">Novidades da versão {{ $latestRelease->version }}</a>
        @endif
    </div>
</footer>
