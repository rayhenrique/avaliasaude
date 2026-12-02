<section class="landing-hero">
    <div class="landing-container hero-grid">
        <div class="hero-copy">
            <p class="hero-eyebrow" data-hero><span></span>Secretaria Municipal de Saúde <span class="hero-eyebrow-divider">·</span> Gestão de Desempenho</p>
            <h1 data-hero>Avaliação de desempenho simples, justa e <em>no bolso do coordenador.</em></h1>
            <p class="hero-description" data-hero>Substitua formulários soltos por um fluxo único identificado por CPF, com perguntas automáticas por cargo e alertas claros em tempo real.</p>
            <div class="landing-actions" data-hero>
                <a href="{{ route('login') }}" class="ui-btn ui-btn-primary">Entrar no Sistema <x-ui.icon name="arrow" /></a>
                <a href="{{ route('register') }}" class="ui-btn ui-btn-secondary">Sou Coordenador — Solicitar Cadastro</a>
            </div>
        </div>
        <figure class="hero-visual" data-hero aria-label="Exemplo ilustrativo de avaliação no celular">
            <div class="hero-grid-lines" aria-hidden="true"></div>
            <div class="phone-shell">
                <div class="phone-screen">
                    <div class="phone-top"><span class="grid size-8 place-items-center rounded-lg bg-brand text-white"><x-ui.icon name="pulse" /></span><span>Avaliação de desempenho</span></div>
                    <div class="phone-person">
                        <span class="phone-avatar"><x-ui.icon name="users" /></span>
                        <div><strong>Funcionário ilustrativo</strong><small>Técnico em Enfermagem</small></div>
                    </div>
                    <div class="phone-scale"><span>Critérios avaliados</span><span>Notas de 0 a 10</span></div>
                    @foreach ([['Organização do trabalho', 9], ['Qualidade do atendimento', 10], ['Colaboração com a equipe', 9], ['Cumprimento das rotinas', 9], ['Comunicação', 9]] as [$criterion, $score])
                        <div class="phone-question"><span>{{ $criterion }}</span><strong class="tabular-nums">{{ $score }}</strong></div>
                    @endforeach
                    <div class="phone-result">
                        <span><small>Média calculada</small><strong class="tabular-nums">9,20</strong></span>
                        <span class="ui-badge ui-badge-highlight"><x-ui.icon name="sparkles" class="size-3.5" /> Destaque</span>
                    </div>
                </div>
            </div>
            <figcaption>Prévia ilustrativa da avaliação</figcaption>
        </figure>
    </div>
</section>
