@extends('pdf.layout')
@section('title', $titulo)

@section('content')
    <h1>{{ $titulo }}</h1>
    <p class="center small">Documento demonstrativo para ambiente de testes do Garimpo Licitação</p>
    <div class="meta">
        <strong>Empresa:</strong> {{ $razao_social }}<br>
        <strong>CNPJ:</strong> {{ $cnpj }}<br>
        <strong>Tipo:</strong> {{ $tipo }}<br>
        <strong>Emissão:</strong> {{ $emissao }} &nbsp; <strong>Validade:</strong> {{ $validade }}
    </div>
    <p>
        Este PDF foi gerado pelo seeder de demonstração. Substitua-o no cofre pelo documento oficial
        (certidão, contrato social, atestado etc.) antes de protocolar um dossiê real.
    </p>
    <p class="center">{{ $cidade_data }}</p>
@endsection
