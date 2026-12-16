@extends('layouts.app')

@section('title', 'Filtros')
@section('heading', 'Meus filtros')
@section('subheading', 'Perfis de busca do seu tenant · cada um gera uma triagem isolada')

@section('content')
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-sm font-bold text-ink-900">WhatsApp de alerta da empresa</h2>
        <p class="mt-1 text-xs text-slate-500">Número com DDI, só dígitos. Usado quando o filtro tem o alerta ligado.</p>
        <form method="POST" action="{{ route('filtros.whatsapp') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
            @csrf
            @method('PUT')
            <input type="text" name="whatsapp_alerta" value="{{ old('whatsapp_alerta', optional($tenant)->whatsapp_alerta) }}"
                   placeholder="5565999999999"
                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2 sm:max-w-xs">
            <button class="rounded-xl bg-ink-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-800">Salvar WhatsApp</button>
        </form>
    </div>

    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-slate-500">{{ $filtros->count() }} perfil(is)</p>
        <a href="{{ route('filtros.create') }}" class="rounded-xl bg-gold-500 px-4 py-2 text-sm font-bold text-ink-950 hover:bg-gold-400">Novo filtro</a>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($filtros as $filtro)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-ink-900">{{ $filtro->nome_perfil }}</h3>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $filtro->ativo ? 'Ativo' : 'Pausado' }}
                            · {{ $filtro->notificar_whatsapp ? 'WhatsApp ligado' : 'WhatsApp off' }}
                            · {{ empty($filtro->ufs) ? 'Brasil todo' : implode(', ', $filtro->ufs) }}
                        </p>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $filtro->ativo ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $filtro->ativo ? 'Rodando' : 'Pausa' }}
                    </span>
                </div>
                <p class="mt-3 text-xs text-slate-500">
                    Valor: @brl($filtro->valor_minimo)
                    @if (!is_null($filtro->valor_maximo))
                        — @brl($filtro->valor_maximo)
                    @else
                        — sem teto
                    @endif
                </p>
                <div class="mt-3 flex flex-wrap gap-1">
                    @foreach (array_slice($filtro->palavras_inclusao ?: [], 0, 6) as $palavra)
                        <span class="rounded-full bg-gold-500/10 px-2 py-0.5 text-[11px] font-medium text-gold-700">{{ $palavra }}</span>
                    @endforeach
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('filtros.edit', $filtro) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Editar</a>
                    <form method="POST" action="{{ route('filtros.toggle', $filtro) }}">
                        @csrf
                        @method('PATCH')
                        <button class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            {{ $filtro->ativo ? 'Pausar' : 'Ativar' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('filtros.destroy', $filtro) }}" onsubmit="return confirm('Excluir este filtro?')">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Excluir</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-sm text-slate-500 md:col-span-2">
                Nenhum filtro ainda. Crie o primeiro perfil de busca.
            </div>
        @endforelse
    </div>
@endsection
