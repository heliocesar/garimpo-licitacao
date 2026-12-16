<?php

namespace App\Services;

use App\Models\LicitacaoParticipacao;
use App\Models\LicitacaoParticipacaoItem;
use App\Support\Catalogos;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class DossieZipService
{
    const DISK = 'private';

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return string caminho relativo no disco private
     */
    public function montar(LicitacaoParticipacao $participacao)
    {
        $participacao->load(['tenant.profile', 'licitacao', 'itens.documento']);

        $dir = 'tenants/'.$participacao->tenant_id.'/dossies/'.$participacao->id;
        Storage::disk(self::DISK)->makeDirectory($dir);

        $zipRelativo = $dir.'/dossie_completo.zip';
        $zipAbsoluto = Storage::disk(self::DISK)->path($zipRelativo);

        if (is_file($zipAbsoluto)) {
            @unlink($zipAbsoluto);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipAbsoluto, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Não foi possível criar o arquivo ZIP do dossiê.');
        }

        foreach (Catalogos::pastasDossie() as $pasta) {
            $zip->addEmptyDir($pasta);
        }

        $incluidos = [];
        $pendencias = [];

        foreach ($participacao->itens as $item) {
            $pasta = Catalogos::pastaDossie($item->categoria);
            $arquivo = $this->resolverArquivoItem($participacao, $item);

            if ($arquivo === null) {
                if ($item->obrigatorio && ! in_array($item->status, [
                    LicitacaoParticipacaoItem::STATUS_ATENDIDO,
                    LicitacaoParticipacaoItem::STATUS_GERADO_AUTOMATICO,
                ], true)) {
                    $pendencias[] = sprintf(
                        '- [%s] %s (%s)',
                        strtoupper($item->status),
                        $item->nome_requisito,
                        $item->rotuloCategoria()
                    );
                }
                continue;
            }

            [$origemAbs, $nomeZip] = $arquivo;
            $entrada = $pasta.'/'.$nomeZip;
            if ($zip->addFile($origemAbs, $entrada)) {
                $incluidos[] = $entrada;
            }
        }

        $this->anexarGerados($participacao, $zip, $incluidos);

        $checklist = $this->montarChecklist($participacao, $incluidos, $pendencias);
        $zip->addFromString('00_CHECKLIST_RESUMO.txt', $checklist);

        $zip->close();

        $participacao->zip_path = $zipRelativo;
        $participacao->save();

        return $zipRelativo;
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function download(LicitacaoParticipacao $participacao)
    {
        if (! $participacao->zip_path || ! Storage::disk(self::DISK)->exists($participacao->zip_path)) {
            $this->montar($participacao);
            $participacao->refresh();
        }

        $nome = 'dossie-'.$this->slugArquivo(optional($participacao->licitacao)->numero_controle_pncp ?: $participacao->id).'.zip';

        return Storage::disk(self::DISK)->download($participacao->zip_path, $nome, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  \App\Models\LicitacaoParticipacaoItem  $item
     * @return array{0: string, 1: string}|null
     */
    protected function resolverArquivoItem(LicitacaoParticipacao $participacao, LicitacaoParticipacaoItem $item)
    {
        if ($item->documento && $item->documento->tenant_id === $participacao->tenant_id) {
            $abs = Storage::disk(self::DISK)->path($item->documento->arquivo_path);
            if (is_file($abs)) {
                $ext = pathinfo($item->documento->arquivo_nome_original, PATHINFO_EXTENSION) ?: 'pdf';

                return [$abs, $this->nomeSeguro($item->nome_requisito, $ext)];
            }
        }

        return null;
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  \ZipArchive  $zip
     * @param  array<int, string>  $incluidos
     * @return void
     */
    protected function anexarGerados(LicitacaoParticipacao $participacao, ZipArchive $zip, array &$incluidos)
    {
        $dir = 'tenants/'.$participacao->tenant_id.'/dossies/'.$participacao->id.'/gerados';
        $arquivos = Storage::disk(self::DISK)->files($dir);
        $pasta = Catalogos::pastaDossie('outros');

        foreach ($arquivos as $relativo) {
            $abs = Storage::disk(self::DISK)->path($relativo);
            $entrada = $pasta.'/'.basename($relativo);
            if (is_file($abs) && $zip->addFile($abs, $entrada) && ! in_array($entrada, $incluidos, true)) {
                $incluidos[] = $entrada;
            }
        }
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  array<int, string>  $incluidos
     * @param  array<int, string>  $pendencias
     * @return string
     */
    protected function montarChecklist(LicitacaoParticipacao $participacao, array $incluidos, array $pendencias)
    {
        $licitacao = $participacao->licitacao;
        $analise = $participacao->requisitos_ia_json ?: [];
        $profile = optional($participacao->tenant)->profile;
        $linhas = [];

        $linhas[] = 'GARIMPO LICITAÇÃO — CHECKLIST DO DOSSIÊ';
        $linhas[] = str_repeat('=', 56);
        $linhas[] = 'Empresa: '.optional($participacao->tenant)->nome_empresa;
        $linhas[] = 'CNPJ: '.optional($profile)->cnpj;
        $linhas[] = 'Órgão: '.optional($licitacao)->orgao_nome;
        $linhas[] = 'Número PNCP: '.optional($licitacao)->numero_controle_pncp;
        $linhas[] = 'UF/Município: '.trim(optional($licitacao)->uf.' / '.optional($licitacao)->municipio, ' /');
        $linhas[] = 'Objeto: '.($analise['resumo_objeto'] ?? optional($licitacao)->objeto_compra);
        $linhas[] = 'Portal de disputa: '.($analise['portal_disputa'] ?? 'não identificado');
        $linhas[] = 'Link de disputa: '.($analise['link_disputa'] ?? optional($licitacao)->link_pncp ?: 'não informado');
        $linhas[] = 'Data da sessão: '.($analise['data_sessao'] ?? 'não identificada');
        $linhas[] = 'Valor da proposta: '.($participacao->valor_proposta !== null
            ? 'R$ '.number_format((float) $participacao->valor_proposta, 2, ',', '.')
            : 'não informado');
        $linhas[] = 'Prazo de entrega: '.($participacao->prazo_entrega ?: 'não informado');
        $linhas[] = 'Status do dossiê: '.$participacao->status;
        $linhas[] = 'Gerado em: '.now()->timezone(config('app.timezone'))->format('d/m/Y H:i');
        $linhas[] = '';
        $linhas[] = 'ARQUIVOS INCLUÍDOS';
        $linhas[] = str_repeat('-', 56);
        foreach ($incluidos as $arquivo) {
            $linhas[] = $arquivo;
        }
        if ($incluidos === []) {
            $linhas[] = '(nenhum arquivo anexado)';
        }
        $linhas[] = '';
        $linhas[] = 'PENDÊNCIAS';
        $linhas[] = str_repeat('-', 56);
        if ($pendencias === []) {
            $linhas[] = 'Nenhuma pendência obrigatória identificada.';
        } else {
            $linhas = array_merge($linhas, $pendencias);
        }
        $linhas[] = '';
        $linhas[] = 'Confira o edital original antes do protocolo. Este dossiê é um organizador, não substitui a leitura do instrumento convocatório.';

        return implode("\n", $linhas)."\n";
    }

    /**
     * @param  string  $nome
     * @param  string  $ext
     * @return string
     */
    protected function nomeSeguro($nome, $ext)
    {
        $base = $this->slugArquivo($nome);

        return $base.'.'.ltrim(strtolower($ext), '.');
    }

    /**
     * @param  mixed  $valor
     * @return string
     */
    protected function slugArquivo($valor)
    {
        $slug = Str::slug((string) $valor, '_');

        return $slug !== '' ? $slug : 'documento';
    }
}
