<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTenantAtivo
{
    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing('tenant');
        }

        if ($user && $user->isSuperAdmin()) {
            return $next($request);
        }

        $tenant = $user ? $user->tenant : null;

        if (! $tenant || ! $tenant->ativo) {
            return $this->bloquear($request, 'Acesso bloqueado. Fale com o suporte da HC Tecnologia.');
        }

        if ($tenant->expira_em && $tenant->expira_em->lt(now()->startOfDay())) {
            return $this->bloquear($request, 'Seu período de acesso expirou. Contrate o plano Pro para continuar.');
        }

        return $next($request);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $mensagem
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function bloquear(Request $request, $mensagem)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $mensagem]);
    }
}
