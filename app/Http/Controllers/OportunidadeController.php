<?php

namespace App\Http\Controllers;

use App\Models\LicitacaoParticipacao;
use App\Models\TenantOportunidade;
use App\Support\Catalogos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class OportunidadeController extends Controller
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $filtros = auth()->user()->tenant
            ? auth()->user()->tenant->filtros()->orderBy('nome_perfil')->get()
            : collect();

        $base = TenantOportunidade::query()
            ->where('tenant_oportunidades.tenant_id', $tenantId)
            ->join('pncp_oportunidades', 'pncp_oportunidades.id', '=', 'tenant_oportunidades.pncp_oportunidade_id');

        $kpiAbertas = (clone $base)
            ->where('tenant_oportunidades.status_triagem', '!=', 'descartado')
            ->where(function ($query) {
                $query->whereNull('pncp_oportunidades.data_encerramento')
                    ->orWhere('pncp_oportunidades.data_encerramento', '>=', now());
            })
            ->count();

        $kpiNovas = (clone $base)->where('tenant_oportunidades.status_triagem', 'novo')->count();

        $kpiInteressantes = (clone $base)
            ->whereIn('tenant_oportunidades.status_triagem', ['interessante', 'proposta_enviada'])
            ->count();

        $kpiValor = (clone $base)
            ->where('tenant_oportunidades.status_triagem', '!=', 'descartado')
            ->where(function ($query) {
                $query->whereNull('pncp_oportunidades.data_encerramento')
                    ->orWhere('pncp_oportunidades.data_encerramento', '>=', now());
            })
            ->sum('pncp_oportunidades.valor_estimado');

        $lista = TenantOportunidade::query()
            ->select('tenant_oportunidades.*')
            ->where('tenant_oportunidades.tenant_id', $tenantId)
            ->join('pncp_oportunidades', 'pncp_oportunidades.id', '=', 'tenant_oportunidades.pncp_oportunidade_id')
            ->with(['pncpOportunidade', 'filtro']);

        if ($request->filled('q')) {
            $busca = $request->input('q');
            $lista->where(function ($query) use ($busca) {
                $query->where('pncp_oportunidades.objeto_compra', 'like', '%'.$busca.'%')
                    ->orWhere('pncp_oportunidades.orgao_nome', 'like', '%'.$busca.'%')
                    ->orWhere('pncp_oportunidades.numero_controle_pncp', 'like', '%'.$busca.'%')
                    ->orWhere('pncp_oportunidades.municipio', 'like', '%'.$busca.'%');
            });
        }

        if ($request->filled('filtro_id')) {
            $lista->where('tenant_oportunidades.tenant_filtro_id', $request->input('filtro_id'));
        }

        if ($request->filled('uf')) {
            $lista->where('pncp_oportunidades.uf', $request->input('uf'));
        }

        if ($request->filled('status_triagem')) {
            $lista->where('tenant_oportunidades.status_triagem', $request->input('status_triagem'));
        }

        if ($request->boolean('abertos')) {
            $lista->where(function ($query) {
                $query->whereNull('pncp_oportunidades.data_encerramento')
                    ->orWhere('pncp_oportunidades.data_encerramento', '>=', now());
            });
        }

        $oportunidades = $lista
            ->orderByRaw('CASE WHEN pncp_oportunidades.data_encerramento IS NULL THEN 1 ELSE 0 END')
            ->orderBy('pncp_oportunidades.data_encerramento')
            ->paginate(15)
            ->appends($request->query());

        $dossies = LicitacaoParticipacao::query()
            ->where('tenant_id', $tenantId)
            ->pluck('id', 'licitacao_id');

        return view('oportunidades.index', [
            'oportunidades' => $oportunidades,
            'dossies' => $dossies,
            'filtros' => $filtros,
            'ufs' => Catalogos::ufs(),
            'statusLista' => Catalogos::statusTriagem(),
            'kpis' => [
                'abertas' => $kpiAbertas,
                'novas' => $kpiNovas,
                'interessantes' => $kpiInteressantes,
                'valor' => $kpiValor,
            ],
            'filtrosAtivos' => $request->only(['q', 'filtro_id', 'uf', 'status_triagem', 'abertos']),
        ]);
    }

    /**
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sincronizar()
    {
        set_time_limit(180);

        $params = [
            '--sem-whatsapp' => true,
            '--max-paginas' => 3,
        ];

        if (auth()->user()->tenant_id) {
            $params['--tenant'] = auth()->user()->tenant_id;
        }

        Artisan::call('garimpo:pncp', $params);

        $saida = trim(Artisan::output());
        $linhas = array_filter(preg_split("/\r\n|\n|\r/", $saida));
        $resumo = implode(' · ', array_slice($linhas, -3));

        return redirect()
            ->route('oportunidades.index')
            ->with('sucesso', $resumo !== ''
                ? 'Garimpo concluído conforme seus filtros. '.$resumo
                : 'Garimpo concluído conforme seus filtros.');
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $oportunidade = TenantOportunidade::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->findOrFail($id);

        $dados = $request->validate([
            'status_triagem' => 'sometimes|in:novo,interessante,proposta_enviada,descartado',
            'observacoes' => 'nullable|string',
        ]);

        $oportunidade->update($dados);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status_triagem' => $oportunidade->status_triagem,
                'observacoes' => $oportunidade->observacoes,
            ]);
        }

        return back()->with('sucesso', 'Oportunidade atualizada.');
    }
}
