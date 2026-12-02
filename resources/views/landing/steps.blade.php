<section id="como-funciona" class="landing-section landing-steps">
    <div class="landing-container">
        <h2>Do cadastro à avaliação em menos de 3 minutos.</h2>
        <ol class="steps-grid" data-reveal-group>
            @foreach ([
                ['shield', 'Solicite seu acesso', 'Faça o cadastro escolhendo seu setor e aguarde a aprovação da administração.'],
                ['users', 'Cadastre sua equipe pelo CPF', 'Informe o CPF, o nome e o cargo de cada funcionário do seu setor.'],
                ['phone', 'Avalie de 0 a 10 no celular', 'O sistema carrega as perguntas do cargo e calcula a média automaticamente.'],
            ] as [$icon, $title, $body])
                <li class="ui-card step-card" data-reveal>
                    <div class="flex items-center justify-between"><span class="ui-icon-tile"><x-ui.icon :name="$icon" /></span><span class="step-number" aria-hidden="true">0{{ $loop->iteration }}</span></div>
                    <h3>{{ $title }}</h3>
                    <p>{{ $body }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
