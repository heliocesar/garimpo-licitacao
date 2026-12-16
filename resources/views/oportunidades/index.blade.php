@extends('layouts.app')

@section('title', 'Oportunidades')
@section('heading', 'Oportunidades')
@section('subheading', 'Triagem do seu tenant · base PNCP compartilhada, painel isolado')

@section('content')
    <div x-data="painelOportunidades()" class="space-y-6">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Oportunidades abertas</p>
                <p class="mt-2 text-2xl font-extrabold text-ink-900">{{ $kpis['abertas'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Novas (não triadas)</p>
                <p class="mt-2 text-2xl font-extrabold text-sky-700">{{ $kpis['novas'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Interessantes / enviadas</p>
                <p class="mt-2 text-2xl font-extrabold text-emerald-700">{{ $kpis['interessantes'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Valor total estimado</p>
                <p class="mt-2 text-2xl font-extrabold text-gold-700">@brl($kpis['valor'])</p>
            </div>
        </div>

        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <form method="GET" action="{{ route('oportunidades.index') }}" class="grid flex-1 gap-2 sm:grid-cols-2 lg:grid-cols-5">
                <input type="text" name="q" value="{{ $filtrosAtivos['q'] ?? '' }}" placeholder="Buscar órgão, objeto, PNCP..."
                       class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none ring-gold-500/30 focus:ring-2">
                <select name="filtro_id" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Todos os perfis</option>
                    @foreach ($filtros as $filtro)
                        <option value="{{ $filtro->id }}" @if (($filtrosAtivos['filtro_id'] ?? '') == $filtro->id) selected @endif>{{ $filtro->nome_perfil }}</option>
                    @endforeach
                </select>
                <select name="uf" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Todas as UFs</option>
                    @foreach ($ufs as $sigla => $nome)
                        <option value="{{ $sigla }}" @if (($filtrosAtivos['uf'] ?? '') === $sigla) selected @endif>{{ $sigla }}</option>
                    @endforeach
                </select>
                <select name="status_triagem" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">Todos os status</option>
                    @foreach ($statusLista as $valor => $rotulo)
                        <option value="{{ $valor }}" @if (($filtrosAtivos['status_triagem'] ?? '') === $valor) selected @endif>{{ $rotulo }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <input type="checkbox" name="abertos" value="1" @if (!empty($filtrosAtivos['abertos'])) checked @endif class="rounded text-gold-600">
                    Apenas prazos em aberto
                </label>
                <div class="sm:col-span-2 lg:col-span-5 flex gap-2">
                    <button class="rounded-xl bg-ink-900 px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
                    <a href="{{ route('oportunidades.index') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-white">Limpar</a>
                </div>
            </form>

            <form method="POST" action="{{ route('oportunidades.sincronizar') }}" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <button class="w-full rounded-xl bg-gold-500 px-4 py-2.5 text-sm font-bold text-ink-950 hover:bg-gold-400 disabled:opacity-70 lg:w-auto" :disabled="loading">
                    <span x-show="!loading">Garimpar agora</span>
                    <span x-show="loading" x-cloak>Garimpando no PNCP...</span>
                </button>
            </form>
        </div>

        <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:block">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">UF</th>
                        <th class="px-4 py-3">Órgão / objeto</th>
                        <th class="px-4 py-3">Valor</th>
                        <th class="px-4 py-3">Encerramento</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($oportunidades as $item)
                        @php
                            $pncp = $item->pncpOportunidade;
                            $fim = $pncp ? $pncp->data_encerramento : null;
                            $urgente = $fim && $fim->gte(now()) && $fim->lte(now()->addHours(48));
                            $encerrado = $fim && $fim->lt(now());
                            $payload = [
                                'id' => $item->id,
                                'participacao_id' => $pncp ? ($dossies[$pncp->id] ?? null) : null,
                                'status_triagem' => $item->status_triagem,
                                'observacoes' => $item->observacoes,
                                'orgao' => optional($pncp)->orgao_nome,
                                'uf' => optional($pncp)->uf,
                                'municipio' => optional($pncp)->municipio,
                                'cnpj' => optional($pncp)->cnpj_orgao,
                                'numero' => optional($pncp)->numero_controle_pncp,
                                'objeto' => optional($pncp)->objeto_compra,
                                'valor' => optional($pncp)->valor_estimado,
                                'encerramento' => $fim ? $fim->timezone(config('app.timezone'))->format('d/m/Y H:i') : null,
                                'link' => optional($pncp)->link_pncp,
                                'filtro' => optional($item->filtro)->nome_perfil,
                            ];
                        @endphp
                        <tr data-op-id="{{ $item->id }}">
                            <td class="px-4 py-3 font-bold text-ink-900">{{ optional($pncp)->uf ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <button type="button" class="text-left" @click='abrir(@json($payload))'>
                                    <span class="block font-semibold text-ink-900">{{ optional($pncp)->orgao_nome }}</span>
                                    <span class="mt-0.5 line-clamp-2 block text-xs text-slate-500">{{ \Illuminate\Support\Str::limit(optional($pncp)->objeto_compra, 140) }}</span>
                                </button>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-semibold">@brl(optional($pncp)->valor_estimado)</td>
                            <td class="px-4 py-3 whitespace-nowrap text-xs font-semibold {{ $urgente ? 'text-rose-600' : ($encerrado ? 'text-slate-400' : 'text-slate-700') }}">
                                {{ $fim ? $fim->timezone(config('app.timezone'))->format('d/m/Y H:i') : '—' }}
                                @if ($urgente)
                                    <span class="ml-1 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] uppercase">48h</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <select class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs"
                                        @change="patch({{ $item->id }}, { status_triagem: $event.target.value })">
                                    @foreach ($statusLista as $valor => $rotulo)
                                        <option value="{{ $valor }}" @if ($item->status_triagem === $valor) selected @endif>{{ $rotulo }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-col items-end gap-1">
                                    @if ($pncp && ($dossies[$pncp->id] ?? null))
                                        <a href="{{ route('participacoes.show', $dossies[$pncp->id]) }}" class="text-xs font-bold text-ink-900 hover:underline">Continuar dossiê</a>
                                    @else
                                        <form method="POST" action="{{ route('participacoes.iniciar', $item->id) }}">
                                            @csrf
                                            <button class="text-xs font-bold text-gold-700 hover:underline">Participar / Montar Dossiê</button>
                                        </form>
                                    @endif
                                    <a href="{{ optional($pncp)->link_pncp }}" target="_blank" rel="noopener" class="text-[11px] font-semibold text-slate-500 hover:underline">PNCP</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">Nenhuma oportunidade neste recorte. Ajuste o filtro ou clique em Garimpar agora.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($oportunidades as $item)
                @php
                    $pncp = $item->pncpOportunidade;
                    $fim = $pncp ? $pncp->data_encerramento : null;
                    $urgente = $fim && $fim->gte(now()) && $fim->lte(now()->addHours(48));
                    $payload = [
                        'id' => $item->id,
                        'participacao_id' => $pncp ? ($dossies[$pncp->id] ?? null) : null,
                        'status_triagem' => $item->status_triagem,
                        'observacoes' => $item->observacoes,
                        'orgao' => optional($pncp)->orgao_nome,
                        'uf' => optional($pncp)->uf,
                        'municipio' => optional($pncp)->municipio,
                        'cnpj' => optional($pncp)->cnpj_orgao,
                        'numero' => optional($pncp)->numero_controle_pncp,
                        'objeto' => optional($pncp)->objeto_compra,
                        'valor' => optional($pncp)->valor_estimado,
                        'encerramento' => $fim ? $fim->timezone(config('app.timezone'))->format('d/m/Y H:i') : null,
                        'link' => optional($pncp)->link_pncp,
                        'filtro' => optional($item->filtro)->nome_perfil,
                    ];
                @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-bold text-gold-700">{{ optional($pncp)->uf }} · {{ optional($item->filtro)->nome_perfil }}</p>
                        @if ($urgente)
                            <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold uppercase text-rose-600">48h</span>
                        @endif
                    </div>
                    <button type="button" class="mt-1 text-left" @click='abrir(@json($payload))'>
                        <p class="font-semibold text-ink-900">{{ optional($pncp)->orgao_nome }}</p>
                        <p class="mt-1 line-clamp-3 text-xs text-slate-500">{{ optional($pncp)->objeto_compra }}</p>
                    </button>
                    <div class="mt-3 flex items-center justify-between text-xs">
                        <span class="font-semibold">@brl(optional($pncp)->valor_estimado)</span>
                        <span class="{{ $urgente ? 'font-bold text-rose-600' : 'text-slate-500' }}">{{ $fim ? $fim->timezone(config('app.timezone'))->format('d/m/Y H:i') : '—' }}</span>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-2">
                        <select class="flex-1 rounded-lg border border-slate-200 px-2 py-1 text-xs"
                                @change="patch({{ $item->id }}, { status_triagem: $event.target.value })">
                            @foreach ($statusLista as $valor => $rotulo)
                                <option value="{{ $valor }}" @if ($item->status_triagem === $valor) selected @endif>{{ $rotulo }}</option>
                            @endforeach
                        </select>
                        <a href="{{ optional($pncp)->link_pncp }}" target="_blank" rel="noopener" class="text-xs font-bold text-gold-700">PNCP</a>
                    </div>
                    <div class="mt-3">
                        @if ($pncp && ($dossies[$pncp->id] ?? null))
                            <a href="{{ route('participacoes.show', $dossies[$pncp->id]) }}" class="block rounded-xl bg-ink-900 px-3 py-2 text-center text-xs font-bold text-white">Continuar dossiê</a>
                        @else
                            <form method="POST" action="{{ route('participacoes.iniciar', $item->id) }}">
                                @csrf
                                <button class="w-full rounded-xl bg-gold-500 px-3 py-2 text-xs font-bold text-ink-950">Participar / Montar Dossiê</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div>{{ $oportunidades->links() }}</div>

        <div x-show="detalhe" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-ink-950/50 p-4 sm:items-center" @keydown.escape.window="fechar()">
            <template x-if="detalhe">
                <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" @click.outside="fechar()">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-gold-700" x-text="(detalhe.uf || '') + ' · ' + (detalhe.filtro || 'Filtro')"></p>
                            <h3 class="mt-1 text-lg font-bold text-ink-900" x-text="detalhe.orgao"></h3>
                        </div>
                        <button type="button" class="text-slate-400 hover:text-slate-700" @click="fechar()">Fechar</button>
                    </div>
                    <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs text-slate-500">CNPJ</dt><dd class="font-medium" x-text="detalhe.cnpj"></dd></div>
                        <div><dt class="text-xs text-slate-500">Número PNCP</dt><dd class="font-medium" x-text="detalhe.numero"></dd></div>
                        <div><dt class="text-xs text-slate-500">Município</dt><dd class="font-medium" x-text="detalhe.municipio"></dd></div>
                        <div><dt class="text-xs text-slate-500">Encerramento</dt><dd class="font-medium" x-text="detalhe.encerramento || '—'"></dd></div>
                    </dl>
                    <p class="mt-4 whitespace-pre-wrap text-sm leading-relaxed text-slate-700" x-text="detalhe.objeto"></p>
                    <div class="mt-4">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                        <select x-model="detalhe.status_triagem" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            @foreach ($statusLista as $valor => $rotulo)
                                <option value="{{ $valor }}">{{ $rotulo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-3">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Observações</label>
                        <textarea x-model="detalhe.observacoes" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <button type="button" class="rounded-xl bg-ink-900 px-4 py-2 text-sm font-semibold text-white" @click="salvarDetalhe()">Salvar triagem</button>
                        <a :href="detalhe.link" target="_blank" rel="noopener" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">Abrir no PNCP</a>
                        <template x-if="detalhe.participacao_id">
                            <a :href="'/dossies/' + detalhe.participacao_id" class="rounded-xl bg-gold-500 px-4 py-2 text-sm font-bold text-ink-950">Continuar dossiê</a>
                        </template>
                        <template x-if="!detalhe.participacao_id">
                            <form method="POST" :action="'/oportunidades/' + detalhe.id + '/participar'">
                                @csrf
                                <button class="rounded-xl bg-gold-500 px-4 py-2 text-sm font-bold text-ink-950">Participar / Montar Dossiê</button>
                            </form>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function painelOportunidades() {
        return {
            detalhe: null,
            abrir: function (item) {
                this.detalhe = Object.assign({}, item);
            },
            fechar: function () {
                this.detalhe = null;
            },
            patch: function (id, payload) {
                var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                return fetch('/oportunidades/' + id, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                }).then(function (res) {
                    if (!res.ok) {
                        alert('Não foi possível atualizar a oportunidade.');
                    }
                });
            },
            salvarDetalhe: function () {
                var self = this;
                if (!this.detalhe) {
                    return;
                }
                this.patch(this.detalhe.id, {
                    status_triagem: this.detalhe.status_triagem,
                    observacoes: this.detalhe.observacoes
                }).then(function () {
                    self.fechar();
                    window.location.reload();
                });
            }
        };
    }
</script>
@endpush
