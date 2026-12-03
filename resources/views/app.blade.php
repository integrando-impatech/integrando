<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="base-path" content="{{ request()->getBaseUrl() }}">
    <meta name="theme-color" content="#d0c4ac">
    <link rel="icon" type="image/svg+xml" href="{{ asset('static/images/logo.svg') }}">
    @viteReactRefresh
    @vite('resources/js/app.tsx')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
