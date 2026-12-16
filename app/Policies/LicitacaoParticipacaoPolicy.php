<?php

namespace App\Policies;

use App\Models\LicitacaoParticipacao;
use App\Models\User;

class LicitacaoParticipacaoPolicy
{
    /**
     * @param  \App\Models\User  $user
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return bool
     */
    public function view(User $user, LicitacaoParticipacao $participacao)
    {
        return $this->mesmoTenant($user, $participacao);
    }

    /**
     * @param  \App\Models\User  $user
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return bool
     */
    public function update(User $user, LicitacaoParticipacao $participacao)
    {
        return $this->mesmoTenant($user, $participacao);
    }

    /**
     * @param  \App\Models\User  $user
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return bool
     */
    public function download(User $user, LicitacaoParticipacao $participacao)
    {
        return $this->mesmoTenant($user, $participacao);
    }

    /**
     * @param  \App\Models\User  $user
     * @param  \App\Models\LicitacaoParticipacao  $participacao
     * @return bool
     */
    protected function mesmoTenant(User $user, LicitacaoParticipacao $participacao)
    {
        return (int) $user->tenant_id === (int) $participacao->tenant_id;
    }
}
