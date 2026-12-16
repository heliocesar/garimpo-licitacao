<?php

namespace App\Services;

use App\Models\PncpOportunidade;
use App\Models\TenantFiltro;
use Illuminate\Support\Str;

class FiltroMatcherService
{
    /**
     * Indica se a oportunidade atende a um filtro ativo do tenant.
     *
     * @param  \App\Models\PncpOportunidade  $oportunidade
     * @param  \App\Models\TenantFiltro  $filtro
     * @return bool
     */
    public function match(PncpOportunidade $oportunidade, TenantFiltro $filtro)
    {
        if (! $filtro->ativo) {
            return false;
        }

        if (! $this->modalidadeCompativel($oportunidade, $filtro)) {
            return false;
        }

        if (! $this->ufCompativel($oportunidade, $filtro)) {
            return false;
        }

        if (! $this->valorCompativel($oportunidade, $filtro)) {
            return false;
        }

        $objeto = Str::lower(Str::ascii((string) $oportunidade->objeto_compra));

        if ($this->contemTermo($objeto, $filtro->palavras_exclusao)) {
            return false;
        }

        return $this->contemTermo($objeto, $filtro->palavras_inclusao);
    }

    /**
     * @param  \App\Models\PncpOportunidade  $oportunidade
     * @param  \App\Models\TenantFiltro  $filtro
     * @return bool
     */
    protected function modalidadeCompativel(PncpOportunidade $oportunidade, TenantFiltro $filtro)
    {
        $modalidades = array_map('intval', $filtro->modalidades ?: []);

        return in_array((int) $oportunidade->codigo_modalidade, $modalidades, true);
    }

    /**
     * @param  \App\Models\PncpOportunidade  $oportunidade
     * @param  \App\Models\TenantFiltro  $filtro
     * @return bool
     */
    protected function ufCompativel(PncpOportunidade $oportunidade, TenantFiltro $filtro)
    {
        $ufs = array_values(array_filter(array_map('strtoupper', $filtro->ufs ?: [])));

        if ($ufs === []) {
            return true;
        }

        return in_array(strtoupper((string) $oportunidade->uf), $ufs, true);
    }

    /**
     * @param  \App\Models\PncpOportunidade  $oportunidade
     * @param  \App\Models\TenantFiltro  $filtro
     * @return bool
     */
    protected function valorCompativel(PncpOportunidade $oportunidade, TenantFiltro $filtro)
    {
        $valor = $oportunidade->valor_estimado !== null
            ? (float) $oportunidade->valor_estimado
            : 0.0;

        if ($valor < (float) $filtro->valor_minimo) {
            return false;
        }

        if ($filtro->valor_maximo !== null && $valor > (float) $filtro->valor_maximo) {
            return false;
        }

        return true;
    }

    /**
     * @param  string  $objeto
     * @param  array<int, string>|null  $termos
     * @return bool
     */
    protected function contemTermo($objeto, $termos)
    {
        foreach ($termos ?: [] as $termo) {
            $normalizado = Str::lower(Str::ascii(trim((string) $termo)));

            if ($normalizado !== '' && Str::contains($objeto, $normalizado)) {
                return true;
            }
        }

        return false;
    }
}
