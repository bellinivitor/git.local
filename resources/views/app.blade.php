<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="same-origin">
    <link rel="icon" href="/aurora.png" type="image/png" sizes="128x128">
    @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
    <x-inertia::head><title>{{ config('app.name') }}</title></x-inertia::head>
</head>
<body>
    <x-inertia::app />
</body>
</html>
