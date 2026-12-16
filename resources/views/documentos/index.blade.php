@extends('layouts.app')

@section('title', 'Cofre de documentos')
@section('heading', 'Cofre de documentos')
@section('subheading', 'Habilitação da Lei 14.133/2021 · arquivos privados do seu tenant, nunca públicos')

@section('content')
    <div class="space-y-6" x-data="cofreDocumentos()">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">No cofre</p>
                <p class="mt-2 text-2xl font-extrabold text-ink-900">{{ $contagens['total'] }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700">Válidos</p>
                <p class="mt-2 text-2xl font-extrabold text-emerald-700">{{ $contagens['valido'] }}</p>
            </div>
            <div class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Vencem em ≤ 15 dias</p>
                <p class="mt-2 text-2xl font-extrabold text-amber-700">{{ $contagens['vencendo'] }}</p>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-rose-700">Vencidos</p>
                <p class="mt-2 text-2xl font-extrabold text-rose-700">{{ $contagens['vencido'] }}</p>
            </div>
        </div>

        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <form method="GET" action="{{ route('documentos.index') }}" class="grid flex-1 gap-2 sm:grid-cols-3">
                <select name="categoria" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Todas as categorias</option>
                    @foreach ($categorias as $chave => $rotulo)
                        <option value="{{ $chave }}" @if ($filtroCategoria === $chave) selected @endif>{{ $rotulo }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Todas as validades</option>
                    @foreach ($statusValidade as $chave => $rotulo)
                        <option value="{{ $chave }}" @if ($filtroStatus === $chave) selected @endif>{{ $rotulo }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <button class="rounded-xl bg-ink-900 px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
                    <a href="{{ route('documentos.index') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600">Limpar</a>
                </div>
            </form>
            <a href="{{ route('documentos.create') }}" class="rounded-xl bg-gold-500 px-4 py-2.5 text-center text-sm font-bold text-ink-950 hover:bg-gold-400">Enviar documento</a>
        </div>

        @if ($cofreVazio)
            <div class="rounded-2xl border border-gold-200 bg-gold-50/70 p-6">
                <h2 class="text-base font-bold text-ink-900">Checklist inicial — Lei 14.133/2021</h2>
                <p class="mt-1 text-sm text-slate-600">O cofre está vazio. Envie os documentos padrão de habilitação (arts. 62 a 70). Os itens marcados como típicos são os mais cobrados em dispensa e pregão eletrônico.</p>
            </div>
        @endif

        @if (count($checklist))
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-ink-900">Pendências sugeridas (Lei 14.133)</h2>
                        <p class="mt-1 text-xs text-slate-500">Tipos ainda sem arquivo neste tenant. Clique para já abrir o envio com o tipo preenchido.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">{{ count($checklist) }} item(ns)</span>
                </div>
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($checklist as $item)
                        <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-ink-900">
                                    {{ $item['nome'] }}
                                    @if ($item['obrigatorio'])
                                        <span class="ml-1 rounded bg-ink-900 px-1.5 py-0.5 text-[10px] font-bold uppercase text-white">típico</span>
                                    @else
                                        <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-slate-500">se o edital exigir</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-500">{{ $categorias[$item['categoria']] ?? $item['categoria'] }} · {{ $item['dica'] }}</p>
                            </div>
                            <a href="{{ route('documentos.create', ['tipo' => $item['tipo']]) }}" class="shrink-0 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Enviar</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($documentos as $documento)
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $documento->rotuloCategoria() }}</p>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $documento->classesBadgeValidade() }}">
                            {{ $documento->rotuloStatusValidade() }}
                        </span>
                    </div>
                    <h3 class="mt-2 font-bold text-ink-900">{{ $documento->nome_exibicao }}</h3>
                    <p class="mt-1 truncate text-xs text-slate-500">{{ $documento->arquivo_nome_original }}</p>
                    <dl class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-600">
                        <div>
                            <dt class="text-slate-400">Emissão</dt>
                            <dd class="font-medium">{{ $documento->data_emissao ? $documento->data_emissao->format('d/m/Y') : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-400">Validade</dt>
                            <dd class="font-medium">
                                @if ($documento->sem_validade)
                                    Permanente
                                @elseif ($documento->data_validade)
                                    {{ $documento->data_validade->format('d/m/Y') }}
                                    @if ($documento->diasParaVencer() !== null && $documento->diasParaVencer() >= 0 && $documento->diasParaVencer() <= 15)
                                        <span class="block text-[10px] font-bold text-amber-700">{{ $documento->diasParaVencer() }} dia(s)</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </dl>
                    @if ($documento->observacoes)
                        <p class="mt-2 line-clamp-2 text-xs text-slate-500">{{ $documento->observacoes }}</p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('documentos.visualizar', $documento) }}" target="_blank" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Ver</a>
                        <a href="{{ route('documentos.download', $documento) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Baixar</a>
                        <a href="{{ route('documentos.edit', $documento) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Editar</a>
                        <button type="button" class="rounded-lg border border-amber-200 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-50"
                                @click='abrirSubstituir({{ $documento->id }}, @json($documento->nome_exibicao), {{ $documento->sem_validade ? 'true' : 'false' }})'>
                            Substituir arquivo
                        </button>
                        <form method="POST" action="{{ route('documentos.destroy', $documento) }}" onsubmit="return confirm('Remover este documento do cofre?')">
                            @csrf
                            @method('DELETE')
                            <button class="rounded-lg px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">Excluir</button>
                        </form>
                    </div>
                </article>
            @empty
                @unless ($cofreVazio)
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-sm text-slate-500 md:col-span-2 xl:col-span-3">
                        Nenhum documento neste recorte de filtro.
                    </div>
                @endunless
            @endforelse
        </div>

        <div x-show="substituirAberto" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-ink-950/50 p-4 sm:items-center" @keydown.escape.window="fecharSubstituir()">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" @click.outside="fecharSubstituir()">
                <h3 class="text-base font-bold text-ink-900">Substituir arquivo</h3>
                <p class="mt-1 text-sm text-slate-500" x-text="substituirNome"></p>
                <form method="POST" :action="substituirAction" enctype="multipart/form-data" class="mt-4 space-y-3">
                    @csrf
                    <input type="file" name="arquivo" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                           class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Nova emissão</label>
                            <input type="date" name="data_emissao" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-600">Nova validade</label>
                            <input type="date" name="data_validade" :disabled="semValidade" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm disabled:bg-slate-50">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="sem_validade" value="1" x-model="semValidade" class="rounded text-gold-600">
                        Documento sem validade (permanente)
                    </label>
                    <div class="flex gap-2">
                        <button class="rounded-xl bg-ink-900 px-4 py-2 text-sm font-semibold text-white">Salvar arquivo</button>
                        <button type="button" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600" @click="fecharSubstituir()">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function cofreDocumentos() {
        return {
            substituirAberto: false,
            substituirAction: '',
            substituirNome: '',
            semValidade: false,
            abrirSubstituir: function (id, nome, permanente) {
                this.substituirAction = '/documentos/' + id + '/substituir';
                this.substituirNome = nome;
                this.semValidade = !!permanente;
                this.substituirAberto = true;
            },
            fecharSubstituir: function () {
                this.substituirAberto = false;
            }
        };
    }
</script>
@endpush
