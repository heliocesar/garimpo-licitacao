<?php

namespace App\Services;

use App\Models\LicitacaoParticipacao;
use App\Models\LicitacaoParticipacaoItem;
use App\Models\TenantDocument;
use App\Support\Catalogos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;

class EditalAnalyzerService
{
    const DISK = 'private';
    const LIMITE_CARACTERES = 60000;

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  string|null  $url
     * @param  \Illuminate\Http\UploadedFile|null  $pdf
     * @return array<string, mixed>
     */
    public function analisar(LicitacaoParticipacao $participacao, $url = null, UploadedFile $pdf = null)
    {
        if ($pdf) {
            $this->guardarPdfEdital($participacao, $pdf);
        }

        if ($url) {
            $participacao->edital_url = $url;
        }

        $texto = $this->obterTexto($participacao, $url, $pdf);
        $participacao->edital_texto_extraido = $texto !== ''
            ? Str::limit($texto, self::LIMITE_CARACTERES, '')
            : $participacao->edital_texto_extraido;
        $participacao->save();

        $analise = $this->interpretarComIa($participacao, (string) $participacao->edital_texto_extraido);

        if (! $analise) {
            $analise = $this->analisePadraoLei14133($participacao);
        }

        $participacao->requisitos_ia_json = $analise;
        $participacao->save();

        $this->persistirItens($participacao, $analise);
        $this->cruzarComCofre($participacao);
        $participacao->load('itens');
        $participacao->sincronizarStatusPeloChecklist();

        return $analise;
    }

    /**
     * Recruza o checklist já salvo com o cofre atual (após upload de documento).
     *
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return void
     */
    public function recuzarCofre(LicitacaoParticipacao $participacao)
    {
        $this->cruzarComCofre($participacao);
        $participacao->load('itens.documento');
        $participacao->sincronizarStatusPeloChecklist();
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  \Illuminate\Http\UploadedFile  $pdf
     * @return void
     */
    protected function guardarPdfEdital(LicitacaoParticipacao $participacao, UploadedFile $pdf)
    {
        if ($participacao->edital_arquivo_path) {
            Storage::disk(self::DISK)->delete($participacao->edital_arquivo_path);
        }

        $dir = 'tenants/'.$participacao->tenant_id.'/dossies/'.$participacao->id;
        $path = $pdf->storeAs($dir, 'edital.'.strtolower($pdf->getClientOriginalExtension() ?: 'pdf'), self::DISK);
        $participacao->edital_arquivo_path = $path;
        $participacao->save();
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  string|null  $url
     * @param  \Illuminate\Http\UploadedFile|null  $pdf
     * @return string
     */
    protected function obterTexto(LicitacaoParticipacao $participacao, $url, UploadedFile $pdf = null)
    {
        if ($pdf) {
            return $this->extrairPdf($pdf->getRealPath());
        }

        if ($participacao->edital_arquivo_path) {
            $abs = Storage::disk(self::DISK)->path($participacao->edital_arquivo_path);
            if (is_file($abs)) {
                $texto = $this->extrairPdf($abs);
                if ($texto !== '') {
                    return $texto;
                }
            }
        }

        if ($url) {
            return $this->extrairDeUrl($url);
        }

        return (string) $participacao->edital_texto_extraido;
    }

    /**
     * @param  string  $url
     * @return string
     */
    protected function extrairDeUrl($url)
    {
        try {
            $response = Http::timeout(45)
                ->withHeaders(['User-Agent' => 'GarimpoLicitacao/1.0'])
                ->get($url);

            if (! $response->successful()) {
                return '';
            }

            $body = $response->body();
            $tipo = strtolower($response->header('Content-Type') ?: '');

            if (strpos($tipo, 'pdf') !== false || Str::startsWith($body, '%PDF')) {
                $tmp = tempnam(sys_get_temp_dir(), 'edital_').'.pdf';
                file_put_contents($tmp, $body);
                $texto = $this->extrairPdf($tmp);
                @unlink($tmp);

                return $texto;
            }

            $html = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $body)), ENT_QUOTES, 'UTF-8');

            return trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n{3,}/", "\n\n", $html)));
        } catch (\Throwable $e) {
            Log::warning('Falha ao baixar edital: '.$e->getMessage());

            return '';
        }
    }

    /**
     * @param  string  $caminho
     * @return string
     */
    protected function extrairPdf($caminho)
    {
        if (! is_file($caminho)) {
            return '';
        }

        $texto = $this->extrairComPdftotext($caminho);
        if ($texto !== '') {
            return $texto;
        }

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($caminho);
            $texto = trim((string) $pdf->getText());

            return $texto;
        } catch (\Throwable $e) {
            Log::warning('pdfparser falhou: '.$e->getMessage());

            return '';
        }
    }

    /**
     * @param  string  $caminho
     * @return string
     */
    protected function extrairComPdftotext($caminho)
    {
        if (! $this->comandoExiste('pdftotext')) {
            return '';
        }

        $saida = [];
        $codigo = 0;
        exec('pdftotext -layout -enc UTF-8 '.escapeshellarg($caminho).' - 2>/dev/null', $saida, $codigo);

        if ($codigo !== 0) {
            return '';
        }

        return trim(implode("\n", $saida));
    }

    /**
     * @param  string  $binario
     * @return bool
     */
    protected function comandoExiste($binario)
    {
        $saida = [];
        $codigo = 1;
        exec('command -v '.escapeshellarg($binario).' 2>/dev/null', $saida, $codigo);

        return $codigo === 0;
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  string  $texto
     * @return array<string, mixed>|null
     */
    protected function interpretarComIa(LicitacaoParticipacao $participacao, $texto)
    {
        $key = (string) config('services.openai.key');
        if ($key === '' || trim($texto) === '') {
            return null;
        }

        $trechos = $this->trechosRelevantes($texto);
        $tipos = implode(', ', array_keys(Catalogos::tiposDocumento()));
        $categorias = implode(', ', array_keys(Catalogos::categoriasDocumento()));
        $pncp = $participacao->licitacao;
        $objetoPncp = $pncp ? Str::limit((string) $pncp->objeto_compra, 500) : '';

        $prompt = <<<PROMPT
Você é um especialista em licitações públicas brasileiras (Lei 14.133/2021).
Analise o texto do edital/aviso/termo de referência e responda SOMENTE um JSON válido, sem markdown, com exatamente estas chaves:
{
  "resumo_objeto": "string",
  "portal_disputa": "string ou null",
  "link_disputa": "string URL ou null",
  "data_sessao": "string (data/hora como no edital) ou null",
  "documentos_exigidos": [
    {
      "nome_requisito": "string",
      "categoria": "uma de: {$categorias}",
      "tipo_documento_mapeado": "uma de: {$tipos} ou null se não houver equivalente",
      "obrigatorio": true,
      "observacao": "string curta"
    }
  ]
}

Regras:
- Inclua habilitação jurídica, regularidade fiscal/trabalhista, econômico-financeira, técnica e declarações.
- Se o edital dispensar balanço para ME/EPP ou dispensa de pequeno valor, marque balanco_patrimonial com obrigatorio=false.
- Não invente portal/link/data se não aparecer no texto.
- Objeto PNCP (pode complementar o resumo): {$objetoPncp}

TEXTO DO EDITAL:
{$trechos}
PROMPT;

        try {
            $response = Http::timeout((int) config('services.openai.timeout', 90))
                ->withToken($key)
                ->acceptJson()
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => config('services.openai.model', 'gpt-4o-mini'),
                    'temperature' => 0.1,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'Você extrai requisitos de editais brasileiros e responde apenas JSON.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('OpenAI HTTP '.$response->status(), ['body' => $response->body()]);

                return null;
            }

            $conteudo = data_get($response->json(), 'choices.0.message.content');
            $json = json_decode((string) $conteudo, true);

            if (! is_array($json) || empty($json['documentos_exigidos'])) {
                return null;
            }

            return $this->normalizarAnalise($json);
        } catch (\Throwable $e) {
            Log::warning('OpenAI falhou: '.$e->getMessage());

            return null;
        }
    }

    /**
     * @param  string  $texto
     * @return string
     */
    protected function trechosRelevantes($texto)
    {
        $limpo = trim(preg_replace("/[ \t]+/", ' ', $texto));
        if (mb_strlen($limpo) <= self::LIMITE_CARACTERES) {
            return $limpo;
        }

        $chaves = [
            'habilita', 'regularidade', 'qualifica', 'declara', 'documentos exigidos',
            'proposta', 'sessão', 'sessao', 'portal', 'comprasnet', 'bnc', 'licitanet',
            'dispensa', 'anexo', 'credenciamento', 'me/epp', 'fgts', 'cndt', 'pgfn',
        ];

        $blocos = [];
        $lower = mb_strtolower($limpo);
        foreach ($chaves as $chave) {
            $pos = mb_strpos($lower, $chave);
            if ($pos === false) {
                continue;
            }
            $ini = max(0, $pos - 400);
            $blocos[] = mb_substr($limpo, $ini, 1800);
        }

        $juntado = implode("\n\n---\n\n", $blocos);
        if ($juntado === '') {
            return mb_substr($limpo, 0, self::LIMITE_CARACTERES);
        }

        $cabeca = mb_substr($limpo, 0, 4000);

        return Str::limit($cabeca."\n\n".$juntado, self::LIMITE_CARACTERES, '');
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return array<string, mixed>
     */
    protected function analisePadraoLei14133(LicitacaoParticipacao $participacao)
    {
        $pncp = $participacao->licitacao;
        $docs = [];

        foreach (Catalogos::checklistLei14133() as $item) {
            $docs[] = [
                'nome_requisito' => $item['nome'],
                'categoria' => $item['categoria'],
                'tipo_documento_mapeado' => $item['tipo'],
                'obrigatorio' => $item['obrigatorio'],
                'observacao' => $item['dica'].' (checklist padrão Lei 14.133 — IA indisponível ou sem texto de edital)',
            ];
        }

        return [
            'resumo_objeto' => $pncp ? $pncp->objeto_compra : null,
            'portal_disputa' => null,
            'link_disputa' => $pncp ? $pncp->link_pncp : null,
            'data_sessao' => $pncp && $pncp->data_encerramento
                ? $pncp->data_encerramento->timezone(config('app.timezone'))->format('d/m/Y H:i')
                : null,
            'documentos_exigidos' => $docs,
            'origem' => 'padrao_lei_14133',
        ];
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    protected function normalizarAnalise(array $json)
    {
        $tipos = Catalogos::tiposDocumento();
        $categorias = Catalogos::categoriasDocumento();
        $exigidos = [];

        foreach ($json['documentos_exigidos'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $tipo = $item['tipo_documento_mapeado'] ?? null;
            if ($tipo && ! isset($tipos[$tipo])) {
                $tipo = $this->mapearTipoPorNome((string) ($item['nome_requisito'] ?? ''));
            }
            $categoria = $item['categoria'] ?? null;
            if (! $categoria || ! isset($categorias[$categoria])) {
                $categoria = $tipo && isset($tipos[$tipo]) ? $tipos[$tipo]['categoria'] : 'outros';
            }

            $exigidos[] = [
                'nome_requisito' => (string) ($item['nome_requisito'] ?? 'Documento de habilitação'),
                'categoria' => $categoria,
                'tipo_documento_mapeado' => $tipo,
                'obrigatorio' => array_key_exists('obrigatorio', $item) ? (bool) $item['obrigatorio'] : true,
                'observacao' => isset($item['observacao']) ? (string) $item['observacao'] : null,
            ];
        }

        return [
            'resumo_objeto' => $json['resumo_objeto'] ?? null,
            'portal_disputa' => $json['portal_disputa'] ?? null,
            'link_disputa' => $json['link_disputa'] ?? null,
            'data_sessao' => $json['data_sessao'] ?? null,
            'documentos_exigidos' => $exigidos,
            'origem' => 'ia_edital',
        ];
    }

    /**
     * @param  string  $nome
     * @return string|null
     */
    protected function mapearTipoPorNome($nome)
    {
        $n = Str::lower(Str::ascii($nome));
        $mapa = [
            'cartao_cnpj' => ['cnpj', 'comprovante de inscricao'],
            'contrato_social' => ['contrato social', 'ato constitutiv', 'requerimento de empresario'],
            'doc_representante' => ['rg', 'identidade', 'cpf do representante'],
            'procuracao' => ['procuracao'],
            'cnd_federal' => ['federal', 'pgfn', 'receita federal', 'divida ativa da uniao'],
            'cnd_estadual' => ['estadual', 'icms'],
            'cnd_municipal' => ['municipal', 'iss'],
            'crf_fgts' => ['fgts', 'crf'],
            'cndt_trabalhista' => ['cndt', 'trabalhista'],
            'certidao_falencia' => ['falencia', 'recuperacao judicial'],
            'balanco_patrimonial' => ['balanco', 'demonstracoes contabil'],
            'atestado_capacidade_tecnica' => ['atestado', 'capacidade tecnica', 'acervo'],
            'declaracao_mei_me_epp' => ['enquadramento', 'mei', 'microempresa', 'epp', 'lc 123'],
            'declaracao_inexistencia_fato_impeditivo' => ['fato impeditivo'],
            'declaracao_cumprimento_art7' => ['menor', 'art. 7', 'artigo 7'],
        ];

        foreach ($mapa as $tipo => $termos) {
            foreach ($termos as $termo) {
                if (strpos($n, $termo) !== false) {
                    return $tipo;
                }
            }
        }

        return null;
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  array<string, mixed>  $analise
     * @return void
     */
    protected function persistirItens(LicitacaoParticipacao $participacao, array $analise)
    {
        $participacao->itens()->delete();
        $origem = ($analise['origem'] ?? 'ia_edital') === 'padrao_lei_14133'
            ? LicitacaoParticipacaoItem::ORIGEM_PADRAO_LEI_14133
            : LicitacaoParticipacaoItem::ORIGEM_IA_EDITAL;

        foreach ($analise['documentos_exigidos'] ?? [] as $item) {
            LicitacaoParticipacaoItem::create([
                'participacao_id' => $participacao->id,
                'nome_requisito' => $item['nome_requisito'],
                'categoria' => $item['categoria'],
                'tipo_documento' => $item['tipo_documento_mapeado'] ?? null,
                'obrigatorio' => $item['obrigatorio'] ?? true,
                'origem' => $origem,
                'status' => LicitacaoParticipacaoItem::STATUS_PENDENTE,
                'observacao_ia' => $item['observacao'] ?? null,
            ]);
        }
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return void
     */
    protected function cruzarComCofre(LicitacaoParticipacao $participacao)
    {
        $docs = TenantDocument::query()
            ->where('tenant_id', $participacao->tenant_id)
            ->get()
            ->groupBy('tipo_documento');

        $itens = $participacao->itens()->get();

        foreach ($itens as $item) {
            if ($item->status === LicitacaoParticipacaoItem::STATUS_GERADO_AUTOMATICO) {
                continue;
            }

            $tipo = $item->tipo_documento;
            $candidatos = $tipo ? $docs->get($tipo, collect()) : collect();

            if ($candidatos->isEmpty()) {
                $item->tenant_document_id = null;
                $item->status = LicitacaoParticipacaoItem::STATUS_PENDENTE;
                $item->save();
                continue;
            }

            $escolhido = $this->melhorDocumento($candidatos);
            $item->tenant_document_id = $escolhido->id;

            if ($escolhido->status_validade === TenantDocument::STATUS_VENCIDO) {
                $item->status = LicitacaoParticipacaoItem::STATUS_VENCIDO;
            } else {
                $item->status = LicitacaoParticipacaoItem::STATUS_ATENDIDO;
            }

            $item->save();
        }
    }

    /**
     * @param  \Illuminate\Support\Collection  $candidatos
     * @return \App\Models\TenantDocument
     */
    protected function melhorDocumento($candidatos)
    {
        $ordem = [
            TenantDocument::STATUS_VALIDO => 0,
            TenantDocument::STATUS_PERMANENTE => 1,
            TenantDocument::STATUS_VENCENDO => 2,
            TenantDocument::STATUS_VENCIDO => 3,
        ];

        return $candidatos->sortBy(function (TenantDocument $doc) use ($ordem) {
            return $ordem[$doc->status_validade] ?? 9;
        })->first();
    }
}
