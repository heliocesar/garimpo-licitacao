<?php

namespace App\Http\Controllers;

use App\Models\TenantDocument;
use App\Services\TenantDocumentService;
use App\Support\Catalogos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TenantDocumentController extends Controller
{
    /**
     * @var \App\Services\TenantDocumentService
     */
    protected $documentos;

    public function __construct(TenantDocumentService $documentos)
    {
        $this->documentos = $documentos;
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $tenantId = $this->tenantId();
        $categoria = $request->input('categoria');
        $statusFiltro = $request->input('status');

        $query = TenantDocument::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('categoria')
            ->orderBy('nome_exibicao');

        if ($categoria && array_key_exists($categoria, Catalogos::categoriasDocumento())) {
            $query->where('categoria', $categoria);
        }

        $lista = $query->get();

        if ($statusFiltro) {
            $lista = $lista->filter(function (TenantDocument $doc) use ($statusFiltro) {
                return $doc->status_validade === $statusFiltro;
            })->values();
        }

        $contagens = [
            'total' => TenantDocument::where('tenant_id', $tenantId)->count(),
            'valido' => 0,
            'vencendo' => 0,
            'vencido' => 0,
            'permanente' => 0,
        ];

        TenantDocument::where('tenant_id', $tenantId)->get()->each(function (TenantDocument $doc) use (&$contagens) {
            $contagens[$doc->status_validade] = ($contagens[$doc->status_validade] ?? 0) + 1;
        });

        $checklist = $this->documentos->checklistPendente($tenantId);

        return view('documentos.index', [
            'documentos' => $lista,
            'checklist' => $checklist,
            'cofreVazio' => $contagens['total'] === 0,
            'categorias' => Catalogos::categoriasDocumento(),
            'statusValidade' => Catalogos::statusValidade(),
            'contagens' => $contagens,
            'filtroCategoria' => $categoria,
            'filtroStatus' => $statusFiltro,
            'tipos' => Catalogos::tiposDocumento(),
        ]);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function create(Request $request)
    {
        $tipo = $request->query('tipo');
        $tipos = Catalogos::tiposDocumento();
        $prefill = $tipos[$tipo] ?? null;

        $documento = new TenantDocument([
            'tipo_documento' => $prefill ? $tipo : '',
            'categoria' => $prefill['categoria'] ?? 'juridica',
            'nome_exibicao' => $prefill['nome'] ?? '',
            'sem_validade' => in_array($tipo, ['cartao_cnpj', 'contrato_social', 'doc_representante'], true),
        ]);

        return view('documentos.form', $this->formData($documento));
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $dados = $this->dadosValidados($request, true);
        $arquivo = $this->documentos->armazenar($this->tenantId(), $request->file('arquivo'));

        $dados['tenant_id'] = $this->tenantId();
        $dados['arquivo_path'] = $arquivo['path'];
        $dados['arquivo_nome_original'] = $arquivo['nome'];

        TenantDocument::create($dados);

        return redirect()
            ->route('documentos.index')
            ->with('sucesso', 'Documento enviado ao cofre.');
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @return \Illuminate\View\View
     */
    public function edit(TenantDocument $documento)
    {
        $this->autorizar($documento);

        return view('documentos.form', $this->formData($documento));
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TenantDocument  $documento
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, TenantDocument $documento)
    {
        $this->autorizar($documento);

        $dados = $this->dadosValidados($request, false);

        if ($request->hasFile('arquivo')) {
            $arquivo = $this->documentos->substituirArquivo($documento, $request->file('arquivo'));
            $dados['arquivo_path'] = $arquivo['path'];
            $dados['arquivo_nome_original'] = $arquivo['nome'];
            $dados['alerta_vencimento_enviado_em'] = null;
        }

        $documento->update($dados);

        return redirect()
            ->route('documentos.index')
            ->with('sucesso', 'Documento atualizado.');
    }

    /**
     * Substitui só o arquivo (fluxo “renovar vencido”).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TenantDocument  $documento
     * @return \Illuminate\Http\RedirectResponse
     */
    public function substituir(Request $request, TenantDocument $documento)
    {
        $this->autorizar($documento);

        $request->validate([
            'arquivo' => 'required|file|max:12288|mimes:pdf,jpg,jpeg,png,webp,doc,docx',
            'data_emissao' => 'nullable|date',
            'data_validade' => 'nullable|date|after_or_equal:data_emissao',
            'sem_validade' => 'sometimes|boolean',
        ]);

        $arquivo = $this->documentos->substituirArquivo($documento, $request->file('arquivo'));

        $documento->update([
            'arquivo_path' => $arquivo['path'],
            'arquivo_nome_original' => $arquivo['nome'],
            'data_emissao' => $request->input('data_emissao'),
            'data_validade' => $request->boolean('sem_validade') ? null : $request->input('data_validade'),
            'sem_validade' => $request->boolean('sem_validade'),
            'alerta_vencimento_enviado_em' => null,
        ]);

        return redirect()
            ->route('documentos.index')
            ->with('sucesso', 'Arquivo substituído. A validade anterior foi atualizada.');
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(TenantDocument $documento)
    {
        $this->autorizar($documento);
        $this->documentos->apagarArquivo($documento);
        $documento->delete();

        return redirect()
            ->route('documentos.index')
            ->with('sucesso', 'Documento removido do cofre.');
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function download(TenantDocument $documento)
    {
        $this->autorizar($documento);

        return $this->documentos->respostaDownload($documento, false);
    }

    /**
     * Visualização autenticada (PDF/imagem inline).
     *
     * @param  \App\Models\TenantDocument  $documento
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function visualizar(TenantDocument $documento)
    {
        $this->autorizar($documento);

        return $this->documentos->respostaDownload($documento, true);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  bool  $arquivoObrigatorio
     * @return array<string, mixed>
     */
    protected function dadosValidados(Request $request, $arquivoObrigatorio)
    {
        $tipos = array_keys(Catalogos::tiposDocumento());
        $categorias = array_keys(Catalogos::categoriasDocumento());

        $regras = [
            'categoria' => ['required', Rule::in($categorias)],
            'tipo_documento' => ['required', Rule::in($tipos)],
            'nome_exibicao' => 'required|string|max:255',
            'data_emissao' => 'nullable|date',
            'data_validade' => 'nullable|date|after_or_equal:data_emissao',
            'sem_validade' => 'sometimes|boolean',
            'observacoes' => 'nullable|string|max:2000',
            'arquivo' => ($arquivoObrigatorio ? 'required' : 'nullable').'|file|max:12288|mimes:pdf,jpg,jpeg,png,webp,doc,docx',
        ];

        $dados = $request->validate($regras);
        $dados['sem_validade'] = $request->boolean('sem_validade');

        if ($dados['sem_validade']) {
            $dados['data_validade'] = null;
        }

        $meta = Catalogos::tiposDocumento()[$dados['tipo_documento']] ?? null;
        if ($meta) {
            $dados['categoria'] = $meta['categoria'];
            if (trim((string) $request->input('nome_exibicao')) === '') {
                $dados['nome_exibicao'] = $meta['nome'];
            }
        }

        unset($dados['arquivo']);

        return $dados;
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @return array<string, mixed>
     */
    protected function formData(TenantDocument $documento)
    {
        return [
            'documento' => $documento,
            'categorias' => Catalogos::categoriasDocumento(),
            'tipos' => Catalogos::tiposDocumento(),
        ];
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @return void
     */
    protected function autorizar(TenantDocument $documento)
    {
        abort_unless((int) $documento->tenant_id === (int) $this->tenantId(), 403);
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
