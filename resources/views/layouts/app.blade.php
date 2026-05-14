<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? config('app.name', 'Lúdico SFX') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased">
        <div class="min-h-screen bg-[radial-gradient(circle_at_top_left,#0f766e33,transparent_30%),linear-gradient(180deg,#09090b,#18181b)]">
            @yield('body')
        </div>
    </body>
</html>
