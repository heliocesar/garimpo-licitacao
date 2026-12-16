@extends('layouts.app')

@section('title', 'Dossiês')
@section('heading', 'Dossiês de participação')
@section('subheading', 'Salas de preparação isoladas por tenant · um dossiê por licitação')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-slate-500">{{ $participacoes->total() }} dossiê(s)</p>
        <a href="{{ route('oportunidades.index') }}" class="rounded-xl bg-gold-500 px-4 py-2 text-sm font-bold text-ink-950 hover:bg-gold-400">Escolher licitação</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Licitação</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Checklist</th>
                    <th class="px-4 py-3">Proposta</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($participacoes as $item)
                    @php $pncp = $item->licitacao; @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-ink-900">{{ optional($pncp)->orgao_nome }}</p>
                            <p class="text-xs text-slate-500">{{ optional($pncp)->numero_controle_pncp }} · {{ optional($pncp)->uf }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                {{ $statusLista[$item->status] ?? $item->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            {{ $item->itens->whereIn('status', ['atendido', 'gerado_automatico'])->count() }}/{{ $item->itens->count() }} atendidos
                        </td>
                        <td class="px-4 py-3 font-semibold">@brl($item->valor_proposta)</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('participacoes.show', $item) }}" class="text-xs font-bold text-gold-700 hover:underline">Abrir sala</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                            Nenhum dossiê ainda. Na listagem de oportunidades, clique em <strong>Participar / Montar Dossiê</strong>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $participacoes->links() }}</div>
@endsection
