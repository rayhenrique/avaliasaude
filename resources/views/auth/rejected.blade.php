@extends('layouts.access')

@section('title', 'Cadastro rejeitado')

@section('content')
    <p class="mb-5">Seu cadastro foi rejeitado. Procure o RH ou a administração se precisar de esclarecimentos.</p>
    @if (filled($reason))
        <div class="mb-5 rounded-xl border border-critical-border bg-critical-soft p-4 text-critical">
            <p class="font-semibold">Motivo da rejeição</p>
            <p class="mt-1 whitespace-pre-wrap break-words">{{ $reason }}</p>
        </div>
    @endif
    <x-access-logout />
@endsection
