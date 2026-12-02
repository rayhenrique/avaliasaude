@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="panel-page-heading">
        <div>
            <h1>{{ $title }}</h1>
            <p>{{ match ($section) {
                'aprovacoes' => 'Analise os cadastros pendentes de coordenadores.',
                'usuarios' => 'Gerencie contas, perfis, setores e permissões de acesso ao painel.',
                'setores' => 'Consulte os setores da Secretaria Municipal de Saúde.',
                'cargos' => 'Consulte os cargos usados nos cadastros e questionários.',
                'funcionarios' => 'Consulte a equipe por nome ou CPF e acesse o histórico avaliativo.',
                'questionarios' => 'Configure o padrão institucional e os questionários complementares por setor e cargo.',
                'ciclos' => 'Consulte os períodos de avaliação e o status de cada ciclo.',
                'avaliacoes' => 'Selecione um ciclo aberto para avaliar os funcionários disponíveis.',
                'relatorios' => 'Filtre e consulte o histórico das avaliações.',
                'ajuda' => 'Encontre orientações de uso para o seu perfil.',
                'versoes' => 'Acompanhe as mudanças publicadas no AvaliaSaúde.',
            } }}</p>
        </div>
    </div>
    <noscript><p class="ui-alert ui-alert-error">Ative o JavaScript para consultar e usar este módulo.</p></noscript>
    @switch($section)
        @case('usuarios')
            @include('panel.users')
            @break
        @case('avaliacoes')
            @include('panel.evaluations')
            @break
        @case('relatorios')
            @include('panel.reports')
            @break
        @case('versoes')
            @include('panel.versions')
            @break
        @default
            @include('panel.records')
    @endswitch
@endsection
