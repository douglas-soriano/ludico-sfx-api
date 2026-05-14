@extends('layouts.app', ['title' => 'Tokens | Lúdico SFX'])

@section('body')
    <main class="mx-auto w-full max-w-6xl px-6 py-8">
        <header class="flex flex-col gap-4 border-b border-white/10 pb-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="text-sm text-teal-200">Lúdico SFX</div>
                <h1 class="mt-1 text-2xl font-semibold text-white">Tokens de API</h1>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-lg border border-white/10 px-4 py-2 text-sm text-zinc-200 transition hover:border-white/25 hover:bg-white/[0.04]">
                    Sair
                </button>
            </form>
        </header>

        @if (session('created_token'))
            <section class="mt-6 rounded-lg border border-teal-300/30 bg-teal-300/10 p-5">
                <div class="text-sm font-semibold text-teal-100">Token criado</div>
                <p class="mt-1 text-sm text-teal-50/80">Copie agora. Este valor não será exibido novamente.</p>
                <pre class="mt-4 overflow-x-auto rounded-lg bg-zinc-950 p-4 text-sm text-teal-100">{{ session('created_token') }}</pre>
            </section>
        @endif

        @if (session('status'))
            <div class="mt-6 rounded-lg border border-white/10 bg-white/[0.04] px-4 py-3 text-sm text-zinc-200">
                {{ session('status') }}
            </div>
        @endif

        <section class="mt-8 grid gap-6 lg:grid-cols-[0.85fr_1.15fr]">
            <form method="POST" action="{{ route('tokens.store') }}" class="rounded-lg border border-white/10 bg-zinc-950/80 p-6">
                @csrf
                <h2 class="text-lg font-semibold text-white">Criar token</h2>
                <p class="mt-2 text-sm text-zinc-400">Tokens criados aqui têm permissão para consumir a biblioteca SFX.</p>

                <label class="mt-6 block text-sm text-zinc-300">
                    Nome
                    <input name="name" required value="{{ old('name', 'Integração produção') }}" class="mt-2 w-full rounded-lg border border-white/10 bg-white/[0.04] px-4 py-3 text-white outline-none transition focus:border-teal-300/70">
                </label>

                <label class="mt-4 block text-sm text-zinc-300">
                    Expira em
                    <input name="expires_at" type="datetime-local" value="{{ old('expires_at') }}" class="mt-2 w-full rounded-lg border border-white/10 bg-white/[0.04] px-4 py-3 text-white outline-none transition focus:border-teal-300/70">
                </label>

                @if ($errors->any())
                    <div class="mt-4 rounded-lg border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-100">
                        {{ $errors->first() }}
                    </div>
                @endif

                <button class="mt-6 rounded-lg bg-teal-300 px-4 py-3 text-sm font-semibold text-zinc-950 transition hover:bg-teal-200">
                    Criar token
                </button>
            </form>

            <section class="rounded-lg border border-white/10 bg-zinc-950/80">
                <div class="border-b border-white/10 p-6">
                    <h2 class="text-lg font-semibold text-white">Tokens ativos</h2>
                    <p class="mt-2 text-sm text-zinc-400">Revogue qualquer token que não esteja mais em uso.</p>
                </div>

                <div class="divide-y divide-white/10">
                    @forelse ($tokens as $token)
                        <div class="grid gap-4 p-6 sm:grid-cols-[1fr_auto] sm:items-center">
                            <div>
                                <div class="font-medium text-white">{{ $token->name }}</div>
                                <div class="mt-1 text-sm text-zinc-400">
                                    Criado {{ $token->created_at?->format('d/m/Y H:i') }}
                                    · Último uso {{ $token->last_used_at?->format('d/m/Y H:i') ?? 'nunca' }}
                                    · Expira {{ $token->expires_at?->format('d/m/Y H:i') ?? 'sem expiração' }}
                                </div>
                            </div>

                            <form method="POST" action="{{ route('tokens.destroy', $token->id) }}">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-lg border border-red-300/30 px-4 py-2 text-sm text-red-100 transition hover:bg-red-500/10">
                                    Revogar
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-6 text-sm text-zinc-400">
                            Nenhum token criado ainda.
                        </div>
                    @endforelse
                </div>
            </section>
        </section>
    </main>
@endsection
