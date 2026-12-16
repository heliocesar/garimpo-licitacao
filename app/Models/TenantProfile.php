<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantProfile extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'razao_social',
        'nome_fantasia',
        'cnpj',
        'inscricao_estadual',
        'inscricao_municipal',
        'endereco_completo',
        'cidade',
        'uf',
        'cep',
        'telefone',
        'email_corporativo',
        'porte_empresa',
        'representante_nome',
        'representante_cpf',
        'representante_rg',
        'representante_cargo',
        'dados_bancarios',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Perfil preenchido o suficiente para gerar declarações e proposta.
     *
     * @return bool
     */
    public function estaCompleto(): bool
    {
        $obrigatorios = [
            'razao_social',
            'cnpj',
            'endereco_completo',
            'cidade',
            'uf',
            'cep',
            'telefone',
            'email_corporativo',
            'porte_empresa',
            'representante_nome',
            'representante_cpf',
            'representante_cargo',
        ];

        foreach ($obrigatorios as $campo) {
            if (trim((string) $this->{$campo}) === '') {
                return false;
            }
        }

        return true;
    }
}
