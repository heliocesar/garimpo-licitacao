<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nome_empresa',
        'cnpj',
        'whatsapp_alerta',
        'ativo',
        'plano',
        'expira_em',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'ativo' => 'boolean',
        'expira_em' => 'date',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function filtros(): HasMany
    {
        return $this->hasMany(TenantFiltro::class);
    }

    public function oportunidades(): HasMany
    {
        return $this->hasMany(TenantOportunidade::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(TenantProfile::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(TenantDocument::class);
    }

    public function participacoes(): HasMany
    {
        return $this->hasMany(LicitacaoParticipacao::class);
    }
}
