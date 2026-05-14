@extends('layouts.app', ['title' => 'Tokens | Lúdico SFX'])

@section('body')
    <main class="mx-auto w-full max-w-6xl px-6 py-8">

        {{-- Header --}}
        <header class="animate-fade-up flex flex-col gap-4 border-b border-white/10 pb-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="text-sm font-medium text-teal-300">Lúdico SFX</div>
                <h1 class="mt-1 text-2xl font-semibold text-white">Tokens de API</h1>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-lg border border-white/10 px-4 py-2 text-sm text-zinc-300 transition duration-200 hover:border-white/20 hover:bg-white/[0.05] hover:text-white active:scale-[.98]">
                    Sair
                </button>
            </form>
        </header>

        {{-- Token criado (flash) --}}
        @if (session('created_token'))
            <section class="animate-fade-up mt-6 rounded-xl border border-teal-300/30 bg-teal-300/10 p-5 ring-1 ring-teal-300/10">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-teal-300"></span>
                    <span class="text-sm font-semibold text-teal-100">Token criado com sucesso</span>
                </div>
                <p class="mt-1 text-sm text-teal-50/70">Copie agora — este valor não será exibido novamente.</p>
                <div class="relative mt-4">
                    <pre
                        id="plain-token"
                        class="overflow-x-auto rounded-lg bg-zinc-950 p-4 pr-24 text-sm text-teal-200 ring-1 ring-white/10"
                    >{{ session('created_token') }}</pre>
                    <button
                        onclick="copyToken()"
                        class="absolute right-3 top-3 rounded-md border border-white/10 bg-zinc-900 px-3 py-1.5 text-xs text-zinc-300 transition hover:border-teal-300/30 hover:text-teal-200"
                    >
                        Copiar
                    </button>
                </div>
            </section>
        @endif

        {{-- Status --}}
        @if (session('status'))
            <div class="animate-fade-in mt-6 rounded-lg border border-white/10 bg-white/[0.04] px-4 py-3 text-sm text-zinc-200">
                {{ session('status') }}
            </div>
        @endif

        {{-- Grid: Criar token | Lista de tokens --}}
        <section class="mt-8 grid gap-6 lg:grid-cols-[0.85fr_1.15fr]">

            {{-- Criar token --}}
            <form
                method="POST"
                action="{{ route('tokens.store') }}"
                class="animate-fade-up delay-100 rounded-xl border border-white/10 bg-zinc-950/80 p-6 ring-1 ring-white/[0.04]"
            >
                @csrf
                <h2 class="text-lg font-semibold text-white">Criar token</h2>
                <p class="mt-2 text-sm text-zinc-400">Tokens criados aqui têm permissão para consumir a biblioteca SFX.</p>

                <div class="mt-6 space-y-4">
                    <label class="block text-sm text-zinc-300">
                        Nome
                        <input
                            name="name"
                            required
                            value="{{ old('name', 'Integração produção') }}"
                            class="mt-2 w-full rounded-lg border border-white/10 bg-white/[0.04] px-4 py-3 text-white outline-none transition duration-200 focus:border-teal-300/60 focus:bg-white/[0.06] focus:ring-2 focus:ring-teal-300/10"
                        >
                    </label>

                    <label class="block text-sm text-zinc-300">
                        Expira em <span class="text-zinc-500">(opcional)</span>
                        <input
                            name="expires_at"
                            type="datetime-local"
                            value="{{ old('expires_at') }}"
                            class="mt-2 w-full rounded-lg border border-white/10 bg-white/[0.04] px-4 py-3 text-white outline-none transition duration-200 focus:border-teal-300/60 focus:bg-white/[0.06] focus:ring-2 focus:ring-teal-300/10 [color-scheme:dark]"
                        >
                    </label>
                </div>

                @if ($errors->any())
                    <div class="animate-fade-in mt-4 rounded-lg border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-100">
                        {{ $errors->first() }}
                    </div>
                @endif

                <button
                    class="mt-6 rounded-lg bg-teal-300 px-4 py-2.5 text-sm font-semibold text-zinc-950 shadow-lg shadow-teal-300/10 transition duration-200 hover:bg-teal-200 hover:shadow-teal-200/20 active:scale-[.98]"
                >
                    Criar token
                </button>
            </form>

            {{-- Lista de tokens --}}
            <section class="animate-fade-up delay-200 rounded-xl border border-white/10 bg-zinc-950/80 ring-1 ring-white/[0.04]">
                <div class="border-b border-white/10 p-6">
                    <h2 class="text-lg font-semibold text-white">Tokens ativos</h2>
                    <p class="mt-1 text-sm text-zinc-400">Revogue qualquer token que não esteja mais em uso.</p>
                </div>

                <div class="divide-y divide-white/[0.06]">
                    @forelse ($tokens as $token)
                        <div class="group grid gap-4 p-5 transition-colors hover:bg-white/[0.02] sm:grid-cols-[1fr_auto] sm:items-center">
                            <div>
                                <div class="font-medium text-white">{{ $token->name }}</div>
                                <div class="mt-1 flex flex-wrap gap-x-3 text-xs text-zinc-500">
                                    <span>Criado {{ $token->created_at?->format('d/m/Y H:i') }}</span>
                                    <span>·</span>
                                    <span>Último uso: {{ $token->last_used_at?->format('d/m/Y H:i') ?? 'nunca' }}</span>
                                    <span>·</span>
                                    <span>Expira: {{ $token->expires_at?->format('d/m/Y H:i') ?? 'sem expiração' }}</span>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('tokens.destroy', $token->id) }}">
                                @csrf
                                @method('DELETE')
                                <button
                                    class="rounded-lg border border-red-400/20 px-4 py-2 text-sm text-red-400 opacity-70 transition duration-200 hover:border-red-400/40 hover:bg-red-500/10 hover:opacity-100 group-hover:opacity-100 active:scale-[.97]"
                                    onclick="return confirm('Revogar este token?')"
                                >
                                    Revogar
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-6 text-sm text-zinc-500">
                            Nenhum token criado ainda. Crie seu primeiro token ao lado.
                        </div>
                    @endforelse
                </div>
            </section>
        </section>
    </main>

    <script>
        function copyToken() {
            const text = document.getElementById('plain-token')?.innerText?.trim();
            if (!text) return;
            navigator.clipboard.writeText(text).then(() => {
                const btn = event.currentTarget;
                btn.textContent = 'Copiado!';
                btn.classList.add('text-teal-300');
                setTimeout(() => { btn.textContent = 'Copiar'; btn.classList.remove('text-teal-300'); }, 2000);
            });
        }
    </script>
@endsection
