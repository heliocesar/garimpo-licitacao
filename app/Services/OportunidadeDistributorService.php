<?php

namespace App\Services;

use App\Models\PncpOportunidade;
use App\Models\Tenant;
use App\Models\TenantFiltro;
use App\Models\TenantOportunidade;

class OportunidadeDistributorService
{
    /**
     * @var \App\Services\FiltroMatcherService
     */
    protected $matcher;

    public function __construct(FiltroMatcherService $matcher)
    {
        $this->matcher = $matcher;
    }

    /**
     * Percorre a base central e popula a triagem do tenant para um filtro.
     *
     * @param  \App\Models\TenantFiltro  $filtro
     * @return int
     */
    public function reprocessarFiltro(TenantFiltro $filtro)
    {
        if (! $filtro->ativo) {
            return 0;
        }

        $criados = 0;

        PncpOportunidade::query()->orderBy('id')->chunk(200, function ($oportunidades) use ($filtro, &$criados) {
            foreach ($oportunidades as $oportunidade) {
                if (! $this->matcher->match($oportunidade, $filtro)) {
                    continue;
                }

                $registro = TenantOportunidade::firstOrCreate(
                    [
                        'tenant_id' => $filtro->tenant_id,
                        'pncp_oportunidade_id' => $oportunidade->id,
                    ],
                    [
                        'tenant_filtro_id' => $filtro->id,
                        'status_triagem' => 'novo',
                    ]
                );

                if ($registro->wasRecentlyCreated) {
                    $criados++;
                }
            }
        });

        return $criados;
    }

    /**
     * @param  \App\Models\Tenant  $tenant
     * @return int
     */
    public function reprocessarTenant(Tenant $tenant)
    {
        $criados = 0;

        $tenant->filtros()->where('ativo', true)->get()->each(function (TenantFiltro $filtro) use (&$criados) {
            $criados += $this->reprocessarFiltro($filtro);
        });

        return $criados;
    }

    /**
     * Remove da triagem os itens "novo" que não batem em nenhum filtro ativo.
     *
     * @param  \App\Models\Tenant  $tenant
     * @return int
     */
    public function limparIncompativeis(Tenant $tenant)
    {
        $filtros = $tenant->filtros()->where('ativo', true)->get();
        $remover = [];

        $registros = TenantOportunidade::query()
            ->where('tenant_id', $tenant->id)
            ->where('status_triagem', 'novo')
            ->with('pncpOportunidade')
            ->get();

        foreach ($registros as $registro) {
            $oportunidade = $registro->pncpOportunidade;
            if (! $oportunidade) {
                $remover[] = $registro->id;
                continue;
            }

            $filtroQueBate = null;
            foreach ($filtros as $filtro) {
                if ($this->matcher->match($oportunidade, $filtro)) {
                    $filtroQueBate = $filtro;
                    break;
                }
            }

            if (! $filtroQueBate) {
                $remover[] = $registro->id;
                continue;
            }

            if ((int) $registro->tenant_filtro_id !== (int) $filtroQueBate->id) {
                $registro->tenant_filtro_id = $filtroQueBate->id;
                $registro->save();
            }
        }

        if ($remover !== []) {
            TenantOportunidade::whereIn('id', $remover)->delete();
        }

        return count($remover);
    }
}
