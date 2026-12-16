<?php

namespace App\Services;

use App\Models\LicitacaoParticipacao;
use App\Models\LicitacaoParticipacaoItem;
use App\Models\TenantProfile;
use App\Support\Catalogos;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class DeclaracaoGeneratorService
{
    const DISK = 'private';

    /**
     * Gera PDFs de declarações (e proposta, se houver valor) e marca itens como gerado_automatico.
     *
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return array<int, string> caminhos relativos no disco private
     */
    public function gerar(LicitacaoParticipacao $participacao)
    {
        $participacao->load(['tenant.profile', 'licitacao', 'itens']);
        $profile = optional($participacao->tenant)->profile;

        if (! $profile || ! $profile->estaCompleto()) {
            throw new \RuntimeException('Complete o perfil da empresa (dados cadastrais e representante) antes de gerar as declarações.');
        }

        $dir = 'tenants/'.$participacao->tenant_id.'/dossies/'.$participacao->id.'/gerados';
        Storage::disk(self::DISK)->makeDirectory($dir);

        $contexto = $this->contexto($participacao, $profile);
        $gerados = [];

        $unificada = $this->salvarPdf($dir.'/declaracao_unificada_lei_14133.pdf', 'pdf.declaracao-unificada', $contexto);
        $gerados[] = $unificada;
        $this->marcarItens($participacao, [
            'declaracao_inexistencia_fato_impeditivo',
            'declaracao_cumprimento_art7',
        ], $unificada);

        if (in_array($profile->porte_empresa, ['MEI', 'ME', 'EPP'], true)) {
            $me = $this->salvarPdf($dir.'/declaracao_enquadramento_me_epp.pdf', 'pdf.declaracao-me-epp', $contexto);
            $gerados[] = $me;
            $this->marcarItens($participacao, ['declaracao_mei_me_epp'], $me);
        }

        $proposta = $this->salvarPdf($dir.'/proposta_comercial_inicial.pdf', 'pdf.proposta-comercial', $contexto);
        $gerados[] = $proposta;

        $analise = $participacao->requisitos_ia_json ?: [];
        $analise['arquivos_gerados'] = $gerados;
        $analise['declaracoes_geradas_em'] = now()->toIso8601String();
        $participacao->requisitos_ia_json = $analise;
        $participacao->save();

        $participacao->load('itens');
        $participacao->sincronizarStatusPeloChecklist();

        return $gerados;
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  string  $view
     * @return string PDF binário
     */
    public function previewPdf(LicitacaoParticipacao $participacao, $view)
    {
        $participacao->load(['tenant.profile', 'licitacao']);
        $profile = optional($participacao->tenant)->profile;
        abort_unless($profile, 422, 'Perfil da empresa incompleto.');

        return Pdf::loadView($view, $this->contexto($participacao, $profile))
            ->setPaper('a4')
            ->output();
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  \App\Models\TenantProfile  $profile
     * @return array<string, mixed>
     */
    protected function contexto(LicitacaoParticipacao $participacao, TenantProfile $profile)
    {
        $licitacao = $participacao->licitacao;
        $analise = $participacao->requisitos_ia_json ?: [];
        $hoje = Carbon::now()->timezone(config('app.timezone'))->locale('pt_BR');

        return [
            'profile' => $profile,
            'tenant' => $participacao->tenant,
            'participacao' => $participacao,
            'licitacao' => $licitacao,
            'cidade_data' => trim(($profile->cidade ?: '').'/'.($profile->uf ?: '')).', '.$hoje->translatedFormat('d \d\e F \d\e Y'),
            'data_extenso' => $hoje->translatedFormat('d \d\e F \d\e Y'),
            'valor_proposta' => $participacao->valor_proposta,
            'prazo_entrega' => $participacao->prazo_entrega ?: 'Conforme edital / ordem de serviço',
            'validade_proposta_dias' => 60,
            'resumo_objeto' => $analise['resumo_objeto'] ?? optional($licitacao)->objeto_compra,
            'portal_disputa' => $analise['portal_disputa'] ?? null,
            'link_disputa' => $analise['link_disputa'] ?? optional($licitacao)->link_pncp,
            'data_sessao' => $analise['data_sessao'] ?? null,
        ];
    }

    /**
     * @param  string  $path
     * @param  string  $view
     * @param  array<string, mixed>  $dados
     * @return string
     */
    protected function salvarPdf($path, $view, array $dados)
    {
        $binario = Pdf::loadView($view, $dados)->setPaper('a4')->output();
        Storage::disk(self::DISK)->put($path, $binario);

        return $path;
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  array<int, string>  $tipos
     * @param  string  $arquivo
     * @return void
     */
    protected function marcarItens(LicitacaoParticipacao $participacao, array $tipos, $arquivo)
    {
        $itens = $participacao->itens()->whereIn('tipo_documento', $tipos)->get();

        if ($itens->isEmpty()) {
            foreach ($tipos as $tipo) {
                $meta = Catalogos::tiposDocumento()[$tipo] ?? null;
                if (! $meta) {
                    continue;
                }
                LicitacaoParticipacaoItem::create([
                    'participacao_id' => $participacao->id,
                    'nome_requisito' => $meta['nome'],
                    'categoria' => $meta['categoria'],
                    'tipo_documento' => $tipo,
                    'obrigatorio' => true,
                    'origem' => LicitacaoParticipacaoItem::ORIGEM_MANUAL,
                    'status' => LicitacaoParticipacaoItem::STATUS_GERADO_AUTOMATICO,
                    'observacao_ia' => 'PDF gerado automaticamente: '.basename($arquivo),
                ]);
            }

            return;
        }

        foreach ($itens as $item) {
            $item->status = LicitacaoParticipacaoItem::STATUS_GERADO_AUTOMATICO;
            $item->observacao_ia = trim(($item->observacao_ia ? $item->observacao_ia.' · ' : '').'PDF gerado: '.basename($arquivo));
            $item->save();
        }
    }
}
