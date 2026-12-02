@extends('layouts.access')

@section('title', 'Entrar')

@section('content')
    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf
        <x-access-field name="email" label="E-mail" type="email" autocomplete="username" maxlength="150" />
        <x-access-field name="password" label="Senha" type="password" autocomplete="current-password" />

        <label class="flex min-h-[44px] w-fit items-center gap-3 rounded-lg pr-2 text-sm text-slate-700">
            <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 accent-brand">
            Continuar conectado
        </label>

        <button type="submit" class="min-h-[44px] w-full rounded-xl bg-brand px-4 font-semibold text-white hover:bg-brand-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
            Entrar
        </button>
    </form>
    <a href="{{ route('register') }}" class="mt-3 inline-flex min-h-[44px] items-center rounded-lg text-sm font-semibold text-brand underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
        Sou coordenador e quero me cadastrar
    </a>
@endsection
