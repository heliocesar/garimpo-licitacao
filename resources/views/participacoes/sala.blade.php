@extends('layouts.app')

@section('title', 'Sala de preparação')
@section('heading', 'Sala de preparação do dossiê')
@section('subheading', optional($licitacao)->orgao_nome.' · '.optional($licitacao)->numero_controle_pncp)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('oportunidades.index') }}" class="text-sm font-semibold text-slate-600 hover:text-ink-900">← Oportunidades</a>
            <span class="rounded-full bg-ink-900 px-3 py-1 text-xs font-semibold text-white">{{ $statusLista[$participacao->status] ?? $participacao->status }}</span>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wide text-gold-700">{{ optional($licitacao)->uf }} · {{ optional($licitacao)->modalidade_nome }}</p>
            <h2 class="mt-1 text-lg font-bold text-ink-900">{{ optional($licitacao)->orgao_nome }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $analise['resumo_objeto'] ?? optional($licitacao)->objeto_compra }}</p>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs text-slate-500">PNCP</dt>
                    <dd class="font-medium">{{ optional($licitacao)->numero_controle_pncp }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Encerramento</dt>
                    <dd class="font-medium">{{ optional($licitacao)->data_encerramento ? $licitacao->data_encerramento->timezone(config('app.timezone'))->format('d/m/Y H:i') : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Portal de disputa</dt>
                    <dd class="font-medium">{{ $analise['portal_disputa'] ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Data da sessão (IA)</dt>
                    <dd class="font-medium">{{ $analise['data_sessao'] ?? '—' }}</dd>
                </div>
            </dl>
            <div class="mt-3 flex flex-wrap gap-3 text-sm">
                @if (optional($licitacao)->link_pncp)
                    <a href="{{ $licitacao->link_pncp }}" target="_blank" rel="noopener" class="font-semibold text-gold-700 hover:underline">Abrir no PNCP</a>
                @endif
                @if (!empty($analise['link_disputa']))
                    <a href="{{ $analise['link_disputa'] }}" target="_blank" rel="noopener" class="font-semibold text-gold-700 hover:underline">Link da disputa</a>
                @endif
            </div>
        </section>

        <div class="grid gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-slate-500">Requisitos</p>
                <p class="mt-1 text-2xl font-extrabold text-ink-900">{{ $kpis['total'] }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-100 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-emerald-700">Atendidos</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-700">{{ $kpis['atendidos'] }}</p>
            </div>
            <div class="rounded-2xl border border-amber-100 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-amber-700">Pendentes</p>
                <p class="mt-1 text-2xl font-extrabold text-amber-700">{{ $kpis['pendentes'] }}</p>
            </div>
            <div class="rounded-2xl border border-rose-100 bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-rose-700">Vencidos</p>
                <p class="mt-1 text-2xl font-extrabold text-rose-700">{{ $kpis['vencidos'] }}</p>
            </div>
        </div>

        @unless ($profileCompleto)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Complete o <a href="{{ route('empresa.perfil.edit') }}" class="font-bold underline">perfil da empresa</a> para gerar declarações e proposta com dados reais.
            </div>
        @endunless

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" x-data="{ loading: false }">
            <h2 class="text-sm font-bold text-ink-900">1. Edital / aviso / termo de referência</h2>
            <p class="mt-1 text-xs text-slate-500">
                Informe o link do PNCP ou envie o PDF. Extraímos o texto (pdfparser ou pdftotext) e a OpenAI (<code>gpt-4o-mini</code>) devolve o JSON de requisitos.
                @unless ($openaiConfigurado)
                    <span class="font-semibold text-amber-700">OPENAI_API_KEY não configurada — será usado o checklist padrão da Lei 14.133.</span>
                @endunless
            </p>
            <form method="POST" action="{{ route('participacoes.analisar', $participacao) }}" enctype="multipart/form-data" class="mt-4 space-y-3" @submit="loading = true">
                @csrf
                <input type="url" name="edital_url" value="{{ old('edital_url', $participacao->edital_url) }}"
                       placeholder="https://pncp.gov.br/..."
                       class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                <input type="file" name="edital_pdf" accept=".pdf"
                       class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                <button class="rounded-xl bg-ink-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-800 disabled:opacity-70" :disabled="loading">
                    <span x-show="!loading">Analisar edital e cruzar com o cofre</span>
                    <span x-show="loading" x-cloak>Analisando…</span>
                </button>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-ink-900">2. Checklist cruzado com o cofre</h2>
            <p class="mt-1 text-xs text-slate-500">Verde = documento válido no cofre · Amarelo = falta enviar · Vermelho = está no cofre mas vencido · Azul = PDF gerado nesta sala.</p>

            @forelse ($itensPorCategoria as $categoria => $itens)
                <h3 class="mt-5 text-xs font-bold uppercase tracking-wide text-slate-500">{{ $categorias[$categoria] ?? $categoria }}</h3>
                <ul class="mt-2 divide-y divide-slate-100">
                    @foreach ($itens as $item)
                        <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-ink-900">
                                    {{ $item->nome_requisito }}
                                    @if ($item->obrigatorio)
                                        <span class="ml-1 text-[10px] font-bold uppercase text-slate-400">obrigatório</span>
                                    @endif
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $item->observacao_ia }}
                                    @if ($item->documento)
                                        · Cofre: {{ $item->documento->nome_exibicao }}
                                        ({{ $item->documento->rotuloStatusValidade() }})
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $item->classesBadgeStatus() }}">{{ $item->rotuloStatus() }}</span>
                                @if ($item->status === 'pendente' || $item->status === 'vencido')
                                    <a href="{{ route('documentos.create', ['tipo' => $item->tipo_documento]) }}" class="text-xs font-semibold text-gold-700">Enviar ao cofre</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @empty
                <p class="mt-4 text-sm text-slate-500">Nenhum requisito ainda. Analise o edital para montar o checklist.</p>
            @endforelse
        </section>

        <section class="grid gap-6 lg:grid-cols-2">
            <form method="POST" action="{{ route('participacoes.update', $participacao) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                @method('PUT')
                <h2 class="text-sm font-bold text-ink-900">3. Proposta e status</h2>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Valor da proposta (R$)</label>
                        <input type="number" step="0.01" min="0" name="valor_proposta" value="{{ old('valor_proposta', $participacao->valor_proposta) }}"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Prazo de entrega</label>
                        <input type="text" name="prazo_entrega" value="{{ old('prazo_entrega', $participacao->prazo_entrega) }}"
                               placeholder="Ex.: 30 dias após a ordem de serviço"
                               class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Observações internas</label>
                        <textarea name="observacoes" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">{{ old('observacoes', $participacao->observacoes) }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Status do dossiê</label>
                        <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                            @foreach ($statusLista as $valor => $rotulo)
                                <option value="{{ $valor }}" @if (old('status', $participacao->status) === $valor) selected @endif>{{ $rotulo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="rounded-xl bg-ink-900 px-4 py-2.5 text-sm font-semibold text-white">Salvar proposta</button>
                </div>
            </form>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-bold text-ink-900">4. Declarações automáticas e ZIP</h2>
                <p class="mt-1 text-xs text-slate-500">PDFs preenchidos com o perfil da empresa. Validade da proposta: 60 dias. ME/EPP gera também o enquadramento da LC 123.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('participacoes.declaracoes', $participacao) }}">
                        @csrf
                        <button class="rounded-xl bg-gold-500 px-4 py-2.5 text-sm font-bold text-ink-950 hover:bg-gold-400" @if (! $profileCompleto) disabled @endif>
                            Gerar declarações e proposta
                        </button>
                    </form>
                    <a href="{{ route('participacoes.declaracoes.preview', [$participacao, 'unificada']) }}" target="_blank" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">Ver unificada</a>
                    <a href="{{ route('participacoes.declaracoes.preview', [$participacao, 'proposta']) }}" target="_blank" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">Ver proposta</a>
                    @if ($profile && in_array($profile->porte_empresa, ['MEI', 'ME', 'EPP'], true))
                        <a href="{{ route('participacoes.declaracoes.preview', [$participacao, 'me-epp']) }}" target="_blank" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">Ver ME/EPP</a>
                    @endif
                </div>
                <form method="GET" action="{{ route('participacoes.zip', $participacao) }}" class="mt-5">
                    <button class="w-full rounded-xl bg-ink-900 px-4 py-3 text-sm font-bold text-white hover:bg-ink-800">
                        Baixar dossiê completo (.ZIP)
                    </button>
                </form>
                <p class="mt-2 text-[11px] text-slate-500">Pastas 01 a 05 + <code>00_CHECKLIST_RESUMO.txt</code>. Download autenticado e restrito ao seu tenant.</p>
            </div>
        </section>
    </div>
@endsection
