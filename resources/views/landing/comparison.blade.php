<section class="landing-section landing-comparison">
    <div class="landing-container">
        <h2>Adeus aos 18 links soltos no WhatsApp.</h2>
        <div class="comparison-grid" data-reveal-group>
            <x-ui.card class="comparison-card comparison-before" data-reveal>
                <span class="ui-icon-tile"><x-ui.icon name="list" /></span>
                <h3>Antes</h3>
                <ul>
                    @foreach (['Formulários separados', 'Risco de preencher o formulário errado', 'Soma manual em planilhas', 'Dificuldade de acompanhar o histórico'] as $item)
                        <li><span aria-hidden="true">—</span>{{ $item }}</li>
                    @endforeach
                </ul>
            </x-ui.card>
            <x-ui.card class="comparison-card comparison-after" data-reveal>
                <span class="ui-icon-tile"><x-ui.icon name="checklist" /></span>
                <h3>Agora, com AvaliaSaúde</h3>
                <ul>
                    @foreach (['Cadastro único por CPF', 'Perguntas automáticas por cargo e setor', 'Média calculada automaticamente', 'Relatórios por ciclo'] as $item)
                        <li><x-ui.icon name="check" />{{ $item }}</li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>
    </div>
</section>
