<section id="faixas" class="landing-section landing-simulator" x-data="scoreSimulator">
    <div class="landing-container simulator-grid">
        <div>
            <h2>Transparência total nas notas e alertas.</h2>
            <p class="mt-4 max-w-lg">Deslize a barra abaixo para ver como o sistema classifica automaticamente a média final de cada funcionário:</p>
            <div class="simulator-control">
                <label for="score-demo" class="font-semibold text-slate-900">Média da avaliação</label>
                <input id="score-demo" type="range" min="0" max="10" step="0.1" value="8.5" x-model.number="score" :aria-valuetext="formatted" class="score-range">
                <div class="flex justify-between text-sm tabular-nums"><span>0,00</span><span>10,00</span></div>
            </div>
        </div>
        <div class="score-card" data-tone="good" :data-tone="band.key" aria-live="polite" data-score-card>
            <div class="flex items-center justify-between gap-3">
                <span class="simulator-icon" aria-hidden="true" x-text="band.icon">✓</span>
                <span class="ui-badge" :class="'ui-badge-' + band.key" x-text="band.label">Bom Desempenho</span>
            </div>
            <p class="simulator-number tabular-nums" x-text="formatted">8,50</p>
            <p x-text="band.description">Desempenho consistente e dentro das metas do setor.</p>
        </div>
    </div>
</section>
