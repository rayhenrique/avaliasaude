@extends('layouts.access')

@section('title', 'Cadastro de coordenador')

@section('content')
    @if ($departments->isEmpty())
        <p role="status" class="rounded-xl border border-warning-border bg-warning-soft p-4 text-sm text-warning">
            O cadastro está indisponível porque ainda não há setores ativos. Procure a administração para saber quando poderá se cadastrar.
        </p>
    @else
        <p class="mb-5 text-sm">Seu acesso ao painel será liberado após a aprovação do cadastro.</p>
        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <x-access-field name="name" label="Nome completo" autocomplete="name" maxlength="150" />
            <x-access-field name="email" label="E-mail" type="email" autocomplete="email" maxlength="150" />
            <x-access-field name="password" label="Senha (mínimo de oito caracteres)" type="password" autocomplete="new-password" minlength="8" />
            <x-access-field name="password_confirmation" label="Confirme a senha" type="password" autocomplete="new-password" />
            <div>
                <label for="department_id" class="block text-sm font-semibold text-slate-900">Setor</label>
                <select
                    id="department_id"
                    name="department_id"
                    class="mt-1 block min-h-[44px] w-full rounded-xl border border-slate-300 bg-white px-3 text-base text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                    @error('department_id') aria-invalid="true" aria-describedby="department-error" @enderror
                    required
                >
                    <option value="">Selecione seu setor</option>
                    @php($selectedDepartment = old('department_id'))
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected(is_scalar($selectedDepartment) && (string) $selectedDepartment === (string) $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
                @error('department_id')
                    <p id="department-error" class="mt-1 text-sm text-critical" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="min-h-[44px] w-full rounded-xl bg-brand px-4 font-semibold text-white hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
                Enviar cadastro
            </button>
        </form>
    @endif

    <a href="{{ route('login') }}" class="mt-3 inline-flex min-h-[44px] items-center rounded-lg text-sm font-semibold text-brand underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
        Voltar para o login
    </a>
@endsection
