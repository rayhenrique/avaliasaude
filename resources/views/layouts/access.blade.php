<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="access-page min-h-screen bg-canvas">
    <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
    <main id="conteudo" class="access-layout">
        <div class="access-identity">
            <x-ui.logo />
            <div class="access-description">
                <span class="ui-icon-tile"><x-ui.icon name="shield" /></span>
                <p>Secretaria Municipal de Saúde</p>
                <h2>Gestão de desempenho em um só lugar.</h2>
            </div>
        </div>
        <section aria-labelledby="page-title" class="ui-card access-content">
            <h1 id="page-title" class="text-2xl font-extrabold tracking-tight">@yield('title')</h1>
            <div class="mt-5">@yield('content')</div>
        </section>
    </main>
</body>
</html>
