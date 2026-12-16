@extends('layouts.app')

@section('title', 'Perfil da empresa')
@section('heading', 'Perfil da empresa licitante')
@section('subheading', 'Dados cadastrais usados nas declarações, proposta comercial e dossiê de habilitação')

@section('content')
    <form method="POST" action="{{ route('empresa.perfil.update') }}" class="space-y-6" x-data="{ porte: '{{ old('porte_empresa', $profile->porte_empresa ?: 'EPP') }}' }">
        @csrf
        @method('PUT')

        @if (! $profile->exists)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Complete o cadastro da empresa. Sem esses dados o dossiê não consegue preencher declarações automaticamente.
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-ink-900">Identificação</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Razão social</label>
                    <input type="text" name="razao_social" required value="{{ old('razao_social', $profile->razao_social) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Nome fantasia</label>
                    <input type="text" name="nome_fantasia" value="{{ old('nome_fantasia', $profile->nome_fantasia) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">CNPJ</label>
                    <input type="text" name="cnpj" required value="{{ old('cnpj', $profile->cnpj) }}" placeholder="00.000.000/0000-00"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Inscrição estadual</label>
                    <input type="text" name="inscricao_estadual" value="{{ old('inscricao_estadual', $profile->inscricao_estadual) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Inscrição municipal</label>
                    <input type="text" name="inscricao_municipal" value="{{ old('inscricao_municipal', $profile->inscricao_municipal) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Porte</label>
                    <select name="porte_empresa" x-model="porte" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                        @foreach ($portes as $valor => $rotulo)
                            <option value="{{ $valor }}">{{ $rotulo }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-slate-500" x-show="['MEI','ME','EPP'].indexOf(porte) !== -1">
                        MEI/ME/EPP: benefícios da LC 123/2006 e, em várias dispensas, dispensa de balanço (art. 69, §1º, Lei 14.133).
                    </p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-ink-900">Endereço e contato</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2 lg:col-span-4">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Endereço completo</label>
                    <input type="text" name="endereco_completo" required value="{{ old('endereco_completo', $profile->endereco_completo) }}"
                           placeholder="Rua, número, complemento, bairro"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div class="lg:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Cidade</label>
                    <input type="text" name="cidade" required value="{{ old('cidade', $profile->cidade) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">UF</label>
                    <select name="uf" required class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                        <option value="">Selecione</option>
                        @foreach ($ufs as $sigla => $nome)
                            <option value="{{ $sigla }}" @if (old('uf', $profile->uf) === $sigla) selected @endif>{{ $sigla }} — {{ $nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">CEP</label>
                    <input type="text" name="cep" required value="{{ old('cep', $profile->cep) }}" placeholder="00000-000"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Telefone</label>
                    <input type="text" name="telefone" required value="{{ old('telefone', $profile->telefone) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">E-mail corporativo</label>
                    <input type="email" name="email_corporativo" required value="{{ old('email_corporativo', $profile->email_corporativo) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-ink-900">Representante legal</h2>
            <p class="mt-1 text-xs text-slate-500">Quem assina proposta, declarações e o protocolo no órgão.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Nome completo</label>
                    <input type="text" name="representante_nome" required value="{{ old('representante_nome', $profile->representante_nome) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">CPF</label>
                    <input type="text" name="representante_cpf" required value="{{ old('representante_cpf', $profile->representante_cpf) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">RG</label>
                    <input type="text" name="representante_rg" value="{{ old('representante_rg', $profile->representante_rg) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Cargo</label>
                    <input type="text" name="representante_cargo" required value="{{ old('representante_cargo', $profile->representante_cargo) }}"
                           placeholder="Sócio-administrador, procurador..."
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-bold text-ink-900">Dados bancários</h2>
            <p class="mt-1 text-xs text-slate-500">Opcional. Banco, agência, conta e PIX para a minuta da proposta.</p>
            <textarea name="dados_bancarios" rows="4" class="mt-3 w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">{{ old('dados_bancarios', $profile->dados_bancarios) }}</textarea>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button class="rounded-xl bg-gold-500 px-5 py-2.5 text-sm font-bold text-ink-950 hover:bg-gold-400">Salvar perfil</button>
            <a href="{{ route('documentos.index') }}" class="text-sm font-semibold text-slate-600 hover:text-ink-900">Ir para o cofre de documentos →</a>
        </div>
    </form>
@endsection
