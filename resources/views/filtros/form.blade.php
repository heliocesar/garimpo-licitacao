@extends('layouts.app')

@section('title', $filtro->exists ? 'Editar filtro' : 'Novo filtro')
@section('heading', $filtro->exists ? 'Editar filtro' : 'Novo filtro')
@section('subheading', 'Ao salvar, reprocessamos a base PNCP já coletada para atualizar seu painel na hora')

@section('content')
    <form method="POST" action="{{ $filtro->exists ? route('filtros.update', $filtro) : route('filtros.store') }}" class="space-y-6">
        @csrf
        @if ($filtro->exists)
            @method('PUT')
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <label class="mb-1 block text-xs font-medium text-slate-600">Nome do perfil</label>
            <input type="text" name="nome_perfil" required
                   value="{{ old('nome_perfil', $filtro->nome_perfil) }}"
                   placeholder="Ex.: Dispensas SaaS sem Balanço"
                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" x-data='tagInput(@json(old("palavras_inclusao", $inclusao)))'>
                <label class="mb-1 block text-xs font-medium text-slate-600">Palavras de inclusão</label>
                <p class="mb-3 text-[11px] text-slate-500">Enter para adicionar. Basta um termo no objeto da compra.</p>
                <div class="mb-2 flex flex-wrap gap-1">
                    <template x-for="tag in tags" :key="tag">
                        <button type="button" class="rounded-full bg-gold-500/15 px-2 py-0.5 text-xs font-medium text-gold-800" @click="remove(tag)" x-text="tag + ' ×'"></button>
                    </template>
                </div>
                <input x-model="draft" @keydown.enter.prevent="add()" placeholder="software, saas, ouvidoria..."
                       class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                <input type="hidden" name="palavras_inclusao" :value="JSON.stringify(tags)">
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" x-data='tagInput(@json(old("palavras_exclusao", $exclusao)))'>
                <label class="mb-1 block text-xs font-medium text-slate-600">Palavras de exclusão</label>
                <p class="mb-3 text-[11px] text-slate-500">Descarta se qualquer termo aparecer no objeto.</p>
                <div class="mb-2 flex flex-wrap gap-1">
                    <template x-for="tag in tags" :key="tag">
                        <button type="button" class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700" @click="remove(tag)" x-text="tag + ' ×'"></button>
                    </template>
                </div>
                <input x-model="draft" @keydown.enter.prevent="add()" placeholder="notebook, toner..."
                       class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                <input type="hidden" name="palavras_exclusao" :value="JSON.stringify(tags)">
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" x-data="{ brasilTodo: {{ $brasilTodo ? 'true' : 'false' }} }">
            <label class="flex items-center gap-2 text-sm font-medium text-ink-900">
                <input type="hidden" name="brasil_todo" value="0">
                <input type="checkbox" name="brasil_todo" value="1" x-model="brasilTodo" class="rounded text-gold-600">
                Brasil todo
            </label>
            <p class="mt-1 text-[11px] text-slate-500">Desmarque para escolher UFs específicas.</p>
            <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6" x-show="!brasilTodo" x-cloak>
                @foreach ($ufs as $sigla => $nome)
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-2 py-1.5 text-xs">
                        <input type="checkbox" name="ufs[]" value="{{ $sigla }}"
                               @if (in_array($sigla, old('ufs', $ufsSelecionadas), true)) checked @endif
                               class="rounded text-gold-600">
                        {{ $sigla }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" x-data="{ max: '{{ old('valor_maximo', $filtro->valor_maximo) }}' }">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Valor mínimo</label>
                        <input type="number" step="0.01" min="0" name="valor_minimo"
                               value="{{ old('valor_minimo', $filtro->valor_minimo) }}"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Valor máximo</label>
                        <input type="number" step="0.01" min="0" name="valor_maximo" x-model="max"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                    </div>
                </div>
                <button type="button" class="mt-3 rounded-lg bg-gold-500/15 px-3 py-2 text-xs font-bold text-gold-800 hover:bg-gold-500/25"
                        @click="max = '{{ number_format($tetoSemBalanco, 2, '.', '') }}'">
                    Teto sem Balanço R$ 16.373,02
                </button>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="mb-3 text-xs font-medium text-slate-600">Modalidades</p>
                <div class="space-y-2">
                    @foreach ($modalidades as $codigo => $nome)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="modalidades[]" value="{{ $codigo }}"
                                   @if (in_array((int) $codigo, array_map('intval', old('modalidades', $filtro->modalidades ?: [8])), true)) checked @endif
                                   class="rounded text-gold-600">
                            {{ $nome }}
                        </label>
                    @endforeach
                </div>
                <div class="mt-4 space-y-2">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="notificar_whatsapp" value="0">
                        <input type="checkbox" name="notificar_whatsapp" value="1"
                               @if (old('notificar_whatsapp', $filtro->notificar_whatsapp)) checked @endif
                               class="rounded text-gold-600">
                        Alertar no WhatsApp
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="ativo" value="0">
                        <input type="checkbox" name="ativo" value="1"
                               @if (old('ativo', $filtro->ativo)) checked @endif
                               class="rounded text-gold-600">
                        Filtro ativo
                    </label>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <button class="rounded-xl bg-gold-500 px-5 py-2.5 text-sm font-bold text-ink-950 hover:bg-gold-400">Salvar e reprocessar</button>
            <a href="{{ route('filtros.index') }}" class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">Cancelar</a>
        </div>
    </form>
@endsection
