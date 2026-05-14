<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? config('app.name', 'Lúdico SFX') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            @keyframes fade-up {
                from { opacity: 0; transform: translateY(12px); }
                to   { opacity: 1; transform: translateY(0); }
            }
            @keyframes fade-in {
                from { opacity: 0; }
                to   { opacity: 1; }
            }
            @keyframes pulse-dot {
                0%, 100% { opacity: 1; }
                50%       { opacity: .35; }
            }
            .animate-fade-up  { animation: fade-up  .45s cubic-bezier(.16,1,.3,1) both; }
            .animate-fade-in  { animation: fade-in  .35s ease both; }
            .animate-pulse-dot { animation: pulse-dot 2s ease-in-out infinite; }
            .delay-100 { animation-delay: .10s; }
            .delay-200 { animation-delay: .20s; }
            .delay-300 { animation-delay: .30s; }
            .delay-400 { animation-delay: .40s; }
        </style>
    </head>
    <body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased">
        <div class="min-h-screen bg-[radial-gradient(circle_at_top_left,#0f766e33,transparent_30%),linear-gradient(180deg,#09090b,#18181b)]">
            @yield('body')
        </div>
    </body>
</html>
