<section id="perfis" class="landing-section landing-roles">
    <div class="landing-container">
        <h2>Cada perfil vê exatamente o que precisa.</h2>
        <div class="roles-grid" data-reveal-group>
            @foreach ([
                ['users', 'Coordenadores', 'Cadastram e avaliam apenas os funcionários do próprio setor após aprovação.'],
                ['shield', 'Recursos Humanos', 'Aprovam coordenadores, criam perguntas por cargo e acompanham alertas.'],
                ['chart', 'Secretário e Subsecretário', 'Consultam indicadores, relatórios por unidade e o histórico das avaliações.'],
                ['book', 'Ajuda & Versões', 'Manual passo a passo integrado e avisos claros a cada atualização.'],
            ] as [$icon, $title, $description])
                <x-ui.card class="role-card" data-reveal>
                    <span class="ui-icon-tile"><x-ui.icon :name="$icon" /></span>
                    <h3>{{ $title }}</h3>
                    <p>{{ $description }}</p>
                </x-ui.card>
            @endforeach
        </div>
    </div>
</section>
