@extends('layouts.guest')

@section('title', 'Entrar')

@section('content')
    <div class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-6 py-12">
        <a href="{{ route('home') }}" class="mb-8 flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-500 text-ink-950">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2H22l-6 4.8 2.4 7.2L12 16.8 5.6 21.2 8 14 2 9.2h7.6L12 2z"/></svg>
            </span>
            <span class="text-sm font-extrabold text-white">Garimpo Licitação</span>
        </a>

        <div class="rounded-2xl border border-white/10 bg-ink-900/80 p-6 shadow-2xl">
            <h1 class="text-xl font-bold text-white">Entrar</h1>
            <p class="mt-1 text-sm text-slate-400">Acesse o painel do seu tenant.</p>

            <div class="mt-4">
                @include('partials.alerts')
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">E-mail</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Senha</label>
                    <input type="password" name="password" required
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="remember" value="1" class="rounded border-white/20 bg-ink-950 text-gold-500">
                    Manter conectado
                </label>
                <button type="submit" class="w-full rounded-xl bg-gold-500 py-2.5 text-sm font-bold text-ink-950 hover:bg-gold-400">
                    Entrar
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-sm text-slate-400">
            Novo assinante?
            <a href="{{ route('cadastro') }}" class="font-semibold text-gold-400 hover:text-gold-300">Criar conta grátis</a>
        </p>
    </div>
@endsection
