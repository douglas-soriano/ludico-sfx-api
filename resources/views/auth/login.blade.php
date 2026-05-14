@extends('layouts.app', ['title' => 'Lúdico SFX'])

@section('body')
    <main class="mx-auto flex min-h-screen w-full max-w-6xl items-center px-6 py-10">
        <section class="grid w-full gap-8 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">

            {{-- Hero --}}
            <div class="max-w-2xl">
                <div class="animate-fade-up mb-8 inline-flex items-center gap-3 rounded-full border border-teal-300/20 bg-teal-300/10 px-4 py-2 text-sm text-teal-100">
                    <span class="animate-pulse-dot h-2 w-2 rounded-full bg-teal-300"></span>
                    API privada de SFX para integrações profissionais
                </div>

                <h1 class="animate-fade-up delay-100 text-4xl font-semibold tracking-normal text-white sm:text-5xl">
                    Lúdico SFX
                </h1>
                <p class="animate-fade-up delay-200 mt-5 max-w-xl text-base leading-7 text-zinc-300">
                    Acesse sua conta, crie tokens e conecte sua aplicação ao catálogo de sons com busca textual e semântica.
                </p>

                <div class="mt-10 grid gap-3 text-sm text-zinc-300 sm:grid-cols-3">
                    <div class="animate-fade-up delay-200 rounded-lg border border-white/10 bg-white/[0.03] p-4 transition-colors hover:border-teal-300/20 hover:bg-teal-300/[0.04]">
                        <div class="text-white">Tokens seguros</div>
                        <div class="mt-1 text-zinc-400">Acesso via Bearer token.</div>
                    </div>
                    <div class="animate-fade-up delay-300 rounded-lg border border-white/10 bg-white/[0.03] p-4 transition-colors hover:border-teal-300/20 hover:bg-teal-300/[0.04]">
                        <div class="text-white">Busca semântica</div>
                        <div class="mt-1 text-zinc-400">Texto, filtros e pgvector.</div>
                    </div>
                    <div class="animate-fade-up delay-400 rounded-lg border border-white/10 bg-white/[0.03] p-4 transition-colors hover:border-teal-300/20 hover:bg-teal-300/[0.04]">
                        <div class="text-white">R2 assinado</div>
                        <div class="mt-1 text-zinc-400">Previews temporários.</div>
                    </div>
                </div>
            </div>

            {{-- Form --}}
            <form
                method="POST"
                action="{{ route('login.store') }}"
                class="animate-fade-up delay-100 rounded-xl border border-white/10 bg-zinc-950/80 p-6 shadow-2xl shadow-black/40 backdrop-blur ring-1 ring-white/[0.04]"
            >
                @csrf

                <div>
                    <h2 class="text-xl font-semibold text-white">Entrar</h2>
                    <p class="mt-2 text-sm text-zinc-400">Contas são criadas manualmente pela equipe Lúdico.</p>
                </div>

                @if ($errors->any())
                    <div class="animate-fade-in mt-5 rounded-lg border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-100">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="mt-6 space-y-4">
                    <label class="block text-sm text-zinc-300">
                        Email
                        <input
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            class="mt-2 w-full rounded-lg border border-white/10 bg-white/[0.04] px-4 py-3 text-white outline-none transition duration-200 placeholder:text-zinc-600 focus:border-teal-300/60 focus:bg-white/[0.06] focus:ring-2 focus:ring-teal-300/10"
                        >
                    </label>

                    <label class="block text-sm text-zinc-300">
                        Senha
                        <input
                            name="password"
                            type="password"
                            required
                            class="mt-2 w-full rounded-lg border border-white/10 bg-white/[0.04] px-4 py-3 text-white outline-none transition duration-200 focus:border-teal-300/60 focus:bg-white/[0.06] focus:ring-2 focus:ring-teal-300/10"
                        >
                    </label>

                    <label class="flex items-center gap-3 text-sm text-zinc-300">
                        <input
                            name="remember"
                            type="checkbox"
                            value="1"
                            class="h-4 w-4 rounded border-white/20 bg-white/[0.04] accent-teal-300"
                        >
                        Manter sessão ativa
                    </label>
                </div>

                <button
                    type="submit"
                    class="mt-6 w-full rounded-lg bg-teal-300 px-4 py-3 text-sm font-semibold text-zinc-950 shadow-lg shadow-teal-300/10 transition duration-200 hover:bg-teal-200 hover:shadow-teal-200/20 active:scale-[.98]"
                >
                    Entrar no painel
                </button>
            </form>
        </section>
    </main>
@endsection
