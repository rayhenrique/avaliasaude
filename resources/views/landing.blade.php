<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AvaliaSaúde | Avaliação de desempenho da Secretaria Municipal de Saúde</title>
    <meta name="description" content="Avaliação de desempenho da Secretaria Municipal de Saúde, com cadastro por CPF, questionários automáticos e relatórios por ciclo.">
    <meta property="og:title" content="AvaliaSaúde | Avaliação de desempenho">
    <meta property="og:description" content="Do cadastro por CPF à avaliação no celular, em um único fluxo.">
    <meta property="og:type" content="website">
    <meta name="theme-color" content="#0F766E">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-page">
    <a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
    @include('landing.navbar')
    <main id="conteudo">
        @include('landing.hero')
        @include('landing.comparison')
        @include('landing.steps')
        @include('landing.simulator')
        @include('landing.roles')
        @include('landing.cta-footer')
    </main>
    @if ($latestRelease)
        <x-ui.release-notice :release="$latestRelease" :public="true" />
    @endif
</body>
</html>
