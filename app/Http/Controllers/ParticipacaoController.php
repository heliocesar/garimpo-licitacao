<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnalisarEditalRequest;
use App\Http\Requests\AtualizarDossieRequest;
use App\Models\LicitacaoParticipacao;
use App\Models\TenantOportunidade;
use App\Services\DeclaracaoGeneratorService;
use App\Services\DossieZipService;
use App\Services\EditalAnalyzerService;
use App\Support\Catalogos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParticipacaoController extends Controller
{
    /**
     * @var \App\Services\EditalAnalyzerService
     */
    protected $analyzer;

    /**
     * @var \App\Services\DeclaracaoGeneratorService
     */
    protected $declaracoes;

    /**
     * @var \App\Services\DossieZipService
     */
    protected $zip;

    public function __construct(
        EditalAnalyzerService $analyzer,
        DeclaracaoGeneratorService $declaracoes,
        DossieZipService $zip
    ) {
        $this->analyzer = $analyzer;
        $this->declaracoes = $declaracoes;
        $this->zip = $zip;
    }

    /**
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $tenantId = $this->tenantId();

        $participacoes = LicitacaoParticipacao::query()
            ->where('tenant_id', $tenantId)
            ->with(['licitacao', 'itens'])
            ->latest()
            ->paginate(15);

        return view('participacoes.index', [
            'participacoes' => $participacoes,
            'statusLista' => Catalogos::statusParticipacao(),
        ]);
    }

    /**
     * Cria ou reabre o dossiê a partir da oportunidade do tenant.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id  ID de tenant_oportunidades
     * @return \Illuminate\Http\RedirectResponse
     */
    public function iniciar(Request $request, $id)
    {
        $oportunidade = TenantOportunidade::query()
            ->where('tenant_id', $this->tenantId())
            ->findOrFail($id);

        abort_unless($oportunidade->pncp_oportunidade_id, 404);

        $participacao = DB::transaction(function () use ($oportunidade) {
            $participacao = LicitacaoParticipacao::firstOrCreate(
                [
                    'tenant_id' => $oportunidade->tenant_id,
                    'licitacao_id' => $oportunidade->pncp_oportunidade_id,
                ],
                [
                    'status' => LicitacaoParticipacao::STATUS_ANALISANDO,
                    'edital_url' => optional($oportunidade->pncpOportunidade)->link_pncp,
                ]
            );

            if ($oportunidade->status_triagem === 'novo') {
                $oportunidade->update(['status_triagem' => 'interessante']);
            }

            return $participacao;
        });

        return redirect()
            ->route('participacoes.show', $participacao)
            ->with('sucesso', $participacao->wasRecentlyCreated
                ? 'Dossiê criado. Envie o edital ou use o link do PNCP para a análise.'
                : 'Dossiê reaberto.');
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return \Illuminate\View\View
     */
    public function show(LicitacaoParticipacao $participacao)
    {
        $this->authorize('view', $participacao);

        $participacao->load(['licitacao', 'itens.documento', 'tenant.profile']);
        $this->analyzer->recuzarCofre($participacao);
        $participacao->load(['itens.documento']);

        $analise = $participacao->requisitos_ia_json ?: [];
        $profile = optional($participacao->tenant)->profile;
        $itensPorCategoria = $participacao->itens->groupBy('categoria');

        $kpis = [
            'atendidos' => $participacao->itens->whereIn('status', ['atendido', 'gerado_automatico'])->count(),
            'pendentes' => $participacao->itens->where('status', 'pendente')->count(),
            'vencidos' => $participacao->itens->where('status', 'vencido')->count(),
            'total' => $participacao->itens->count(),
        ];

        return view('participacoes.sala', [
            'participacao' => $participacao,
            'licitacao' => $participacao->licitacao,
            'analise' => $analise,
            'profile' => $profile,
            'profileCompleto' => $profile && $profile->estaCompleto(),
            'itensPorCategoria' => $itensPorCategoria,
            'categorias' => Catalogos::categoriasDocumento(),
            'statusLista' => Catalogos::statusParticipacao(),
            'kpis' => $kpis,
            'openaiConfigurado' => (string) config('services.openai.key') !== '',
        ]);
    }

    /**
     * @param  \App\Http\Requests\AnalisarEditalRequest  $request
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return \Illuminate\Http\RedirectResponse
     */
    public function analisar(AnalisarEditalRequest $request, LicitacaoParticipacao $participacao)
    {
        $this->authorize('update', $participacao);
        set_time_limit(180);

        $url = $request->input('edital_url') ?: $participacao->edital_url;

        try {
            $analise = $this->analyzer->analisar(
                $participacao,
                $url,
                $request->file('edital_pdf')
            );
        } catch (\Throwable $e) {
            return back()->with('erro', 'Falha ao analisar o edital: '.$e->getMessage())->withInput();
        }

        $qtd = count($analise['documentos_exigidos'] ?? []);
        $origem = ($analise['origem'] ?? '') === 'padrao_lei_14133'
            ? 'Checklist padrão da Lei 14.133 aplicado (sem OpenAI ou sem texto extraído).'
            : 'IA leu o edital e cruzou com o cofre.';

        return redirect()
            ->route('participacoes.show', $participacao)
            ->with('sucesso', "{$qtd} requisito(s) extraídos. {$origem}");
    }

    /**
     * @param  \App\Http\Requests\AtualizarDossieRequest  $request
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return \Illuminate\Http\RedirectResponse
     */
    public function atualizar(AtualizarDossieRequest $request, LicitacaoParticipacao $participacao)
    {
        $this->authorize('update', $participacao);

        $dados = $request->validated();
        if (array_key_exists('valor_proposta', $dados) && $dados['valor_proposta'] === '') {
            $dados['valor_proposta'] = null;
        }

        $participacao->fill($dados);
        $participacao->save();

        return back()->with('sucesso', 'Dados da proposta e status salvos.');
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return \Illuminate\Http\RedirectResponse
     */
    public function gerarDeclaracoes(LicitacaoParticipacao $participacao)
    {
        $this->authorize('update', $participacao);

        try {
            $arquivos = $this->declaracoes->gerar($participacao);
        } catch (\RuntimeException $e) {
            return back()->with('erro', $e->getMessage());
        }

        $qtd = count($arquivos);

        return back()->with('sucesso', "{$qtd} PDF(s) gerado(s) com os dados do perfil e da licitação.");
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @param  string  $tipo
     * @return \Illuminate\Http\Response
     */
    public function previewDeclaracao(LicitacaoParticipacao $participacao, $tipo)
    {
        $this->authorize('download', $participacao);

        $views = [
            'unificada' => 'pdf.declaracao-unificada',
            'me-epp' => 'pdf.declaracao-me-epp',
            'proposta' => 'pdf.proposta-comercial',
        ];

        abort_unless(isset($views[$tipo]), 404);

        try {
            $binario = $this->declaracoes->previewPdf($participacao, $views[$tipo]);
        } catch (\Throwable $e) {
            return back()->with('erro', $e->getMessage());
        }

        return response($binario, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$tipo.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return \Symfony\Component\HttpFoundation\StreamedResponse|\Illuminate\Http\RedirectResponse
     */
    public function baixarZip(LicitacaoParticipacao $participacao)
    {
        $this->authorize('download', $participacao);

        try {
            $this->zip->montar($participacao);

            return $this->zip->download($participacao->fresh());
        } catch (\Throwable $e) {
            return back()->with('erro', 'Não foi possível montar o ZIP: '.$e->getMessage());
        }
    }

    /**
     * @return int
     */
    protected function tenantId()
    {
        $tenantId = auth()->user()->tenant_id;
        abort_unless($tenantId, 403);

        return (int) $tenantId;
    }
}
