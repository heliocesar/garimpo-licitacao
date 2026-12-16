@extends('pdf.layout')
@section('title', 'Declaração de Enquadramento ME/EPP')

@section('content')
    <h1>Declaração de Enquadramento — MEI / ME / EPP</h1>
    <p class="center small">Lei Complementar nº 123/2006 · Lei nº 14.133/2021, art. 4º</p>

    <div class="meta">
        <strong>Órgão:</strong> {{ optional($licitacao)->orgao_nome }}<br>
        <strong>Número PNCP / processo:</strong> {{ optional($licitacao)->numero_controle_pncp }}<br>
        <strong>Objeto:</strong> {{ $resumo_objeto }}
    </div>

    <p>
        <strong>{{ $profile->razao_social }}</strong>, CNPJ {{ $profile->cnpj }}, com sede em
        {{ $profile->endereco_completo }}, {{ $profile->cidade }}/{{ $profile->uf }},
        neste ato representada por {{ $profile->representante_nome }}, {{ $profile->representante_cargo }},
        CPF {{ $profile->representante_cpf }}, declara, sob as penas da lei, que:
    </p>

    <p>
        Enquadra-se como <strong>{{ $profile->porte_empresa }}</strong> nos termos da Lei Complementar nº 123/2006,
        não se enquadrando nas vedações do art. 3º, §4º, da referida lei, e deseja usufruir dos benefícios
        legais aplicáveis às microempresas e empresas de pequeno porte nas licitações públicas,
        inclusive o tratamento favorecido previsto no art. 4º da Lei nº 14.133/2021.
    </p>

    <p>
        Declara ainda que o faturamento da empresa não excede os limites legais do respectivo enquadramento
        e que comunicará qualquer alteração de porte que impacte o direito ao benefício.
    </p>

    <p class="center">{{ $cidade_data }}</p>

    <div class="assinatura">
        <div class="linha"></div>
        <strong>{{ $profile->representante_nome }}</strong><br>
        {{ $profile->representante_cargo }}<br>
        CPF {{ $profile->representante_cpf }}
    </div>
@endsection
