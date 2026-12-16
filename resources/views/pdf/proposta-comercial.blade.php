@extends('pdf.layout')
@section('title', 'Proposta Comercial Inicial')

@section('content')
    <h1>Proposta Comercial Inicial</h1>

    <div class="meta">
        <strong>À</strong> {{ optional($licitacao)->orgao_nome }}<br>
        <strong>Referência:</strong> {{ optional($licitacao)->numero_controle_pncp }}
        @if (optional($licitacao)->modalidade_nome)
            — {{ $licitacao->modalidade_nome }}
        @endif
        <br>
        <strong>Objeto:</strong> {{ $resumo_objeto }}<br>
        @if ($portal_disputa || $link_disputa)
            <strong>Portal / disputa:</strong> {{ $portal_disputa }} {{ $link_disputa }}
        @endif
    </div>

    <h2>1. Identificação do proponente</h2>
    <p>
        Razão social: {{ $profile->razao_social }}<br>
        Nome fantasia: {{ $profile->nome_fantasia ?: '—' }}<br>
        CNPJ: {{ $profile->cnpj }} &nbsp; Porte: {{ $profile->porte_empresa }}<br>
        Endereço: {{ $profile->endereco_completo }} — {{ $profile->cidade }}/{{ $profile->uf }} — CEP {{ $profile->cep }}<br>
        Telefone: {{ $profile->telefone }} &nbsp; E-mail: {{ $profile->email_corporativo }}<br>
        Inscrição estadual: {{ $profile->inscricao_estadual ?: '—' }} &nbsp;
        Inscrição municipal: {{ $profile->inscricao_municipal ?: '—' }}
    </p>

    <h2>2. Condições da proposta</h2>
    <p>
        Valor global proposto:
        <strong>
            @if ($valor_proposta !== null)
                R$ {{ number_format((float) $valor_proposta, 2, ',', '.') }}
            @else
                a preencher / conforme lances no portal
            @endif
        </strong><br>
        Prazo de entrega / execução: {{ $prazo_entrega }}<br>
        Validade da proposta: <strong>{{ $validade_proposta_dias }} (sessenta) dias</strong>,
        contados da data de sua apresentação, nos termos da Lei 14.133/2021.
    </p>

    <h2>3. Dados bancários</h2>
    <p>{{ $profile->dados_bancarios ?: 'A informar quando da contratação.' }}</p>

    <h2>4. Declaração</h2>
    <p>
        O proponente declara que o valor ofertado compreende todos os custos diretos e indiretos,
        encargos, tributos e demais despesas necessárias à execução do objeto, e que concorda
        com as condições do edital.
    </p>

    <p class="center">{{ $cidade_data }}</p>

    <div class="assinatura">
        <div class="linha"></div>
        <strong>{{ $profile->representante_nome }}</strong><br>
        {{ $profile->representante_cargo }}<br>
        CPF {{ $profile->representante_cpf }}<br>
        {{ $profile->razao_social }}
    </div>
@endsection
