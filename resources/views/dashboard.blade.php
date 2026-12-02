@extends('layouts.app')

@section('title', 'Visão geral')

@section('content')
    <div class="panel-page-heading">
        <div><h1>Painel de desempenho</h1><p>Acompanhe as avaliações, os alertas e a conclusão dos ciclos.</p></div>
        <a class="ui-btn ui-btn-secondary" href="{{ route('panel.module', ['section' => 'relatorios']) }}"><x-ui.icon name="chart" /> Relatórios</a>
    </div>

    <div class="dashboard-kpis">
        <x-ui.card class="dashboard-kpi dashboard-kpi-total">
            <span class="ui-icon-tile"><x-ui.icon name="chart" /></span><span>Total de avaliações</span>
            <strong class="tabular-nums">{{ number_format($metrics['total_evaluations'], 0, ',', '.') }}</strong>
        </x-ui.card>
        @foreach (['critical' => ['Críticos', 'alert'], 'warning' => ['Atenção', 'clock'], 'good' => ['Bom desempenho', 'check'], 'highlight' => ['Destaques', 'sparkles']] as $band => [$label, $icon])
            <x-ui.card class="dashboard-kpi ui-tone-{{ $band }}">
                <span class="ui-icon-tile"><x-ui.icon :name="$icon" /></span><span>{{ $label }}</span>
                <strong class="tabular-nums">{{ number_format($metrics['by_classification'][$band], 0, ',', '.') }}</strong>
            </x-ui.card>
        @endforeach
    </div>

    <div class="dashboard-grid">
        <x-ui.card class="min-w-0 p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-lg font-extrabold">Conclusão por setor</h2><p class="mt-1 text-sm">Funcionários ativos avaliados no ciclo.</p></div>
                @if ($cycleOptions->isNotEmpty())
                    <form class="dashboard-cycle-form" method="GET" action="{{ route('dashboard') }}">
                        <label class="sr-only" for="dashboard-cycle">Ciclo avaliativo</label>
                        <select class="ui-input" id="dashboard-cycle" name="evaluation_cycle_id">
                            @foreach ($cycleOptions as $available)
                                <option value="{{ $available->id }}" @selected($available->id === $metrics['completion_cycle_id'])>{{ $available->name }}</option>
                            @endforeach
                        </select>
                        <button class="ui-btn ui-btn-secondary" type="submit">Aplicar</button>
                    </form>
                @endif
            </div>
            @if ($metrics['completion_cycle_id'] && $metrics['completion_by_department']->isNotEmpty())
                <ul class="mt-6 grid gap-5">
                    @foreach ($metrics['completion_by_department'] as $sector)
                        <li>
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-sm">
                                <strong class="text-slate-900">{{ $sector['name'] }}</strong>
                                <span class="tabular-nums">{{ $sector['completed_count'] }}/{{ $sector['eligible_count'] }} · {{ number_format($sector['completion_rate'], 0, ',', '.') }}%</span>
                            </div>
                            <progress class="ui-progress" value="{{ $sector['completion_rate'] }}" max="100" aria-label="Conclusão de {{ $sector['name'] }}"></progress>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty title="Sem dados de conclusão" icon="chart">A distribuição aparece quando houver um ciclo selecionado e setores disponíveis.</x-ui.empty>
            @endif
        </x-ui.card>
        <x-ui.card class="min-w-0 p-5 sm:p-6">
            <h2 class="text-lg font-extrabold">Alertas críticos recentes</h2>
            @if ($metrics['recent_critical_alerts']->isEmpty())
                <x-ui.empty title="Nenhum alerta crítico" icon="shield">As avaliações abaixo de 6,00 aparecem aqui.</x-ui.empty>
            @else
                <ul class="mt-4 divide-y divide-slate-200">
                    @foreach ($metrics['recent_critical_alerts'] as $alert)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0"><p class="break-words font-semibold text-slate-900">{{ $alert->employee->name }}</p><p class="text-sm">{{ $alert->department->name }} · {{ $alert->submitted_at->format('d/m/Y') }}</p></div>
                            <span class="ui-badge ui-badge-critical tabular-nums">{{ number_format((float) $alert->average_score, 2, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
@endsection
