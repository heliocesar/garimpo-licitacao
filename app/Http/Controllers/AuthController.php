<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\TenantFiltro;
use App\Models\User;
use App\Services\OportunidadeDistributorService;
use App\Support\Catalogos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * @return \Illuminate\View\View
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $chave = Str::lower($request->input('email')).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($chave, 5)) {
            $segundos = RateLimiter::availableIn($chave);

            throw ValidationException::withMessages([
                'email' => "Muitas tentativas. Tente novamente em {$segundos} segundos.",
            ]);
        }

        if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit($chave, 60);

            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha inválidos.',
            ]);
        }

        RateLimiter::clear($chave);
        $request->session()->regenerate();

        return redirect()->intended(route('oportunidades.index'));
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * @return \Illuminate\View\View
     */
    public function showCadastro()
    {
        return view('auth.cadastro');
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Services\OportunidadeDistributorService  $distributor
     * @return \Illuminate\Http\RedirectResponse
     */
    public function cadastro(Request $request, OportunidadeDistributorService $distributor)
    {
        $dados = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'nome_empresa' => 'required|string|max:255',
            'cnpj' => 'nullable|string|max:20',
            'whatsapp_alerta' => 'nullable|string|max:20',
        ]);

        $user = DB::transaction(function () use ($dados, $distributor) {
            $tenant = Tenant::create([
                'nome_empresa' => $dados['nome_empresa'],
                'cnpj' => $dados['cnpj'] ?? null,
                'whatsapp_alerta' => $dados['whatsapp_alerta'] ?? null,
                'ativo' => true,
                'plano' => 'trial',
                'expira_em' => now()->addDays(7)->toDateString(),
            ]);

            $user = User::create([
                'name' => $dados['name'],
                'email' => $dados['email'],
                'password' => Hash::make($dados['password']),
                'tenant_id' => $tenant->id,
                'is_super_admin' => false,
                'email_verified_at' => now(),
            ]);

            $filtro = TenantFiltro::create(array_merge(
                Catalogos::filtroPadrao(),
                ['tenant_id' => $tenant->id]
            ));

            $distributor->reprocessarFiltro($filtro);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('oportunidades.index')
            ->with('sucesso', 'Bem-vindo ao Garimpo Licitação. Você tem 7 dias grátis para configurar filtros e receber oportunidades.');
    }
}
