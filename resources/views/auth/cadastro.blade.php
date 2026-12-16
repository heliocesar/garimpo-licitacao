@extends('layouts.guest')

@section('title', 'Cadastro')

@section('content')
    <div class="mx-auto flex min-h-screen max-w-lg flex-col justify-center px-6 py-12">
        <a href="{{ route('home') }}" class="mb-8 flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-500 text-ink-950">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2H22l-6 4.8 2.4 7.2L12 16.8 5.6 21.2 8 14 2 9.2h7.6L12 2z"/></svg>
            </span>
            <span class="text-sm font-extrabold text-white">Garimpo Licitação</span>
        </a>

        <div class="rounded-2xl border border-white/10 bg-ink-900/80 p-6 shadow-2xl">
            <h1 class="text-xl font-bold text-white">Começar trial de 7 dias</h1>
            <p class="mt-1 text-sm text-slate-400">Criamos sua empresa, um usuário e um filtro padrão editável.</p>

            <div class="mt-4">
                @include('partials.alerts')
            </div>

            <form method="POST" action="{{ route('cadastro.store') }}" class="mt-6 grid gap-4 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-300">Nome da empresa</label>
                    <input type="text" name="nome_empresa" value="{{ old('nome_empresa') }}" required
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Seu nome</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">E-mail</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Senha</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Confirmar senha</label>
                    <input type="password" name="password_confirmation" required
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">CNPJ (opcional)</label>
                    <input type="text" name="cnpj" value="{{ old('cnpj') }}"
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">WhatsApp de alerta</label>
                    <input type="text" name="whatsapp_alerta" value="{{ old('whatsapp_alerta') }}" placeholder="5565999999999"
                           class="w-full rounded-xl border border-white/10 bg-ink-950 px-3 py-2.5 text-sm text-white outline-none ring-gold-500/40 focus:ring-2">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full rounded-xl bg-gold-500 py-2.5 text-sm font-bold text-ink-950 hover:bg-gold-400">
                        Criar minha conta
                    </button>
                </div>
            </form>
        </div>

        <p class="mt-6 text-center text-sm text-slate-400">
            Já tem acesso?
            <a href="{{ route('login') }}" class="font-semibold text-gold-400 hover:text-gold-300">Entrar</a>
        </p>
    </div>
@endsection
