<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\TenantFiltro;
use App\Models\User;
use App\Support\Catalogos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->criarTenantHc();
    }

    /**
     * Conta administradora inicial. Licitações entram só pela API do PNCP.
     *
     * @return \App\Models\Tenant
     */
    protected function criarTenantHc()
    {
        $tenant = Tenant::create([
            'nome_empresa' => 'HC Tecnologia',
            'cnpj' => null,
            'whatsapp_alerta' => env('ADMIN_WHATSAPP', '5565999999999'),
            'ativo' => true,
            'plano' => 'pro',
        ]);

        User::create([
            'name' => env('ADMIN_NAME', 'Helio Cesar'),
            'email' => env('ADMIN_EMAIL', 'admin@hctecnologia.com.br'),
            'password' => Hash::make(env('ADMIN_PASSWORD', 'Mudar@1234')),
            'tenant_id' => $tenant->id,
            'is_super_admin' => true,
            'email_verified_at' => now(),
        ]);

        $this->criarFiltroPadrao($tenant);

        return $tenant;
    }

    /**
     * @param  \App\Models\Tenant  $tenant
     * @return \App\Models\TenantFiltro
     */
    protected function criarFiltroPadrao(Tenant $tenant)
    {
        return TenantFiltro::create(array_merge(Catalogos::filtroPadrao(), [
            'tenant_id' => $tenant->id,
        ]));
    }
}
