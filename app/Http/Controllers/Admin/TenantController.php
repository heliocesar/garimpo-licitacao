<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    /**
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $tenants = Tenant::query()
            ->with('users')
            ->withCount(['filtros', 'oportunidades'])
            ->latest()
            ->get();

        return view('admin.tenants.index', [
            'tenants' => $tenants,
        ]);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Tenant  $tenant
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Tenant $tenant)
    {
        $request->validate([
            'ativo' => 'sometimes|boolean',
            'plano' => 'sometimes|in:trial,pro',
            'expira_em' => 'nullable|date',
            'estender_dias' => 'nullable|integer|min:1|max:365',
        ]);

        if ($request->has('ativo')) {
            $tenant->ativo = $request->boolean('ativo');
        }

        if ($request->filled('plano')) {
            $tenant->plano = $request->input('plano');
        }

        if ($request->filled('estender_dias')) {
            $base = ($tenant->expira_em && $tenant->expira_em->gte(now()->startOfDay()))
                ? $tenant->expira_em
                : now();
            $tenant->expira_em = $base->copy()->addDays((int) $request->input('estender_dias'));
        } elseif ($request->exists('expira_em')) {
            $tenant->expira_em = $request->input('expira_em');
        }

        $tenant->save();

        return back()->with('sucesso', 'Assinante '.$tenant->nome_empresa.' atualizado.');
    }
}
