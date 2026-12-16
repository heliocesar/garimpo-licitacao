@extends('layouts.app')

@section('title', 'Assinantes')
@section('heading', 'Assinantes')
@section('subheading', 'Super admin · ativar, bloquear, plano e expiração')

@section('content')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Empresa</th>
                        <th class="px-4 py-3">Acesso</th>
                        <th class="px-4 py-3">Plano</th>
                        <th class="px-4 py-3">Expira em</th>
                        <th class="px-4 py-3">Uso</th>
                        <th class="px-4 py-3">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tenants as $tenant)
                        <tr>
                            <td class="px-4 py-4 align-top">
                                <p class="font-bold text-ink-900">{{ $tenant->nome_empresa }}</p>
                                <p class="text-xs text-slate-500">{{ optional($tenant->users->first())->email }}</p>
                                <p class="text-xs text-slate-400">{{ $tenant->cnpj ?: 'sem CNPJ' }} · {{ $tenant->whatsapp_alerta ?: 'sem WhatsApp' }}</p>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $tenant->ativo ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $tenant->ativo ? 'Ativo' : 'Bloqueado' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="plano" class="rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                        <option value="trial" @if ($tenant->plano === 'trial') selected @endif>trial</option>
                                        <option value="pro" @if ($tenant->plano === 'pro') selected @endif>pro</option>
                                    </select>
                                    <button class="text-xs font-bold text-gold-700">OK</button>
                                </form>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" class="space-y-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="date" name="expira_em" value="{{ optional($tenant->expira_em)->format('Y-m-d') }}"
                                           class="rounded-lg border border-slate-200 px-2 py-1 text-xs">
                                    <div class="flex gap-1">
                                        <button name="estender_dias" value="7" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold">+7d</button>
                                        <button name="estender_dias" value="30" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold">+30d</button>
                                        <button class="text-[11px] font-bold text-gold-700">Salvar</button>
                                    </div>
                                </form>
                            </td>
                            <td class="px-4 py-4 align-top text-xs text-slate-500">
                                {{ $tenant->filtros_count }} filtro(s)<br>
                                {{ $tenant->oportunidades_count }} oportunidade(s)
                            </td>
                            <td class="px-4 py-4 align-top">
                                <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="ativo" value="{{ $tenant->ativo ? 0 : 1 }}">
                                    <button class="rounded-lg px-3 py-1.5 text-xs font-bold {{ $tenant->ativo ? 'text-rose-600 hover:bg-rose-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                        {{ $tenant->ativo ? 'Bloquear' : 'Ativar' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">Nenhum assinante cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
