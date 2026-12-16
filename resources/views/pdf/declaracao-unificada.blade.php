@extends('pdf.layout')
@section('title', 'Declaração Unificada Lei 14.133/2021')

@section('content')
    <h1>Declaração Unificada — Lei nº 14.133/2021</h1>

    <div class="meta">
        <strong>Órgão:</strong> {{ optional($licitacao)->orgao_nome }}<br>
        <strong>Número PNCP / processo:</strong> {{ optional($licitacao)->numero_controle_pncp }}<br>
        <strong>Objeto:</strong> {{ $resumo_objeto }}
    </div>

    <p>
        <strong>{{ $profile->razao_social }}</strong>, pessoa jurídica de direito privado,
        inscrita no CNPJ sob o nº <strong>{{ $profile->cnpj }}</strong>, com sede em
        {{ $profile->endereco_completo }}, {{ $profile->cidade }}/{{ $profile->uf }}, CEP {{ $profile->cep }},
        neste ato representada por <strong>{{ $profile->representante_nome }}</strong>,
        {{ $profile->representante_cargo }}, CPF {{ $profile->representante_cpf }}
        @if ($profile->representante_rg)
            , RG {{ $profile->representante_rg }}
        @endif
        , declara, para os devidos fins e sob as penas da lei, que:
    </p>

    <p><strong>1. Ciência do edital.</strong> Tem pleno conhecimento do instrumento convocatório, de seus anexos e de todas as condições para participação, proposta e execução do objeto.</p>

    <p><strong>2. Requisitos de habilitação (art. 63, I, da Lei 14.133/2021).</strong> Atende aos requisitos de habilitação jurídica, fiscal, social, trabalhista e, quando exigidos, econômico-financeira e técnica, e que as informações e documentos apresentados são verídicos.</p>

    <p><strong>3. Não emprego de menor (art. 7º, XXXIII, da Constituição Federal).</strong> Não emprega menor de 18 anos em trabalho noturno, perigoso ou insalubre, e não emprega menor de 16 anos, salvo na condição de aprendiz, a partir de 14 anos.</p>

    <p><strong>4. Inexistência de fatos impeditivos.</strong> Inexistem fatos impeditivos para sua habilitação no presente certame, inclusive os previstos no art. 14 da Lei 14.133/2021, e está ciente da obrigatoriedade de declarar ocorrências posteriores.</p>

    <p><strong>5. Reserva de cargos.</strong> Cumpre as exigências de reserva de cargos para pessoa com deficiência e para reabilitado da Previdência Social, previstas em lei e em outras normas específicas, nos termos do art. 63, IV, da Lei 14.133/2021.</p>

    <p>Por ser verdade, firma a presente.</p>

    <p class="center">{{ $cidade_data }}</p>

    <div class="assinatura">
        <div class="linha"></div>
        <strong>{{ $profile->representante_nome }}</strong><br>
        {{ $profile->representante_cargo }}<br>
        CPF {{ $profile->representante_cpf }}<br>
        {{ $profile->razao_social }}
    </div>
@endsection
