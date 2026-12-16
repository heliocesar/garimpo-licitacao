<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PncpConsultaService
{
    const BASE_URL = 'https://pncp.gov.br/api/consulta/v1/contratacoes/proposta';

    /**
     * Consulta contratações com proposta no intervalo, na API oficial do PNCP.
     * Só devolve itens quando a resposta HTTP é exatamente 200.
     *
     * @param  int  $modalidade
     * @param  string|null  $uf
     * @param  string  $dataInicial  Ymd
     * @param  string  $dataFinal  Ymd
     * @param  int  $pagina
     * @param  int  $tamanho
     * @return array<string, mixed>
     */
    public function buscarPropostas($modalidade, $uf, $dataInicial, $dataFinal, $pagina, $tamanho = 10)
    {
        $tamanho = max(10, (int) $tamanho);
        $query = [
            'dataInicial' => $dataInicial,
            'dataFinal' => $dataFinal,
            'codigoModalidadeContratacao' => (int) $modalidade,
            'pagina' => max(1, (int) $pagina),
            'tamanhoPagina' => $tamanho,
        ];

        if ($uf) {
            $query['uf'] = strtoupper($uf);
        }

        $response = Http::timeout(25)
            ->retry(2, 1000)
            ->withOptions([
                'http_errors' => false,
                'version' => 1.1,
                'curl' => [
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                ],
            ])
            ->withHeaders([
                'Accept' => 'application/json',
                'Accept-Language' => 'pt-BR,pt;q=0.9',
                'User-Agent' => 'GarimpoLicitacao/1.0',
            ])
            ->get(self::BASE_URL, $query);

        if ($response->status() !== 200) {
            Log::warning('Resposta PNCP descartada: HTTP diferente de 200 na API oficial.', [
                'http_status' => $response->status(),
                'url' => self::BASE_URL,
                'modalidade' => (int) $modalidade,
                'uf' => $uf,
                'pagina' => (int) $pagina,
            ]);

            throw new \RuntimeException('PNCP consulta HTTP '.$response->status());
        }

        $json = $response->json();

        if (! is_array($json)) {
            Log::warning('Resposta PNCP HTTP 200 sem JSON de contratações.', [
                'url' => self::BASE_URL,
                'modalidade' => (int) $modalidade,
                'pagina' => (int) $pagina,
            ]);

            return [
                'items' => [],
                'total' => 0,
                'total_paginas' => 0,
                'fonte_oficial' => false,
            ];
        }

        $items = isset($json['data']) && is_array($json['data']) ? $json['data'] : [];

        return [
            'items' => $items,
            'total' => (int) ($json['totalRegistros'] ?? 0),
            'total_paginas' => (int) ($json['totalPaginas'] ?? 0),
            'fonte_oficial' => true,
        ];
    }
}
