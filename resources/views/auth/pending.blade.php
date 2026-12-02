@extends('layouts.access')

@section('title', 'Aguardando aprovação')

@section('content')
    <p class="mb-5">Seu cadastro está em análise. Você poderá acessar o painel quando o RH ou a administração aprovar sua solicitação.</p>
    <x-access-logout />
@endsection
