@extends('layouts.app')

@section('title', $documento->exists ? 'Editar documento' : 'Enviar documento')
@section('heading', $documento->exists ? 'Editar documento' : 'Enviar ao cofre')
@section('subheading', 'Arquivo fica em storage privado do tenant · download só autenticado')

@section('content')
    @php
        $formDocumento = [
            'tipo' => old('tipo_documento', $documento->tipo_documento),
            'nome' => old('nome_exibicao', $documento->nome_exibicao),
            'semValidade' => (bool) old('sem_validade', $documento->sem_validade),
            'tipos' => $tipos,
        ];
    @endphp
    <form method="POST"
          action="{{ $documento->exists ? route('documentos.update', $documento) : route('documentos.store') }}"
          enctype="multipart/form-data"
          class="mx-auto max-w-2xl space-y-6"
          x-data="formDocumento(@json($formDocumento))">
        @csrf
        @if ($documento->exists)
            @method('PUT')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <label class="mb-1 block text-xs font-medium text-slate-600">Tipo de documento</label>
            <select name="tipo_documento" x-model="tipo" @change="aoTrocarTipo()" required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                <option value="">Selecione</option>
                @foreach ($tipos as $chave => $meta)
                    <option value="{{ $chave }}">{{ $categorias[$meta['categoria']] ?? $meta['categoria'] }} — {{ $meta['nome'] }}</option>
                @endforeach
            </select>
            <input type="hidden" name="categoria" :value="categoria">

            <label class="mb-1 mt-4 block text-xs font-medium text-slate-600">Nome de exibição</label>
            <input type="text" name="nome_exibicao" x-model="nome" required
                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <label class="mb-1 block text-xs font-medium text-slate-600">
                Arquivo {{ $documento->exists ? '(envie outro para substituir)' : '' }}
            </label>
            <input type="file" name="arquivo" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                   @if (! $documento->exists) required @endif
                   class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
            <p class="mt-2 text-[11px] text-slate-500">PDF, JPG, PNG, WEBP, DOC ou DOCX · até 12 MB. O arquivo não fica em pasta pública.</p>
            @if ($documento->exists)
                <p class="mt-2 text-xs text-slate-600">Atual: <span class="font-medium">{{ $documento->arquivo_nome_original }}</span></p>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" name="sem_validade" value="1" x-model="semValidade" class="rounded text-gold-600">
                Documento sem validade (contrato social, cartão CNPJ recente, etc.)
            </label>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Data de emissão</label>
                    <input type="date" name="data_emissao" value="{{ old('data_emissao', optional($documento->data_emissao)->format('Y-m-d')) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Data de validade</label>
                    <input type="date" name="data_validade" :disabled="semValidade"
                           value="{{ old('data_validade', optional($documento->data_validade)->format('Y-m-d')) }}"
                           class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2 disabled:bg-slate-50">
                </div>
            </div>
            <label class="mb-1 mt-4 block text-xs font-medium text-slate-600">Observações internas</label>
            <textarea name="observacoes" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none ring-gold-500/30 focus:ring-2">{{ old('observacoes', $documento->observacoes) }}</textarea>
        </section>

        <div class="flex gap-3">
            <button class="rounded-xl bg-gold-500 px-5 py-2.5 text-sm font-bold text-ink-950 hover:bg-gold-400">
                {{ $documento->exists ? 'Salvar alterações' : 'Guardar no cofre' }}
            </button>
            <a href="{{ route('documentos.index') }}" class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-600">Cancelar</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    function formDocumento(estado) {
        return {
            tipo: estado.tipo || '',
            tipos: estado.tipos || {},
            nome: estado.nome || '',
            semValidade: !!estado.semValidade,
            categoria: '',
            aoTrocarTipo: function () {
                if (this.tipos[this.tipo]) {
                    this.categoria = this.tipos[this.tipo].categoria;
                    if (!this.nome) {
                        this.nome = this.tipos[this.tipo].nome;
                    }
                }
            },
            init: function () {
                this.aoTrocarTipo();
            }
        };
    }
</script>
@endpush
