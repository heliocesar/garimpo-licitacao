@extends('layouts.guest')

@section('title', 'Alertas de licitação no WhatsApp')

@section('content')
    <header class="mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-500 text-ink-950">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2H22l-6 4.8 2.4 7.2L12 16.8 5.6 21.2 8 14 2 9.2h7.6L12 2z"/></svg>
            </span>
            <span>
                <span class="block text-sm font-extrabold text-white">Garimpo Licitação</span>
                <span class="block text-[11px] uppercase tracking-[0.18em] text-gold-400">HC Tecnologia</span>
            </span>
        </a>
        <div class="flex items-center gap-3 text-sm">
            <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-slate-300 hover:text-white">Entrar</a>
            <a href="{{ route('cadastro') }}" class="rounded-lg bg-gold-500 px-4 py-2 font-semibold text-ink-950 hover:bg-gold-400">Começar grátis</a>
        </div>
    </header>

    <section class="mx-auto max-w-6xl px-6 pb-20 pt-10 lg:pt-16">
        <p class="mb-4 inline-flex rounded-full border border-gold-500/30 bg-gold-500/10 px-3 py-1 text-xs font-medium text-gold-400">SaaS multi-tenant · PNCP · WhatsApp</p>
        <h1 class="max-w-3xl text-4xl font-extrabold leading-tight text-white sm:text-5xl">
            Cada cliente configura seus filtros.<br>
            <span class="text-gold-400">O garimpo no PNCP é um só.</span>
        </h1>
        <p class="mt-5 max-w-2xl text-lg text-slate-400">
            Coletamos dispensas e pregões uma única vez na base central e distribuímos automaticamente para cada assinante, com alerta no WhatsApp quando a oportunidade bate no perfil.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('cadastro') }}" class="rounded-xl bg-gold-500 px-6 py-3 text-sm font-bold text-ink-950 hover:bg-gold-400">7 dias grátis</a>
            <a href="{{ route('login') }}" class="rounded-xl border border-white/15 px-6 py-3 text-sm font-semibold text-white hover:bg-white/5">Já sou assinante</a>
        </div>

        <div class="mt-16 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <p class="text-sm font-bold text-white">Filtros por cliente</p>
                <p class="mt-2 text-sm text-slate-400">Palavras-chave, UF, valor e modalidade. O teto sem balanço (R$ 16.373,02) entra com um clique.</p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <p class="text-sm font-bold text-white">Triagem isolada</p>
                <p class="mt-2 text-sm text-slate-400">Cada tenant vê só as suas oportunidades: novo, interessante, proposta enviada ou descartado.</p>
            </div>
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5">
                <p class="text-sm font-bold text-white">Alerta no WhatsApp</p>
                <p class="mt-2 text-sm text-slate-400">Quando o filtro casa, o aviso sai na hora — órgão, valor, prazo e link do PNCP.</p>
            </div>
        </div>
    </section>
@endsection
