<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Painel') · Garimpo Licitação</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui'] },
                    colors: {
                        gold: { 400: '#f5c15a', 500: '#e0a106', 600: '#c4840a', 700: '#9a6708' },
                        ink: { 800: '#152033', 900: '#0b1220', 950: '#070c14' }
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased" x-data="{ sidebar: false }">
    <div class="lg:flex">
        <div x-show="sidebar" x-cloak class="fixed inset-0 z-30 bg-ink-950/50 lg:hidden" @click="sidebar = false"></div>

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col bg-ink-900 text-slate-200 shadow-xl transition-transform lg:static lg:translate-x-0"
            :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        >
            <div class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-500 text-ink-950 shadow-lg shadow-gold-500/30">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.2H22l-6 4.8 2.4 7.2L12 16.8 5.6 21.2 8 14 2 9.2h7.6L12 2z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-extrabold tracking-tight text-white">Garimpo Licitação</p>
                    <p class="text-[11px] uppercase tracking-[0.18em] text-gold-400">HC Tecnologia</p>
                </div>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4 text-sm">
                <a href="{{ route('oportunidades.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 {{ request()->routeIs('oportunidades.*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="text-gold-400">◆</span> Oportunidades
                </a>
                <a href="{{ route('filtros.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 {{ request()->routeIs('filtros.*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="text-gold-400">◎</span> Meus filtros
                </a>
                <a href="{{ route('empresa.perfil.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 {{ request()->routeIs('empresa.*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="text-gold-400">⌂</span> Perfil da empresa
                </a>
                <a href="{{ route('documentos.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 {{ request()->routeIs('documentos.*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="text-gold-400">▤</span> Cofre de documentos
                </a>
                <a href="{{ route('participacoes.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 {{ request()->routeIs('participacoes.*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <span class="text-gold-400">◈</span> Dossiês
                </a>
                @if (auth()->user()->isSuperAdmin())
                    <a href="{{ route('admin.tenants.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 {{ request()->routeIs('admin.*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <span class="text-gold-400">▣</span> Assinantes
                    </a>
                @endif
            </nav>

            <div class="border-t border-white/10 p-4">
                <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs text-slate-400">{{ optional(auth()->user()->tenant)->nome_empresa }}</p>
                @if (optional(auth()->user()->tenant)->plano === 'trial')
                    <p class="mt-2 text-[11px] text-gold-400">Trial até {{ optional(auth()->user()->tenant->expira_em)->format('d/m/Y') }}</p>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-slate-400 hover:text-white">Sair</button>
                </form>
            </div>
        </aside>

        <div class="min-h-screen flex-1 lg:pl-0">
            <header class="sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur lg:px-8">
                <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" @click="sidebar = true" aria-label="Abrir menu">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <h1 class="text-lg font-bold text-ink-900">@yield('heading')</h1>
                    <p class="text-xs text-slate-500">@yield('subheading')</p>
                </div>
                <div class="hidden text-right text-xs text-slate-500 sm:block">
                    {{ now()->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                </div>
            </header>

            <main class="px-4 py-6 lg:px-8">
                <div class="mb-4 space-y-3">
                    @include('partials.alerts')
                </div>
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
    <script>
        function tagInput(initial) {
            return {
                tags: Array.isArray(initial) ? initial.slice() : [],
                draft: '',
                add: function () {
                    var valor = (this.draft || '').trim();
                    if (!valor || this.tags.indexOf(valor) !== -1) {
                        this.draft = '';
                        return;
                    }
                    this.tags.push(valor);
                    this.draft = '';
                },
                remove: function (tag) {
                    this.tags = this.tags.filter(function (item) { return item !== tag; });
                }
            };
        }
    </script>
</body>
</html>
