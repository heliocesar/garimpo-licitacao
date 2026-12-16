<?php

namespace App\Http\Controllers;

use App\Models\TenantProfile;
use App\Support\Catalogos;
use Illuminate\Http\Request;

class TenantProfileController extends Controller
{
    /**
     * @return \Illuminate\View\View
     */
    public function edit()
    {
        $tenant = auth()->user()->tenant;
        abort_unless($tenant, 403);

        $profile = TenantProfile::firstOrNew(
            ['tenant_id' => $tenant->id],
            [
                'razao_social' => $tenant->nome_empresa,
                'cnpj' => $tenant->cnpj,
                'email_corporativo' => auth()->user()->email,
                'porte_empresa' => 'EPP',
            ]
        );

        return view('empresa.perfil', [
            'tenant' => $tenant,
            'profile' => $profile,
            'ufs' => Catalogos::ufs(),
            'portes' => Catalogos::portesEmpresa(),
        ]);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request)
    {
        $tenant = auth()->user()->tenant;
        abort_unless($tenant, 403);

        $dados = $request->validate([
            'razao_social' => 'required|string|max:255',
            'nome_fantasia' => 'nullable|string|max:255',
            'cnpj' => 'required|string|max:18',
            'inscricao_estadual' => 'nullable|string|max:30',
            'inscricao_municipal' => 'nullable|string|max:30',
            'endereco_completo' => 'required|string|max:255',
            'cidade' => 'required|string|max:120',
            'uf' => 'required|string|size:2',
            'cep' => 'required|string|max:9',
            'telefone' => 'required|string|max:20',
            'email_corporativo' => 'required|email|max:255',
            'porte_empresa' => 'required|in:MEI,ME,EPP,DEMAIS',
            'representante_nome' => 'required|string|max:255',
            'representante_cpf' => 'required|string|max:14',
            'representante_rg' => 'nullable|string|max:30',
            'representante_cargo' => 'required|string|max:120',
            'dados_bancarios' => 'nullable|string|max:2000',
        ]);

        $dados['uf'] = strtoupper($dados['uf']);
        $dados['tenant_id'] = $tenant->id;

        TenantProfile::updateOrCreate(
            ['tenant_id' => $tenant->id],
            $dados
        );

        $tenant->update([
            'nome_empresa' => $dados['razao_social'],
            'cnpj' => $dados['cnpj'],
        ]);

        return redirect()
            ->route('empresa.perfil.edit')
            ->with('sucesso', 'Dados cadastrais salvos. Eles serão usados nas declarações e na proposta comercial.');
    }
}
