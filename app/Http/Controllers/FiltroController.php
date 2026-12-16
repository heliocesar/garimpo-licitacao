<?php

namespace App\Http\Controllers;

use App\Models\TenantFiltro;
use App\Services\OportunidadeDistributorService;
use App\Support\Catalogos;
use Illuminate\Http\Request;

class FiltroController extends Controller
{
    /**
     * @var \App\Services\OportunidadeDistributorService
     */
    protected $distributor;

    public function __construct(OportunidadeDistributorService $distributor)
    {
        $this->distributor = $distributor;
    }

    /**
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $tenant = auth()->user()->tenant;
        $filtros = $tenant
            ? $tenant->filtros()->latest()->get()
            : collect();

        return view('filtros.index', [
            'tenant' => $tenant,
            'filtros' => $filtros,
        ]);
    }

    /**
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('filtros.form', $this->formData(new TenantFiltro([
            'valor_minimo' => 0,
            'valor_maximo' => Catalogos::TETO_SEM_BALANCO,
            'modalidades' => [8],
            'ativo' => true,
            'notificar_whatsapp' => true,
        ])));
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $dados = $this->dadosValidados($request);
        $dados['tenant_id'] = auth()->user()->tenant_id;

        $filtro = TenantFiltro::create($dados);
        $novos = $this->distributor->reprocessarFiltro($filtro);

        return redirect()
            ->route('filtros.index')
            ->with('sucesso', "Filtro salvo. {$novos} oportunidade(s) da base já foram para o seu painel.");
    }

    /**
     * @param  \App\Models\TenantFiltro  $filtro
     * @return \Illuminate\View\View
     */
    public function edit(TenantFiltro $filtro)
    {
        $this->autorizar($filtro);

        return view('filtros.form', $this->formData($filtro));
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TenantFiltro  $filtro
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, TenantFiltro $filtro)
    {
        $this->autorizar($filtro);

        $filtro->update($this->dadosValidados($request));
        $novos = $this->distributor->reprocessarFiltro($filtro->fresh());

        return redirect()
            ->route('filtros.index')
            ->with('sucesso', "Filtro atualizado. {$novos} nova(s) oportunidade(s) foram para o painel.");
    }

    /**
     * @param  \App\Models\TenantFiltro  $filtro
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(TenantFiltro $filtro)
    {
        $this->autorizar($filtro);
        $filtro->delete();

        return redirect()->route('filtros.index')->with('sucesso', 'Filtro excluído.');
    }

    /**
     * @param  \App\Models\TenantFiltro  $filtro
     * @return \Illuminate\Http\RedirectResponse
     */
    public function toggle(TenantFiltro $filtro)
    {
        $this->autorizar($filtro);
        $filtro->ativo = ! $filtro->ativo;
        $filtro->save();

        $novos = 0;
        if ($filtro->ativo) {
            $novos = $this->distributor->reprocessarFiltro($filtro);
        }

        $status = $filtro->ativo ? 'ativado' : 'pausado';
        $extra = $filtro->ativo ? " {$novos} oportunidade(s) reprocessadas." : '';

        return back()->with('sucesso', "Filtro {$status}.{$extra}");
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function atualizarWhatsapp(Request $request)
    {
        $dados = $request->validate([
            'whatsapp_alerta' => 'nullable|string|max:20',
        ]);

        $tenant = auth()->user()->tenant;
        abort_unless($tenant, 403);

        $tenant->update([
            'whatsapp_alerta' => $dados['whatsapp_alerta'] ?? null,
        ]);

        return back()->with('sucesso', 'WhatsApp de alerta atualizado.');
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    protected function dadosValidados(Request $request)
    {
        $request->merge([
            'palavras_inclusao' => $this->parseLista($request->input('palavras_inclusao')),
            'palavras_exclusao' => $this->parseLista($request->input('palavras_exclusao')),
        ]);

        $dados = $request->validate([
            'nome_perfil' => 'required|string|max:255',
            'palavras_inclusao' => 'required|array|min:1',
            'palavras_inclusao.*' => 'string|max:80',
            'palavras_exclusao' => 'nullable|array',
            'palavras_exclusao.*' => 'string|max:80',
            'ufs' => 'nullable|array',
            'ufs.*' => 'string|size:2',
            'valor_minimo' => 'nullable|numeric|min:0',
            'valor_maximo' => 'nullable|numeric|min:0',
            'modalidades' => 'required|array|min:1',
            'modalidades.*' => 'integer',
            'notificar_whatsapp' => 'sometimes|boolean',
            'ativo' => 'sometimes|boolean',
            'brasil_todo' => 'sometimes',
        ]);

        if ($request->boolean('brasil_todo')) {
            $dados['ufs'] = null;
        } else {
            $dados['ufs'] = array_values($dados['ufs'] ?? []);
            if ($dados['ufs'] === []) {
                $dados['ufs'] = null;
            }
        }

        $dados['valor_minimo'] = $dados['valor_minimo'] ?? 0;
        $dados['notificar_whatsapp'] = $request->boolean('notificar_whatsapp');
        $dados['ativo'] = $request->has('ativo') ? $request->boolean('ativo') : true;
        $dados['modalidades'] = array_map('intval', $dados['modalidades']);

        unset($dados['brasil_todo']);

        return $dados;
    }

    /**
     * @param  mixed  $valor
     * @return array<int, string>
     */
    protected function parseLista($valor)
    {
        if (is_array($valor)) {
            $lista = $valor;
        } else {
            $decoded = json_decode((string) $valor, true);
            $lista = is_array($decoded) ? $decoded : [];
        }

        $lista = array_map(function ($item) {
            return trim((string) $item);
        }, $lista);

        return array_values(array_filter($lista, function ($item) {
            return $item !== '';
        }));
    }

    /**
     * @param  \App\Models\TenantFiltro  $filtro
     * @return array<string, mixed>
     */
    protected function formData(TenantFiltro $filtro)
    {
        $ufs = $filtro->ufs ?: [];

        return [
            'filtro' => $filtro,
            'ufs' => Catalogos::ufs(),
            'modalidades' => Catalogos::modalidades(),
            'tetoSemBalanco' => Catalogos::TETO_SEM_BALANCO,
            'ufsSelecionadas' => $ufs,
            'brasilTodo' => $ufs === [],
            'inclusao' => $filtro->palavras_inclusao ?: [],
            'exclusao' => $filtro->palavras_exclusao ?: [],
        ];
    }

    /**
     * @param  \App\Models\TenantFiltro  $filtro
     * @return void
     */
    protected function autorizar(TenantFiltro $filtro)
    {
        abort_unless($filtro->tenant_id === auth()->user()->tenant_id, 403);
    }
}
